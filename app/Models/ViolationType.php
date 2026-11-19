<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/ViolationType.php
| Class    : App\Models\ViolationType
| Other files that mention this class (8 of 8):
|   app/Console/Commands/ImportMysqlToMongo.php
|   app/Http/Controllers/Admin/SettingsController.php
|   app/Http/Controllers/Admin/ViolationController.php
|   app/Http/Controllers/Guard/ViolationController.php
|   app/Support/TrafficViolations.php
|   database/seeders/CapstoneSeeder.php
|   tests/Feature/AdminOverhaulTest.php
|   tests/Feature/ViolationEvidenceTest.php
|
|
| How to follow this file
| Class: App\Models\ViolationType.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

class ViolationType extends MongoModel
{
    protected $collection = 'violation_types';

    public $timestamps = false;

    protected $fillable = ['violation_name', 'description', 'status'];
}
