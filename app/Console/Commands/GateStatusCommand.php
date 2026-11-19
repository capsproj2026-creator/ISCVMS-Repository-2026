<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Console/Commands/GateStatusCommand.php
| Class    : App\Console\Commands\GateStatusCommand
| Other project classes used by this file:
|   App\Services\GateHardwareService  →  app/Services/GateHardwareService.php
| Public methods on this class: handle
|
|
| How to follow this file
| Class: App\Console\Commands\GateStatusCommand.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Console\Commands;

use App\Services\GateHardwareService;
use Illuminate\Console\Command;

class GateStatusCommand extends Command
{
    protected $signature = 'capstone:gate-status
                            {--watch : Refresh every 2 seconds until Ctrl+C}';

    protected $description = 'Show whether each ESP32 RFID gate is online (Laravel heartbeat)';

    /**
     * Class: App\Console\Commands\GateStatusCommand.
     *
     * handle — Runs before the page.
     *
     * Lets the request through, or stops it.
     */
    public function handle(GateHardwareService $hardware): int
    {
        if ($this->option('watch')) {
            $this->info('Watching ESP32 gates — Ctrl+C to stop.');
            $this->newLine();

            while (true) {
                $this->render($hardware->statuses());
                sleep(2);
            }
        }

        $this->render($hardware->statuses());

        return self::SUCCESS;
    }

    /**
     * Class: App\Console\Commands\GateStatusCommand.
     *
     * render — Renders the this.
     *
     */
    private function render(array $gates): void
    {
        $rows = [];
        foreach ($gates as $gate) {
            $rows[] = [
                $gate['gate_id'],
                $gate['label'],
                $gate['online'] ? 'ONLINE' : 'OFFLINE',
                $this->lastSeenLabel($gate['last_seen_at'] ?? null),
                ($gate['pending_open'] ?? false) ? 'queued' : '-',
            ];
        }

        $this->table(['Gate', 'Name', 'Status', 'Last heartbeat', 'Open'], $rows);
    }

    /**
     * Class: App\Console\Commands\GateStatusCommand.
     *
     * lastSeenLabel — Last Seen Label.
     */
    private function lastSeenLabel(?int $timestamp): string
    {
        if ($timestamp === null || $timestamp <= 0) {
            return 'never';
        }

        $age = max(0, now()->timestamp - $timestamp);

        return $age === 0 ? 'just now' : "{$age}s ago";
    }
}
