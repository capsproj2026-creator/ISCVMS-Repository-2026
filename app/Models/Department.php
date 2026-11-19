<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/Department.php
| Class    : App\Models\Department
| Other files that mention this class (10 of 10):
|   app/Console/Commands/ImportMysqlToMongo.php
|   app/Http/Controllers/Auth/RegisterController.php
|   app/Models/User.php
|   database/seeders/CapstoneSeeder.php
|   resources/views/admin/view-user.blade.php
|   resources/views/auth/register.blade.php
|   resources/views/guard/partials/ai-plate-scan-card.blade.php
|   resources/views/guard/partials/plate-lookup-result.blade.php
|   resources/views/guard/plate-lookup.blade.php
|   resources/views/partials/public-footer.blade.php
|
|
| How to follow this file
| Class: App\Models\Department.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

class Department extends MongoModel
{
    protected $collection = 'departments';

    public $timestamps = false;

    protected $fillable = ['departmentcode', 'departmentname'];
}
