<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Console/Commands/SyncRunCommand.php
| Class    : App\Console\Commands\SyncRunCommand
| Other project classes used by this file:
|   App\Services\Sync\AtlasSyncService  →  app/Services/Sync/AtlasSyncService.php
| Public methods on this class: handle
|
|
| How to follow this file
| Class: App\Console\Commands\SyncRunCommand.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Console\Commands;

use App\Services\Sync\AtlasSyncService;
use Illuminate\Console\Command;

class SyncRunCommand extends Command
{
    protected $signature = 'sync:run';

    protected $description = 'Push pending local records to MongoDB Atlas and pull records from other devices (no-op unless SYNC_ENABLED=true)';

    /**
     * Class: App\Console\Commands\SyncRunCommand.
     *
     * handle — Runs before the page.
     *
     * Lets the request through, or stops it.
     */
    public function handle(AtlasSyncService $sync): int
    {
        $result = $sync->syncAll();

        if (isset($result['skipped'])) {
            $this->line("[sync] skipped: {$result['skipped']}");

            return self::SUCCESS;
        }

        foreach ($result as $modelClass => $stats) {
            if (isset($stats['error'])) {
                $this->error("[sync] {$modelClass}: FAILED — {$stats['error']}");

                continue;
            }

            $this->info(sprintf(
                '[sync] %s: pushed=%d pulled=%d conflicts=%d',
                $modelClass,
                $stats['pushed'] ?? 0,
                $stats['pulled'] ?? 0,
                $stats['conflicts'] ?? 0,
            ));
        }

        return self::SUCCESS;
    }
}
