<?php

use App\Http\Controllers\AuthController;
use App\Livewire\Access\SessionsPage;
use App\Livewire\Access\TeleportPage;
use App\Livewire\Access\TerminalPage;
use App\Livewire\Dashboard;
use App\Livewire\Infrastructure\DataCentersPage;
use App\Livewire\Infrastructure\PhysicalServersPage;
use App\Livewire\Infrastructure\RacksPage;
use App\Livewire\Monitoring\AlertsPage;
use App\Livewire\Monitoring\EventsPage;
use App\Livewire\Monitoring\MetricsPage;
use App\Livewire\Network\MikrotikDhcpPage;
use App\Livewire\Network\MikrotikInterfacesPage;
use App\Livewire\Network\MikrotikPppoePage;
use App\Livewire\Network\MikrotikRoutersPage;
use App\Livewire\Optical\OltAlarmsPage;
use App\Livewire\Optical\OltsPage;
use App\Livewire\Optical\OnusPage;
use App\Livewire\Optical\PonPortsPage;
use App\Livewire\Storage\NasPage;
use App\Livewire\Storage\NasSharedFoldersPage;
use App\Livewire\Storage\NasStoragePoolsPage;
use App\Livewire\Storage\SftpPage;
use App\Livewire\System\ActivityLogsPage;
use App\Livewire\System\ServiceHealthPage;
use App\Livewire\System\SettingsPage;
use App\Livewire\System\SimulationServicesPage;
use App\Livewire\System\UsersPermissionsPage;
use App\Livewire\Virtualization\ClustersPage;
use App\Livewire\Virtualization\LxcContainersPage;
use App\Livewire\Virtualization\NodesPage;
use App\Livewire\Virtualization\VirtualMachinesPage;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->name('login.post')->middleware(['guest', 'throttle:10,1']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/', Dashboard::class)->name('dashboard');
    Route::get('/dashboard', Dashboard::class);

    // Infrastructure
    Route::get('/datacenters', DataCentersPage::class)->name('datacenters');
    Route::get('/racks', RacksPage::class)->name('racks');
    Route::get('/servers', PhysicalServersPage::class)->name('servers');

    // Virtualization
    Route::get('/proxmox/clusters', ClustersPage::class)->name('proxmox.clusters');
    Route::get('/proxmox/nodes', NodesPage::class)->name('proxmox.nodes');
    Route::get('/proxmox/vms', VirtualMachinesPage::class)->name('proxmox.vms');
    Route::get('/proxmox/lxc', LxcContainersPage::class)->name('proxmox.lxc');

    // Network
    Route::get('/mikrotik/routers', MikrotikRoutersPage::class)->name('mikrotik.routers');
    Route::get('/mikrotik/interfaces', MikrotikInterfacesPage::class)->name('mikrotik.interfaces');
    Route::get('/mikrotik/dhcp', MikrotikDhcpPage::class)->name('mikrotik.dhcp');
    Route::get('/mikrotik/pppoe', MikrotikPppoePage::class)->name('mikrotik.pppoe');

    // Optical Network
    Route::get('/olt', OltsPage::class)->name('olt.index');
    Route::get('/olt/pon-ports', PonPortsPage::class)->name('olt.pon-ports');
    Route::get('/olt/onus', OnusPage::class)->name('olt.onus');
    Route::get('/olt/alarms', OltAlarmsPage::class)->name('olt.alarms');

    // Storage
    Route::get('/sftp', SftpPage::class)->name('sftp.index');
    Route::get('/nas', NasPage::class)->name('nas.index');
    Route::get('/nas/shared-folders', NasSharedFoldersPage::class)->name('nas.folders');
    Route::get('/nas/storage-pools', NasStoragePoolsPage::class)->name('nas.pools');

    // Access Management
    Route::get('/teleport', TeleportPage::class)->name('teleport.index');
    Route::get('/terminal', TerminalPage::class)->name('terminal.index');
    Route::get('/sessions', SessionsPage::class)->name('sessions.index');

    // Monitoring
    Route::get('/monitoring/metrics', MetricsPage::class)->name('monitoring.metrics');
    Route::get('/monitoring/alerts', AlertsPage::class)->name('monitoring.alerts');
    Route::get('/monitoring/events', EventsPage::class)->name('monitoring.events');

    // System
    Route::get('/system/services', SimulationServicesPage::class)->name('system.services');
    Route::get('/system/health', ServiceHealthPage::class)->name('system.health');
    Route::get('/system/logs', ActivityLogsPage::class)->name('system.logs');
    Route::get('/system/settings', SettingsPage::class)->name('system.settings');
    Route::get('/system/users', UsersPermissionsPage::class)->name('system.users')->middleware('permission:system.manage');
});
