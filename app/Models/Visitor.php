<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/Visitor.php
| Class    : App\Models\Visitor
| Other files that mention this class (14 of 40):
|   app/Http/Controllers/AccessLogController.php
|   app/Http/Controllers/DeliveryRegistrationController.php
|   app/Http/Controllers/ParkingController.php
|   app/Http/Controllers/VisitorController.php
|   app/Http/Controllers/VisitorPreRegistrationController.php
|   app/Mail/VisitorPreRegisterMail.php
|   app/Models/GateLog.php
|   app/Models/ParkingArea.php
|   app/Models/ParkingSlot.php
|   app/Models/VisitorRfidCard.php
|   app/Services/AiParkingViolationService.php
|   app/Services/DashboardStatsService.php
|   app/Services/GateLogService.php
|   app/Services/NavigationService.php
|   … +26 more files (search the project for this class name)
| Public methods on this class: vehicleType, rfidCard, registeredBy, displayName, isActive, isExpiredByTime, isSelfPreRegistered, isDelivery, durationLabel
|
|
| How to follow this file
| Class: App\Models\Visitor.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

use App\Models\Concerns\HasSyncMetadata;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Visitor extends MongoModel
{
    use HasSyncMetadata;

    protected $collection = 'visitors';

    public const STATUS_WAITING = 'Waiting';

    public const STATUS_INSIDE = 'Inside';

    public const STATUS_OUTSIDE = 'Outside';

    public const STATUS_EXPIRED = 'Expired';

    public const STATUS_COMPLETED = 'Completed';

    public const SOURCE_GUARD = 'guard';

    public const SOURCE_SELF = 'self';

    public const SOURCE_DELIVERY = 'delivery';

    /** @var list<string> */
    public const ACTIVE_STATUSES = [
        self::STATUS_WAITING,
        self::STATUS_INSIDE,
        self::STATUS_OUTSIDE,
        self::STATUS_EXPIRED,
    ];

    protected $fillable = [
        'first_name',
        'last_name',
        'middle_name',
        'contact_number',
        'email',
        'purpose',
        'office_to_visit',
        'expected_exit_at',
        'plate_number',
        'vehicle_id',
        'vehicle_color',
        'visitor_rfid_card_id',
        'rfid_uid',
        'status',
        'time_in',
        'time_out',
        'registered_by',
        'notes',
        'confirmation_code',
        'registration_source',
        'form_completed_at',
    ];

    /**
     * Class: App\Models\Visitor.
     *
     * casts — Tells Laravel how to read these saved fields.
     */
    protected function casts(): array
    {
        return [
            'vehicle_id' => 'integer',
            'visitor_rfid_card_id' => 'integer',
            'registered_by' => 'integer',
            'expected_exit_at' => 'datetime',
            'time_in' => 'datetime',
            'time_out' => 'datetime',
            'form_completed_at' => 'datetime',
        ];
    }

    /**
     * Class: App\Models\Visitor.
     *
     * vehicleType — Links this record to its Vehicle.
     *
     * Use it when you need that related record.
     */
    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    /**
     * Class: App\Models\Visitor.
     *
     * rfidCard — Links this record to its VisitorRfidCard.
     *
     * Use it when you need that related record.
     */
    public function rfidCard(): BelongsTo
    {
        return $this->belongsTo(VisitorRfidCard::class, 'visitor_rfid_card_id');
    }

    /**
     * Class: App\Models\Visitor.
     *
     * registeredBy — Links this record to its User.
     *
     * Use it when you need that related record.
     */
    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    /**
     * Class: App\Models\Visitor.
     *
     * displayName — Shows the name.
     *
     */
    public function displayName(): string
    {
        $parts = array_filter([
            trim((string) $this->first_name),
            trim((string) ($this->middle_name ?? '')),
            trim((string) $this->last_name),
        ]);

        return trim(implode(' ', $parts)) ?: 'Visitor';
    }

    /**
     * Class: App\Models\Visitor.
     *
     * isActive — Answers whether this is a active.
     *
     */
    public function isActive(): bool
    {
        return in_array((string) $this->status, self::ACTIVE_STATUSES, true);
    }

    /**
     * Class: App\Models\Visitor.
     *
     * isExpiredByTime — Answers whether this is a expired by time.
     *
     * Used by: GateLogService.php, RfidAccessService.php, VisitorService.php.
     */
    public function isExpiredByTime(?Carbon $at = null): bool
    {
        if (! $this->expected_exit_at) {
            return false;
        }

        return $this->expected_exit_at->lte($at ?? now());
    }

    /**
     * Class: App\Models\Visitor.
     *
     * isSelfPreRegistered — Answers whether this is a self pre registered.
     *
     * Used by: VisitorController.php, active.blade.php, history.blade.php.
     */
    public function isSelfPreRegistered(): bool
    {
        return (string) ($this->registration_source ?? '') === self::SOURCE_SELF;
    }

    /**
     * Class: App\Models\Visitor.
     *
     * isDelivery — Answers whether this is a delivery.
     *
     * Used by: DeliveryRegistrationController.php, VisitorController.php, VisitorService.php, and
     * 2 more.
     */
    public function isDelivery(): bool
    {
        return (string) ($this->registration_source ?? '') === self::SOURCE_DELIVERY;
    }

    /**
     * Class: App\Models\Visitor.
     *
     * durationLabel — Duration label.
     *
     * Used by: history.blade.php.
     */
    public function durationLabel(): string
    {
        if (! $this->time_in || ! $this->time_out) {
            return '—';
        }

        $minutes = $this->time_in->diffInMinutes($this->time_out);
        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        if ($hours > 0) {
            return "{$hours}h {$mins}m";
        }

        return "{$mins}m";
    }
}
