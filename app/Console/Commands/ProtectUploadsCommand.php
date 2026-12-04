<?php

namespace App\Console\Commands;

use App\Support\UploadBackup;
use Illuminate\Console\Command;

/**
 * Keep uploaded files from being removed with a normal delete.
 */
class ProtectUploadsCommand extends Command
{
    protected $signature = 'iscvms:protect-uploads';

    protected $description = 'Copy uploads into the backup and mark those folders append-only';

    public function handle(): int
    {
        $protected = UploadBackup::protect();

        $this->info('Upload backup: '.UploadBackup::root());
        $this->info($protected['files'].' files kept.');
        if ($protected['locked'] === 0) {
            $this->warn('Folders were not marked append-only. On the server, run this command as root.');
        } else {
            $this->info($protected['locked'].' folders are append-only. A normal delete will fail.');
        }

        return self::SUCCESS;
    }
}
