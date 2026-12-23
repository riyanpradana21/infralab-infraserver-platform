# Infra & Server Terminal Platform (InfraLab)

A centralized local **Infrastructure Simulation & Management Platform** built with **Laravel, Livewire, Tailwind CSS, Alpine.js, Chart.js, Docker Compose, SFTPGo, and local Node.js simulation services**.

> **SIMULATION MODE ONLY**: All Physical Server, Proxmox, MikroTik, OLT/ONU, and Teleport operations run against isolated local simulation containers and database state. Production hardware is never contacted, and real infrastructure adapters are disabled by default (`INFRA_REAL_ADAPTERS_ENABLED=false`).

## Quick Start

### Windows (PowerShell)
```powershell
.\infra.ps1 up
.\infra.ps1 status
.\infra.ps1 logs
.\infra.ps1 restart
.\infra.ps1 down
```

### Linux / macOS
```bash
chmod +x infra scripts/watchdog.sh
./infra up
./infra status
./infra logs
./infra restart
./infra down
```

## Local Service Ports & Development Credentials

| Service | Address / Port | Notes |
|---|---|---|
| Laravel Dashboard | `http://127.0.0.1:8000` | Web UI |
| Laravel Reverb WS | `ws://127.0.0.1:8080` | Real-time WebSocket |
| MySQL 8 (Container) | `127.0.0.1:3307` | DB: `infra_platform`, User: `infra_user` |
| SFTPGo Server | `127.0.0.1:2022` | External SFTP client access |
| SFTPGo WebAdmin/API | `http://127.0.0.1:8090` | Server-side API integration |
| NAS Storage Service | `http://127.0.0.1:8091` | Persistent Docker volume `/nas-storage` |
| Simulation Engine API | `http://127.0.0.1:8092` | Stateful compute/network/optical sim |

### Seeded Web Accounts (Simulation Only)
- **Super Admin**: `admin@infra.local` / `Admin123!`
- **Infrastructure Engineer**: `devops@infra.local` / `DevOps123!`
- **Network Engineer**: `noc@infra.local` / `Noc123!`
- **Viewer**: `viewer@infra.local` / `Viewer123!`

## Documentation Index
- [Architecture & Future Real Adapter Guide](docs/ARCHITECTURE.md)
- [Installation, Windows/Linux Setup, Docker & Lifecycle Manager](docs/SETUP_AND_LIFECYCLE.md)
- [API, Simulation Services, Terminal Commands & Troubleshooting](docs/API_AND_TERMINAL.md)
