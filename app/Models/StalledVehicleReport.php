<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/StalledVehicleReport.php
| Class    : App\Models\StalledVehicleReport
| Other files that mention this class (3 of 3):
|   app/Http/Controllers/StalledVehicleController.php
|   resources/views/stalled/index.blade.php
|   tests/Feature/ParkingPolicyWorkflowTest.php
| Public methods on this class: user, causeLabel, graceEndsAt, towDeadline, isActive, stage
|
|
| How to follow this file
| Class: App\Models\StalledVehicleReport.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stalled vehicle reported to the GSU through Security: 12-hour grace period, then 3 hours to tow.
 */
class StalledVehicleReport extends MongoModel
{
    protected $collection = 'stalled_vehicle_reports';

    public $timestamps = false;

    public const GRACE_HOURS = 12;

    public const TOW_HOURS = 3;

    public const STATUS_PENDING = 'Pending';

    public const STATUS_ACTIVE = 'Active';

    public const STATUS_REMOVED = 'Removed';

    public const STATUS_DECLINED = 'Declined';

    public const CAUSE_STALLED = 'stalled';

    public const CAUSE_KEY = 'key';

    public const CAUSE_OTHER = 'other';

    protected $fillable = [
        'user_id',
        'owner_name',
        'plate_number',
        'location',
        'cause',
        'other_reason',
        'notes',
        'decline_reason',
        'reported_by',
        'reported_at',
        'status',
        'grace_notified_at',
        'removed_at',
        'removed_by',
        'removal_notes',
    ];

    /**
     * Class: App\Models\StalledVehicleReport.
     *
     * casts — Tells Laravel how to read these saved fields.
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'reported_by' => 'integer',
            'removed_by' => 'integer',
            'reported_at' => 'datetime',
            'grace_notified_at' => 'datetime',
            'removed_at' => 'datetime',
        ];
    }

    /**
     * Class: App\Models\StalledVehicleReport.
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
     * Class: App\Models\StalledVehicleReport.
     *
     * CauseLabel — ParkingPolicyWorkflowTest.php.
     *
     * Used by: StalledVehicleController.php, index.blade.php, ParkingPolicyWorkflowTest.php.
     */
    public function causeLabel(): string
    {
        if ($this->cause === self::CAUSE_KEY) {
            return 'Lost or broken key';
        }

        if ($this->cause === self::CAUSE_OTHER) {
            $custom = trim((string) ($this->other_reason ?? ''));

            return $custom !== '' ? $custom : 'Other';
        }

        return 'Stalled / will not start';
    }

    /**
     * Class: App\Models\StalledVehicleReport.
     *
     * graceEndsAt — Grace ends at.
     *
     * Used by: StalledVehicleController.php, index.blade.php.
     */
    public function graceEndsAt(): CarbonInterface
    {
        return $this->reported_at->copy()->addHours(self::GRACE_HOURS);
    }

    /**
     * Class: App\Models\StalledVehicleReport.
     *
     * towDeadline — Tow deadline.
     *
     * Used by: StalledVehicleController.php, index.blade.php.
     */
    public function towDeadline(): CarbonInterface
    {
        return $this->graceEndsAt()->copy()->addHours(self::TOW_HOURS);
    }

    /**
     * Class: App\Models\StalledVehicleReport.
     *
     * isActive — Answers whether this is a active.
     *
     */
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Class: App\Models\StalledVehicleReport.
     *
     * Stage — ParkingPolicyWorkflowTest.php.
     *
     * Used by: StalledVehicleController.php, index.blade.php, ParkingPolicyWorkflowTest.php.
     */
    public function stage(?CarbonInterface $now = null): string
    {
        if (! $this->isActive()) {
            return 'removed';
        }

        $now ??= now();

        if ($now->lt($this->graceEndsAt())) {
            return 'grace';
        }

        return $now->lt($this->towDeadline()) ? 'tow' : 'overdue';
    }
}
