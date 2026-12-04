<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : routes/console.php
| Artisan commands that are scheduled or registered.
| Wired in by bootstrap/app.php (commands:).
| Command classes live in app/Console/Commands.
|
|
| How to follow this file
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('visitors:expire')->everyMinute();

// Local-first <-> Atlas sync. No-op unless SYNC_ENABLED=true and Atlas is
// reachable (see App\Services\Sync\AtlasSyncService), so this is harmless
// on the cloud/Atlas-only deployment and on a laptop with no internet.
Schedule::command('sync:run')->everyTwoMinutes()->withoutOverlapping();

// Retries verification emails that failed at registration time (e.g. the
// account registered while offline/SMTP was unreachable). Cheap no-op when
// there is nothing pending.
Schedule::command('email:retry-verification')->everyFiveMinutes()->withoutOverlapping();

// Daily reminder when 3rd-offense cases are waiting on the VPAF queue.
Schedule::command('vpaf:pending-digest')->dailyAt('08:00')->timezone('Asia/Manila')->withoutOverlapping();
