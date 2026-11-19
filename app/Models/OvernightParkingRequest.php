<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/OvernightParkingRequest.php
| Class    : App\Models\OvernightParkingRequest
| Other files that mention this class (6 of 6):
|   app/Http/Controllers/OvernightParkingController.php
|   app/Http/Controllers/User/OvernightParkingController.php
|   app/Services/OvernightParkingService.php
|   resources/views/overnight/index.blade.php
|   resources/views/user/overnight-parking.blade.php
|   tests/Feature/ParkingPolicyWorkflowTest.php
| Public methods on this class: user, coversNight, nightsLabel
|
|
| How to follow this file
| Class: App\Models\OvernightParkingRequest.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Employee request to leave a vehicle parked overnight (10:00 p.m. – 5:00 a.m.), approved by the GSU.
 * first_night / last_night are Y-m-d dates; night D runs from D 10:00 p.m. to D+1 5:00 a.m.
 */
class OvernightParkingRequest extends MongoModel
{
    protected $collection = 'overnight_parking_requests';

    public $timestamps = false;

    public const STATUS_PENDING = 'Pending';

    public const STATUS_APPROVED = 'Approved';

    public const STATUS_DENIED = 'Denied';

    public const STATUS_CANCELLED = 'Cancelled';

    protected $fillable = [
        'user_id',
        'plate_number',
        'area_id',
        'area_name',
        'first_night',
        'last_night',
        'reason',
        'proof_path',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_remarks',
        'created_at',
    ];

    /**
     * Class: App\Models\OvernightParkingRequest.
     *
     * casts — Tells Laravel how to read these saved fields.
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'area_id' => 'integer',
            'reviewed_by' => 'integer',
            'reviewed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Class: App\Models\OvernightParkingRequest.
     *
     * user — Links this record to its User.
     *
     * Use it when you need that related record.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Class: App\Models\OvernightParkingRequest.
     *
     * coversNight — Covers night.
     *
     * Used by: OvernightParkingService.php, index.blade.php.
     */
    public function coversNight(string $night): bool
    {
        return (string) $this->first_night <= $night && $night <= (string) $this->last_night;
    }

    /**
     * Class: App\Models\OvernightParkingRequest.
     *
     * nightsLabel — Nights label.
     *
     * Used by: OvernightParkingController.php, index.blade.php, overnight-parking.blade.php.
     */
    public function nightsLabel(): string
    {
        $first = ph_date($this->first_night, 'M j, Y');

        if ((string) $this->first_night === (string) $this->last_night) {
            return 'Night of '.$first;
        }

        return 'Nights of '.$first.' to '.ph_date($this->last_night, 'M j, Y');
    }
}
