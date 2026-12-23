const http = require('node:http');

const PORT = Number(process.env.PORT || 8092);
const STARTED_AT = new Date();

const services = {
  'physical-server': { status: 'RUNNING', version: '1.4.2-sim', operations: 0, last_error: null },
  'proxmox': { status: 'RUNNING', version: '8.3.0-sim', operations: 0, last_error: null },
  'mikrotik': { status: 'RUNNING', version: '7.16.2-sim', operations: 0, last_error: null },
  'olt': { status: 'RUNNING', version: '2.1.0-sim', operations: 0, last_error: null },
  'teleport': { status: 'RUNNING', version: '16.4.0-sim', operations: 0, last_error: null },
};

const state = {
  servers: {},
  vms: {},
  routers: {},
  onus: {},
  teleport_sessions: {},
};

function json(res, status, data) {
  res.writeHead(status, { 'Content-Type': 'application/json' });
  res.end(JSON.stringify(data));
}

function readBody(req) {
  return new Promise((resolve) => {
    const chunks = [];
    req.on('data', (c) => chunks.push(c));
    req.on('end', () => {
      const raw = Buffer.concat(chunks).toString('utf8');
      if (!raw) return resolve({});
      try {
        resolve(JSON.parse(raw));
      } catch {
        resolve({ raw });
      }
    });
  });
}

const server = http.createServer(async (req, res) => {
  const url = new URL(req.url, `http://localhost:${PORT}`);
  const uptimeSec = Math.floor((Date.now() - STARTED_AT.getTime()) / 1000);

  if (req.method === 'GET' && url.pathname === '/health') {
    const mem = process.memoryUsage();
    return json(res, 200, {
      service_id: 'sim-engine',
      status: 'RUNNING',
      version: '1.0.0-sim',
      started_at: STARTED_AT.toISOString(),
      uptime_seconds: uptimeSec,
      memory_mb: Math.round(mem.rss / 1024 / 1024),
      last_heartbeat: new Date().toISOString(),
      services,
    });
  }

  const serviceHealthMatch = url.pathname.match(/^\/api\/([a-z-]+)\/health$/);
  if (req.method === 'GET' && serviceHealthMatch) {
    const key = serviceHealthMatch[1];
    if (!services[key]) return json(res, 404, { error: 'Unknown simulation service' });
    return json(res, services[key].status === 'RUNNING' ? 200 : 503, {
      service_id: key,
      ...services[key],
      started_at: STARTED_AT.toISOString(),
      uptime_seconds: uptimeSec,
      last_heartbeat: new Date().toISOString(),
    });
  }

  if (req.method === 'POST' && url.pathname === '/api/physical-server/action') {
    const body = await readBody(req);
    services['physical-server'].operations++;
    const id = String(body.server_id || 'unknown');
    const action = String(body.action || 'status');
    const nextStatus = action === 'shutdown' ? 'offline' : 'online';
    state.servers[id] = { status: nextStatus, last_action: action, updated_at: new Date().toISOString() };
    return json(res, 200, { ok: true, simulation: true, server_id: id, action, status: nextStatus });
  }

  if (req.method === 'POST' && url.pathname === '/api/proxmox/vm/action') {
    const body = await readBody(req);
    services['proxmox'].operations++;
    const vmid = String(body.vmid || '100');
    const action = String(body.action || 'status');
    const nextStatus = ['stop', 'shutdown'].includes(action) ? 'stopped' : 'running';
    state.vms[vmid] = { status: nextStatus, last_action: action, updated_at: new Date().toISOString() };
    return json(res, 200, {
      ok: true,
      simulation: true,
      upid: `UPID:pve-sim:0000${services['proxmox'].operations}:${Date.now().toString(16)}:qm${action}:${vmid}:root@pam:`,
      vmid,
      action,
      status: nextStatus,
    });
  }

  if (req.method === 'POST' && url.pathname === '/api/mikrotik/command') {
    const body = await readBody(req);
    services['mikrotik'].operations++;
    const routerId = String(body.router_id || '1');
    state.routers[routerId] = { last_command: body.command, updated_at: new Date().toISOString() };
    return json(res, 200, { ok: true, simulation: true, router_id: routerId, executed: body.command });
  }

  if (req.method === 'POST' && url.pathname === '/api/olt/onu/action') {
    const body = await readBody(req);
    services['olt'].operations++;
    const onuId = String(body.onu_id || '1');
    const action = String(body.action || 'status');
    const statusMap = {
      enable: 'online',
      disable: 'offline',
      simulate_los: 'los',
      simulate_recovery: 'online',
      register: 'online',
      remove: 'removed',
    };
    const nextStatus = statusMap[action] || 'online';
    state.onus[onuId] = { status: nextStatus, last_action: action, updated_at: new Date().toISOString() };
    return json(res, 200, { ok: true, simulation: true, onu_id: onuId, action, status: nextStatus });
  }

  if (req.method === 'POST' && url.pathname === '/api/teleport/session') {
    const body = await readBody(req);
    services['teleport'].operations++;
    return json(res, 200, { ok: true, simulation: true, session_uuid: body.session_uuid, status: body.status || 'active' });
  }

  return json(res, 404, { error: 'Endpoint not found' });
});

server.listen(PORT, '0.0.0.0', () => {
  console.log(`Simulation Engine listening on ${PORT}`);
});
