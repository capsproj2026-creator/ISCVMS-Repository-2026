<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/RegisteredPlate.php
| Class    : App\Models\RegisteredPlate
| Other files that mention this class (3 of 3):
|   app/Services/GateLogService.php
|   app/Services/RegisteredPlateService.php
|   app/Support/PlateLookup.php
| Public methods on this class: vehicleType
|
|
| How to follow this file
| Class: App\Models\RegisteredPlate.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Flat plate registry for fast gate / AI OCR lookup (one row per plate).
 */
class RegisteredPlate extends MongoModel
{
    public const OWNER_USER = 'user';

    public const OWNER_VISITOR = 'visitor';

    public const STATUS_ACTIVE = 'Active';

    protected $collection = 'registered_plates';

    public $timestamps = true;

    protected $fillable = [
        'plate_number',
        'plate_display',
        'owner_type',
        'owner_id',
        'user_vehicle_id',
        'visitor_id',
        'vehicle_id',
        'vehicle_type_name',
        'vehicle_model',
        'vehicle_color',
        'owner_name',
        'owner_role',
        'id_number',
        'department',
        'status',
        'is_primary',
    ];

    /**
     * Class: App\Models\RegisteredPlate.
     *
     * casts — Tells Laravel how to read these saved fields.
     */
    protected function casts(): array
    {
        return [
            'owner_id' => 'integer',
            'user_vehicle_id' => 'integer',
            'visitor_id' => 'integer',
            'vehicle_id' => 'integer',
            'is_primary' => 'boolean',
        ];
    }

    /**
     * Class: App\Models\RegisteredPlate.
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
