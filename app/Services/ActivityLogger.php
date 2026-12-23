<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\MonitoringEvent;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    public static function log(string $module, string $action, string $description, ?string $subjectType = null, ?int $subjectId = null, array $metadata = []): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'module' => $module,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'description' => $description,
            'ip_address' => request()?->ip() ?? '127.0.0.1',
            'metadata' => $metadata,
        ]);

        MonitoringEvent::create([
            'source_type' => $module,
            'source_id' => $subjectId,
            'source_name' => $metadata['target'] ?? $module,
            'event_type' => $action,
            'severity' => $metadata['severity'] ?? 'info',
            'message' => $description,
            'context' => $metadata,
            'occurred_at' => now(),
        ]);
    }
}
