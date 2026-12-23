<?php

namespace App\Console\Commands;

use App\Models\TeleportSession;
use App\Models\TerminalSession;
use Illuminate\Console\Command;

class CloseTerminalsCommand extends Command
{
    protected $signature = 'infra:close-terminals';
    protected $description = 'Close all active simulated terminal and Teleport sessions during graceful shutdown';

    public function handle(): int
    {
        $closedTerm = TerminalSession::where('status', 'active')->update([
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        $closedTp = TeleportSession::where('status', 'active')->update([
            'status' => 'closed',
            'ended_at' => now(),
        ]);

        $this->info("Closed {$closedTerm} terminal sessions and {$closedTp} Teleport sessions.");
        return self::SUCCESS;
    }
}
