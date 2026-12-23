# Setup, Docker & Lifecycle Manager Guide

## Prerequisites
- PHP 8.3+ (`pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `curl`, `zip`)
- Composer 2.x
- Node.js 20+ & npm
- Docker Desktop / Docker Engine + Docker Compose

## Windows Setup
1. Start **Docker Desktop** and ensure the Linux engine pipe is running.
2. Run `composer install` and `npm install`.
3. Copy `.env.example` to `.env` and set `DB_PORT=3307`, `DB_HOST=127.0.0.1`, `DB_DATABASE=infra_platform`, `DB_USERNAME=infra_user`, `DB_PASSWORD=infra_secret`. `infra.ps1` uses the configured database username for MySQL initialization; when `DB_USERNAME=root`, it creates a separate non-root initialization user and uses `DB_PASSWORD` for the Laravel root connection.
4. Launch the entire environment:
   ```powershell
   .\infra.ps1 up
   ```

## Linux / macOS Setup
1. Ensure Docker Engine is running.
2. Run `composer install && npm install`.
3. Launch:
   ```bash
   chmod +x infra scripts/watchdog.sh
   ./infra up
   ```

## Lifecycle Supervisor & Watchdog
- `infra up` verifies Docker and ports, starts `mysql` and waits for health, runs `php artisan migrate --force` and seeds if empty, starts `sftpgo`, `nas-service`, `sim-engine`, starts Laravel Queue, Reverb, Scheduler, Web server, and a background watchdog (`scripts/watchdog.ps1` / `scripts/watchdog.sh`).
- If the supervisor terminates unexpectedly, the watchdog detects the stale `heartbeat.lock` and dead supervisor PID, stops managed PHP processes, and runs `docker compose -p infra-platform down`.
- `infra down` closes active terminal sessions (`php artisan infra:close-terminals`), stops PHP workers, removes `pids.json` and `heartbeat.lock`, and stops only project-owned Docker containers.
- MySQL initialization credentials are applied only when its Docker volume is first created. The lifecycle script reports recent health-check and container output if MySQL cannot start; existing database volumes are preserved during normal restarts.
