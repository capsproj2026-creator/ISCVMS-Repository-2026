<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/StalledVehicle.php
| Class    : App\Models\StalledVehicle
| Other files that mention this class (4 of 4):
|   app/Console/Commands/ImportMysqlToMongo.php
|   app/Http/Controllers/Admin/SettingsController.php
|   app/Http/Controllers/User/DashboardController.php
|   database/seeders/CapstoneSeeder.php
| Public methods on this class: isActive
|
|
| How to follow this file
| Class: App\Models\StalledVehicle.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

class StalledVehicle extends MongoModel
{
    protected $collection = 'stalled_vehicles';

    public $timestamps = false;

    protected $fillable = ['description', 'status'];

    /**
     * Class: App\Models\StalledVehicle.
     *
     * isActive — Answers whether this is a active.
     *
     */
    public function isActive(): bool
    {
        $status = trim((string) ($this->status ?? 'Active'));

        return $status === '' || strcasecmp($status, 'Active') === 0;
    }
}
