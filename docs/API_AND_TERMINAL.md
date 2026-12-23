# API, Simulation Services, Terminal & Troubleshooting

## REST API Endpoints (`/api/v1`)
- `GET /api/v1/health` — Live health probe of all simulation services.
- `GET /api/v1/dashboard/summary` — Authenticated inventory & alert counts.
- `POST /api/v1/servers/{server}/action` — `start | shutdown | reboot | restart_agent`
- `GET /api/v1/proxmox/nodes` — Proxmox nodes, VMs, and LXC containers.
- `POST /api/v1/proxmox/vms/{vm}/action` — `start | stop | shutdown | reboot | restart`
- `POST /api/v1/olt/onus/{onu}/action` — `enable | disable | simulate_los | simulate_recovery`

## Restricted Simulation Terminal Commands
All commands execute inside `TerminalInterpreterService` (no host shell execution):
- **Linux**: `pwd`, `ls`, `cd`, `df -h`, `free -m`, `uptime`, `top`, `ip addr`, `systemctl status`, `hostname`, `uname`, `whoami`
- **Proxmox**: `pveversion`, `pvesm status`, `qm list`, `pct list`
- **MikroTik**: `/system identity print`, `/system resource print`, `/interface print`, `/ip address print`
- **OLT**: `show version`, `show pon status`, `show onu status`, `show alarm`
- **NAS**: `df -h`, `ls`, `du -sh`, `storage status`

## Troubleshooting
- **Composer SSL error (`curl error 60`) on Windows MAMP**: Ensure `php.ini` `curl.cainfo` points to an up-to-date `cacert.pem` bundle.
- **Docker daemon not running**: Start Docker Desktop before running `.\infra.ps1 up`.
- **Port conflict**: Check ports `8000, 8080, 3307, 2022, 8090, 8091, 8092` or override via `.env`.
