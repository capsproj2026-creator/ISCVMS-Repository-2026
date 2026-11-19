<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/UserRole.php
| Class    : App\Models\UserRole
| Other files that mention this class (6 of 6):
|   app/Console/Commands/ImportMysqlToMongo.php
|   app/Models/User.php
|   app/Providers/AppServiceProvider.php
|   database/seeders/CapstoneSeeder.php
|   scripts/ensure_test_users.php
|   tests/Unit/UserDisplayRoleTest.php
| Public methods on this class: users
|
|
| How to follow this file
| Class: App\Models\UserRole.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class UserRole extends MongoModel
{
    protected $collection = 'user_roles';

    public $timestamps = false;

    protected $fillable = ['role_name'];

    /**
     * Class: App\Models\UserRole.
     *
     * users — Links this record to its User rows.
     *
     * Use it when you need that list.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'user_role_id');
    }
}
