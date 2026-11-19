<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Console/Commands/CheckMongoConnection.php
| Class    : App\Console\Commands\CheckMongoConnection
| Other project classes used by this file:
|   App\Support\MongoConnection  →  app/Support/MongoConnection.php
| Public methods on this class: handle
|
|
| How to follow this file
| Class: App\Console\Commands\CheckMongoConnection.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Console\Commands;

use App\Support\MongoConnection;
use Illuminate\Console\Command;

class CheckMongoConnection extends Command
{
    protected $signature = 'capstone:db-status';

    protected $description = 'Check MongoDB connectivity and show whether the app uses cloud (Atlas) or local database';

    /**
     * Class: App\Console\Commands\CheckMongoConnection.
     *
     * handle — Runs before the page.
     *
     * Lets the request through, or stops it.
     */
    public function handle(): int
    {
        $status = MongoConnection::status();

        $this->info('MongoDB connection status');
        $this->newLine();
        $this->line('Database: '.$status['database']);
        $this->line('Mode: '.($status['cloud'] ? 'MongoDB Atlas (cloud, multi-device)' : 'Local MongoDB (this machine/network only)'));

        if ($status['connected']) {
            $this->components->info('Connected');
            $this->line($status['message']);

            return self::SUCCESS;
        }

        $this->components->error('Not connected');
        $this->line($status['message']);
        $this->error($status['error'] ?? 'Unknown error');
        $this->newLine();

        if ($status['cloud']) {
            $this->warn('Atlas checklist:');
            $this->line('  1. Confirm MONGODB_URI username/password in .env');
            $this->line('  In Atlas → Network Access, allow your current IP or 0.0.0.0/0 for development');
            $this->line('  3. Copy the same .env MongoDB settings to every device running this app');
        } else {
            $this->warn('Start local MongoDB, or switch MONGODB_URI to your Atlas connection string for multi-device access.');
        }

        return self::FAILURE;
    }
}
