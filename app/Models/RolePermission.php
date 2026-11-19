<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/RolePermission.php
| Class    : App\Models\RolePermission
| Other files that mention this class (1 of 1):
|   app/Services/RolePermissionService.php
|
|
| How to follow this file
| Class: App\Models\RolePermission.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

class RolePermission extends MongoModel
{
    protected $collection = 'role_permissions';

    public $timestamps = false;

    public const SINGLETON_ID = 1;

    protected $fillable = [
        'matrix',
    ];

    /**
     * Class: App\Models\RolePermission.
     *
     * casts — Tells Laravel how to read these saved fields.
     *
     * Returns [ 'matrix' => 'array', ].
     */
    protected function casts(): array
    {
        return [
            'matrix' => 'array',
        ];
    }
}
