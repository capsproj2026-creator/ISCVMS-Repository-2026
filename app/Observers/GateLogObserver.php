<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Observers/GateLogObserver.php
| Class    : App\Observers\GateLogObserver
| Other project classes used by this file:
|   App\Models\GateLog  →  app/Models/GateLog.php
| Other files that mention this class (1 of 1):
|   app/Providers/AppServiceProvider.php
| Public methods on this class: creating
|
|
| How to follow this file
| Class: App\Observers\GateLogObserver.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Observers;

use App\Models\GateLog;

class GateLogObserver
{
    /**
     * Class: App\Observers\GateLogObserver.
     *
     * creating — Creating.
     *
     * Used by: HasSequentialId.php, HasSyncMetadata.php.
     */
    public function creating(GateLog $gateLog): void
    {
        $today = now()->startOfDay();

        $lastDailyId = GateLog::query()
            ->where('log_date', '>=', $today)
            ->where('log_date', '<', $today->copy()->addDay())
            ->max('daily_log_id');

        $gateLog->log_date = $today->toDateString();
        $gateLog->daily_log_id = ($lastDailyId ?? 0) + 1;
    }
}
