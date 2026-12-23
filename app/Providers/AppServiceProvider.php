<?php

namespace App\Providers;

use App\Contracts\Infrastructure\MikrotikProviderInterface;
use App\Contracts\Infrastructure\NasProviderInterface;
use App\Contracts\Infrastructure\OltProviderInterface;
use App\Contracts\Infrastructure\PhysicalServerProviderInterface;
use App\Contracts\Infrastructure\ProxmoxProviderInterface;
use App\Contracts\Infrastructure\SftpProviderInterface;
use App\Contracts\Infrastructure\TeleportProviderInterface;
use App\Services\SimulationProviders\MikrotikSimulationProvider;
use App\Services\SimulationProviders\NasLocalProvider;
use App\Services\SimulationProviders\OltSimulationProvider;
use App\Services\SimulationProviders\PhysicalServerSimulationProvider;
use App\Services\SimulationProviders\ProxmoxSimulationProvider;
use App\Services\SimulationProviders\SftpLocalProvider;
use App\Services\SimulationProviders\TeleportSimulationProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Simulation-only bindings by default; future real adapters can be swapped here when enabled.
        $this->app->bind(PhysicalServerProviderInterface::class, PhysicalServerSimulationProvider::class);
        $this->app->bind(ProxmoxProviderInterface::class, ProxmoxSimulationProvider::class);
        $this->app->bind(MikrotikProviderInterface::class, MikrotikSimulationProvider::class);
        $this->app->bind(OltProviderInterface::class, OltSimulationProvider::class);
        $this->app->bind(SftpProviderInterface::class, SftpLocalProvider::class);
        $this->app->bind(NasProviderInterface::class, NasLocalProvider::class);
        $this->app->bind(TeleportProviderInterface::class, TeleportSimulationProvider::class);
    }

    public function boot(): void
    {
        //
    }
}
