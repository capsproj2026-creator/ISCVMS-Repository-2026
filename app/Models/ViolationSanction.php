<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/ViolationSanction.php
| Class    : App\Models\ViolationSanction
| Other files that mention this class (3 of 3):
|   app/Console/Commands/ImportMysqlToMongo.php
|   app/Support/ViolationSanctionPresenter.php
|   database/seeders/CapstoneSeeder.php
|
|
| How to follow this file
| Class: App\Models\ViolationSanction.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

class ViolationSanction extends MongoModel
{
    protected $collection = 'violation_sanctions';

    public $timestamps = false;

    protected $fillable = ['sanctions_name', 'description'];
}
