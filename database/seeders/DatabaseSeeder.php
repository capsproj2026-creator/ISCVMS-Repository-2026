<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : database/seeders/DatabaseSeeder.php
| Class    : Database\Seeders\DatabaseSeeder
| Public methods on this class: run
| Run with: php artisan db:seed (class DatabaseSeeder loads starter data).
|
|
| How to follow this file
| Class: Database\Seeders\DatabaseSeeder.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Class: Database\Seeders\DatabaseSeeder.
     *
     * run — Runs this seeder.
     */
    public function run(): void
    {
        $this->call(CapstoneSeeder::class);
    }
}
