<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/Vehicle.php
| Class    : App\Models\Vehicle
| Other files that mention this class (14 of 72):
|   app/Console/Commands/ImportMysqlToMongo.php
|   app/Console/Commands/TestMailCommand.php
|   app/Http/Controllers/Auth/RegisterController.php
|   app/Http/Controllers/Guard/ViolationController.php
|   app/Http/Controllers/LegalPageController.php
|   app/Http/Controllers/ProfileController.php
|   app/Http/Controllers/StalledVehicleController.php
|   app/Http/Controllers/VisitorController.php
|   app/Http/Controllers/VisitorPreRegistrationController.php
|   app/Mail/RegistrationStatusMail.php
|   app/Models/GateLog.php
|   app/Models/ParkingArea.php
|   app/Models/RegisteredPlate.php
|   app/Models/User.php
|   … +58 more files (search the project for this class name)
|
|
| How to follow this file
| Class: App\Models\Vehicle.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

class Vehicle extends MongoModel
{
    protected $collection = 'vehicles';

    public $timestamps = false;

    protected $fillable = ['vehicle_name'];
}
