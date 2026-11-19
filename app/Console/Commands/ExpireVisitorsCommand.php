<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Console/Commands/ExpireVisitorsCommand.php
| Class    : App\Console\Commands\ExpireVisitorsCommand
| Other project classes used by this file:
|   App\Services\VisitorService  →  app/Services/VisitorService.php
| Public methods on this class: handle
|
|
| How to follow this file
| Class: App\Console\Commands\ExpireVisitorsCommand.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Console\Commands;

use App\Services\VisitorService;
use Illuminate\Console\Command;

class ExpireVisitorsCommand extends Command
{
    protected $signature = 'visitors:expire';

    protected $description = 'Expire visitors and temporary RFID cards past expected exit time';

    /**
     * Class: App\Console\Commands\ExpireVisitorsCommand.
     *
     * handle — Runs before the page.
     *
     * Lets the request through, or stops it.
     */
    public function handle(VisitorService $visitors): int
    {
        $count = $visitors->expireOverdue();
        $this->info("Expired {$count} visitor visit(s).");

        return self::SUCCESS;
    }
}
