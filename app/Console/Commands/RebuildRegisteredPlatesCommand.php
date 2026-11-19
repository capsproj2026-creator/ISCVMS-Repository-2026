<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Console/Commands/RebuildRegisteredPlatesCommand.php
| Class    : App\Console\Commands\RebuildRegisteredPlatesCommand
| Other project classes used by this file:
|   App\Services\RegisteredPlateService  →  app/Services/RegisteredPlateService.php
| Public methods on this class: handle
|
|
| How to follow this file
| Class: App\Console\Commands\RebuildRegisteredPlatesCommand.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Console\Commands;

use App\Services\RegisteredPlateService;
use Illuminate\Console\Command;

class RebuildRegisteredPlatesCommand extends Command
{
    protected $signature = 'plates:rebuild';

    protected $description = 'Rebuild registered_plates scan table from user_vehicles, users, and visitors';

    /**
     * Class: App\Console\Commands\RebuildRegisteredPlatesCommand.
     *
     * handle — Runs before the page.
     *
     * Lets the request through, or stops it.
     */
    public function handle(RegisteredPlateService $plates): int
    {
        $this->info('Rebuilding registered_plates…');
        $count = $plates->rebuild();
        $this->info("Synced {$count} plate(s) for AI / gate scanning.");

        return self::SUCCESS;
    }
}
