const http = require('node:http');
const fs = require('node:fs');
const path = require('node:path');

const PORT = Number(process.env.PORT || 8091);
const NAS_ROOT = path.resolve(process.env.NAS_ROOT || '/nas-storage');
const STARTED_AT = new Date();

fs.mkdirSync(NAS_ROOT, { recursive: true });

let simulatedDiskFailed = false;
let lastError = null;

function safeResolve(relPath) {
  const cleaned = String(relPath || '').replace(/\\/g, '/').replace(/^\/+/, '');
  if (cleaned.includes('..')) {
    throw new Error('Path traversal is not allowed.');
  }
  const target = path.resolve(NAS_ROOT, cleaned);
  if (target !== NAS_ROOT && !target.startsWith(NAS_ROOT + path.sep)) {
    throw new Error('Access outside NAS root is forbidden.');
  }
  return target;
}

function json(res, status, data) {
  res.writeHead(status, { 'Content-Type': 'application/json' });
  res.end(JSON.stringify(data));
}

function readBody(req) {
  return new Promise((resolve, reject) => {
    const chunks = [];
    let size = 0;
    req.on('data', (chunk) => {
      size += chunk.length;
      if (size > 25 * 1024 * 1024) {
        reject(new Error('Payload too large'));
        req.destroy();
        return;
      }
      chunks.push(chunk);
    });
    req.on('end', () => {
      const raw = Buffer.concat(chunks).toString('utf8');
      if (!raw) return resolve({});
      try {
        resolve(JSON.parse(raw));
      } catch {
        resolve({ raw });
      }
    });
    req.on('error', reject);
  });
}

function dirSize(dir) {
  let total = 0;
  if (!fs.existsSync(dir)) return 0;
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    const full = path.join(dir, entry.name);
    if (entry.isDirectory()) total += dirSize(full);
    else if (entry.isFile()) total += fs.statSync(full).size;
  }
  return total;
}

const server = http.createServer(async (req, res) => {
  const url = new URL(req.url, `http://localhost:${PORT}`);
  try {
    if (req.method === 'GET' && url.pathname === '/health') {
      const uptimeSec = Math.floor((Date.now() - STARTED_AT.getTime()) / 1000);
      return json(res, simulatedDiskFailed ? 503 : 200, {
        service_id: 'nas-service',
        status: simulatedDiskFailed ? 'WARNING' : 'RUNNING',
        version: '1.0.0-sim',
        started_at: STARTED_AT.toISOString(),
        uptime_seconds: uptimeSec,
        used_bytes: dirSize(NAS_ROOT),
        simulated_disk_failed: simulatedDiskFailed,
        last_heartbeat: new Date().toISOString(),
        error: lastError,
      });
    }

    if (req.method === 'POST' && url.pathname === '/api/nas/folders') {
      const body = await readBody(req);
      const target = safeResolve(body.path);
      fs.mkdirSync(target, { recursive: true });
      return json(res, 201, { created: true, path: body.path });
    }

    if (req.method === 'GET' && url.pathname === '/api/nas/files') {
      const rel = url.searchParams.get('path') || '';
      const target = safeResolve(rel);
      if (!fs.existsSync(target)) {
        fs.mkdirSync(target, { recursive: true });
      }
      const items = fs.readdirSync(target, { withFileTypes: true }).map((entry) => {
        const full = path.join(target, entry.name);
        const stat = fs.statSync(full);
        return {
          name: entry.name,
          type: entry.isDirectory() ? 'directory' : 'file',
          size: entry.isDirectory() ? 0 : stat.size,
          modified_at: stat.mtime.toISOString(),
          path: path.posix.join(rel.replace(/^\/+/, ''), entry.name),
        };
      });
      return json(res, 200, { path: rel, items, used_bytes: dirSize(NAS_ROOT) });
    }

    if (req.method === 'POST' && url.pathname === '/api/nas/files') {
      if (simulatedDiskFailed) {
        return json(res, 503, { error: 'NAS pool degraded: simulated disk failure active' });
      }
      const body = await readBody(req);
      const target = safeResolve(body.path);
      fs.mkdirSync(path.dirname(target), { recursive: true });
      const buf = Buffer.from(body.content_base64 || '', 'base64');
      fs.writeFileSync(target, buf);
      return json(res, 201, { uploaded: true, path: body.path, size: buf.length });
    }

    if (req.method === 'GET' && url.pathname === '/api/nas/files/download') {
      const rel = url.searchParams.get('path') || '';
      const target = safeResolve(rel);
      if (!fs.existsSync(target) || !fs.statSync(target).isFile()) {
        return json(res, 404, { error: 'File not found' });
      }
      const data = fs.readFileSync(target);
      return json(res, 200, {
        path: rel,
        size: data.length,
        content_base64: data.toString('base64'),
      });
    }

    if (req.method === 'PATCH' && url.pathname === '/api/nas/files/rename') {
      const body = await readBody(req);
      const from = safeResolve(body.from);
      const to = safeResolve(body.to);
      if (!fs.existsSync(from)) {
        return json(res, 404, { error: 'Source path not found' });
      }
      fs.mkdirSync(path.dirname(to), { recursive: true });
      fs.renameSync(from, to);
      return json(res, 200, { renamed: true, from: body.from, to: body.to });
    }

    if (req.method === 'DELETE' && url.pathname === '/api/nas/files') {
      const rel = url.searchParams.get('path') || '';
      if (!rel || rel === '/') {
        return json(res, 400, { error: 'Cannot delete root' });
      }
      const target = safeResolve(rel);
      if (!fs.existsSync(target)) {
        return json(res, 404, { error: 'Path not found' });
      }
      fs.rmSync(target, { recursive: true, force: true });
      return json(res, 200, { deleted: true, path: rel });
    }

    if (req.method === 'POST' && url.pathname === '/api/nas/simulate-failure') {
      simulatedDiskFailed = true;
      lastError = 'Simulated RAID disk failure triggered';
      return json(res, 200, { status: 'WARNING', simulated_disk_failed: true });
    }

    if (req.method === 'POST' && url.pathname === '/api/nas/simulate-recovery') {
      simulatedDiskFailed = false;
      lastError = null;
      return json(res, 200, { status: 'RUNNING', simulated_disk_failed: false });
    }

    return json(res, 404, { error: 'Not found' });
  } catch (err) {
    return json(res, 400, { error: err.message });
  }
});

server.listen(PORT, '0.0.0.0', () => {
  console.log(`NAS simulation service listening on ${PORT}`);
});
