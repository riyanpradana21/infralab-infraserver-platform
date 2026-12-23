<?php

namespace App\Console\Commands;

use App\Services\MetricsGeneratorService;
use App\Services\SimulationHealthService;
use Illuminate\Console\Command;

class GenerateInfraMetricsCommand extends Command
{
    protected $signature = 'infra:generate-metrics';
    protected $description = 'Generate simulated telemetry metrics and check simulation service health';

    public function handle(MetricsGeneratorService $metrics, SimulationHealthService $health): int
    {
        $metrics->tick();
        $health->checkAll();
        $this->info('Simulated telemetry and health checks updated.');
        return self::SUCCESS;
    }
}
