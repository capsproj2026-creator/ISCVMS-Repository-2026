<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/UserVehicle.php
| Class    : App\Models\UserVehicle
| Other files that mention this class (8 of 8):
|   app/Http/Controllers/ProfileController.php
|   app/Models/User.php
|   app/Services/GateLogService.php
|   app/Services/RegisteredPlateService.php
|   app/Services/UserVehicleService.php
|   app/Support/PlateLookup.php
|   resources/views/profile/edit.blade.php
|   tests/Feature/UserVehicleProfileTest.php
| Public methods on this class: user, vehicleType
|
|
| How to follow this file
| Class: App\Models\UserVehicle.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserVehicle extends MongoModel
{
    /** Maximum vehicles a student/staff member may register. */
    public const MAX_PER_USER = 2;

    protected $collection = 'user_vehicles';

    public $timestamps = true;

    protected $fillable = [
        'user_id',
        'vehicle_id',
        'plate_number',
        'vehicle_model',
        'vehicle_color',
        'is_primary',
    ];

    /**
     * Class: App\Models\UserVehicle.
     *
     * casts — Tells Laravel how to read these saved fields.
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'vehicle_id' => 'integer',
            'is_primary' => 'boolean',
        ];
    }

    /**
     * Class: App\Models\UserVehicle.
     *
     * user — Links this record to its User.
     *
     * Use it when you need that related record.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Class: App\Models\UserVehicle.
     *
     * vehicleType — Links this record to its Vehicle.
     *
     * Use it when you need that related record.
     */
    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }
}
