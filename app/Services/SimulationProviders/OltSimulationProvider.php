<?php

namespace App\Services\SimulationProviders;

use App\Contracts\Infrastructure\OltProviderInterface;
use App\Models\Olt;
use App\Models\OltAlarm;
use App\Models\OltPonPort;
use App\Models\Onu;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Http;

class OltSimulationProvider implements OltProviderInterface
{
    public function registerOnu(Olt $olt, OltPonPort $port, array $data): Onu
    {
        $nextIdx = (int) (($port->onus()->max('onu_index') ?? 0) + 1);
        $onu = Onu::create([
            'olt_id' => $olt->id,
            'olt_pon_port_id' => $port->id,
            'onu_index' => $nextIdx,
            'serial_number' => strtoupper($data['serial_number']),
            'customer_name' => $data['customer_name'] ?? 'New Subscriber',
            'model' => $data['model'] ?? 'HG8245H5',
            'status' => 'online',
            'rx_power_dbm' => -18.50,
            'tx_power_dbm' => 2.10,
            'signal_quality' => 'good',
            'distance_m' => rand(300, 2500),
            'uptime_seconds' => 1,
        ]);

        ActivityLogger::log('olt', 'onu.register', "Registered ONU {$onu->serial_number} on {$olt->name} ({$port->port_name})", Onu::class, $onu->id, ['target' => $onu->serial_number]);
        return $onu;
    }

    public function onuAction(Onu $onu, string $action): array
    {
        try {
            Http::timeout(2)->post(config('infra.sim_engine_url', 'http://127.0.0.1:8092') . '/api/olt/onu/action', [
                'onu_id' => $onu->id,
                'serial_number' => $onu->serial_number,
                'action' => $action,
            ]);
        } catch (\Throwable) {
        }

        if ($action === 'enable' || $action === 'simulate_recovery') {
            $onu->update([
                'status' => 'online',
                'rx_power_dbm' => -18.90,
                'tx_power_dbm' => 2.10,
                'signal_quality' => 'good',
                'uptime_seconds' => 1,
            ]);
            OltAlarm::where('onu_id', $onu->id)->where('is_resolved', false)->update([
                'is_resolved' => true,
                'resolved_at' => now(),
            ]);
        } elseif ($action === 'disable') {
            $onu->update(['status' => 'disabled', 'signal_quality' => 'offline', 'uptime_seconds' => 0]);
        } elseif ($action === 'simulate_los') {
            $onu->update(['status' => 'los', 'rx_power_dbm' => -40.00, 'tx_power_dbm' => 0, 'signal_quality' => 'los', 'uptime_seconds' => 0]);
            OltAlarm::create([
                'olt_id' => $onu->olt_id,
                'onu_id' => $onu->id,
                'alarm_code' => 'ONU_LOS',
                'severity' => 'critical',
                'message' => "Simulated Loss of Signal on ONU {$onu->serial_number}",
                'is_resolved' => false,
                'occurred_at' => now(),
            ]);
        } elseif ($action === 'remove') {
            $serial = $onu->serial_number;
            $onu->delete();
            ActivityLogger::log('olt', 'onu.remove', "Removed ONU {$serial}", Onu::class, $onu->id, ['target' => $serial, 'severity' => 'warning']);
            return ['ok' => true, 'removed' => true];
        }

        ActivityLogger::log('olt', "onu.{$action}", "Executed {$action} on ONU {$onu->serial_number}", Onu::class, $onu->id, ['target' => $onu->serial_number]);
        return ['ok' => true, 'status' => $onu->status];
    }
}
