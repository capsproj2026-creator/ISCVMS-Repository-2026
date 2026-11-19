<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/VisitorRfidCard.php
| Class    : App\Models\VisitorRfidCard
| Other files that mention this class (8 of 8):
|   app/Models/Visitor.php
|   app/Services/DashboardStatsService.php
|   app/Services/RfidAccessService.php
|   app/Services/Sync/AtlasSyncService.php
|   app/Services/VisitorService.php
|   config/services.php
|   config/sync.php
|   tests/Feature/VisitorManagementTest.php
| Public methods on this class: visitor, createdBy, isUsableForGate
|
|
| How to follow this file
| Class: App\Models\VisitorRfidCard.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

use App\Models\Concerns\HasSyncMetadata;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitorRfidCard extends MongoModel
{
    use HasSyncMetadata;

    protected $collection = 'visitor_rfid_cards';

    public const STATUS_AVAILABLE = 'Available';

    public const STATUS_ASSIGNED = 'Assigned';

    public const STATUS_ACTIVE = 'Active';

    public const STATUS_RETURNED = 'Returned';

    public const STATUS_EXPIRED = 'Expired';

    protected $fillable = [
        'rfid_uid',
        'status',
        'visitor_id',
        'assigned_at',
        'expires_at',
        'returned_at',
        'created_by',
    ];

    /**
     * Class: App\Models\VisitorRfidCard.
     *
     * casts — Tells Laravel how to read these saved fields.
     */
    protected function casts(): array
    {
        return [
            'visitor_id' => 'integer',
            'created_by' => 'integer',
            'assigned_at' => 'datetime',
            'expires_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    /**
     * Class: App\Models\VisitorRfidCard.
     *
     * visitor — Links this record to its Visitor.
     *
     * Use it when you need that related record.
     */
    public function visitor(): BelongsTo
    {
        return $this->belongsTo(Visitor::class, 'visitor_id');
    }

    /**
     * Class: App\Models\VisitorRfidCard.
     *
     * createdBy — Links this record to its User.
     *
     * Use it when you need that related record.
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Class: App\Models\VisitorRfidCard.
     *
     * isUsableForGate — Answers whether this is usable for gate.
     *
     * Used by: RfidAccessService.php.
     */
    public function isUsableForGate(): bool
    {
        return in_array((string) $this->status, [
            self::STATUS_ASSIGNED,
            self::STATUS_ACTIVE,
        ], true);
    }
}
