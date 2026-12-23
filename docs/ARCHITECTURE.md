# Architecture & Future Real Infrastructure Integration

## Layered Design
1. **Presentation Layer**: Blade (`resources/views/layouts/app.blade.php`), Livewire (`app/Livewire/*`), Tailwind CSS, Alpine.js, Chart.js, Lucide Icons.
2. **Application Layer**: `ActivityLogger`, `SimulationHealthService`, `TerminalInterpreterService`, `MetricsGeneratorService`.
3. **Integration Layer (Contracts)**: `app/Contracts/Infrastructure/*ProviderInterface.php`.
4. **Provider Layer (Simulation)**: `app/Services/SimulationProviders/*`.
5. **Runtime Layer**: `docker-compose.yml` (`mysql`, `sftpgo`, `nas-service`, `sim-engine`) supervised by `infra` / `infra.ps1`.
6. **Persistence Layer**: MySQL 8, Docker volumes (`infra_mysql_data`, `infra_sftp_data`, `infra_nas_data`), Laravel storage.

## Seeders
Registered in `database/Seeders/DatabaseSeeder.php` and executed via `php artisan migrate:fresh --seed`:
- `RolePermissionSeeder`, `UserSeeder`
- `DataCenterSeeder`, `RackSeeder`, `PhysicalServerSeeder`
- `ProxmoxSeeder`, `VirtualMachineSeeder`
- `MikrotikSeeder`, `OLTSeeder`, `ONUSeeder`
- `SFTPSeeder`, `NASSeeder`, `TeleportSeeder`
- `MonitoringSeeder`, `TerminalSessionSeeder`, `AlertSeeder`, `ActivityLogSeeder`

## Future Real Infrastructure Adapters
To support real devices in the future:
1. Implement the corresponding interface in `app/Contracts/Infrastructure/` (e.g., `ProxmoxApiProvider implements ProxmoxProviderInterface`).
2. Store encrypted credentials in `application_settings` or `.env` (never in frontend code).
3. Conditionally bind the real adapter in `AppServiceProvider::register()` only when `config('infra.real_adapters_enabled') === true`.
