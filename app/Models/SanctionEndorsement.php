<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/SanctionEndorsement.php
| Class    : App\Models\SanctionEndorsement
| Other files that mention this class (9 of 9):
|   app/Http/Controllers/Admin/EndorsementController.php
|   app/Http/Controllers/Admin/ViolationController.php
|   app/Http/Controllers/Vpaf/DashboardController.php
|   app/Http/Controllers/Vpaf/EndorsementController.php
|   app/Services/SanctionEndorsementService.php
|   app/Services/ViolationEnforcementService.php
|   app/Support/OffenseStatus.php
|   resources/views/admin/endorsements.blade.php
|   tests/Feature/ParkingPolicyWorkflowTest.php
| Public methods on this class: user, isOpen, offenseLabel, sanctionLabel, statusLabel
|
|
| How to follow this file
| Class: App\Models\SanctionEndorsement.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 2nd / 3rd offense case endorsed by Security to the GSU (and, for a 3rd offense, by the GSU to the VPAF).
 */
class SanctionEndorsement extends MongoModel
{
    protected $collection = 'sanction_endorsements';

    public $timestamps = false;

    public const STATUS_PENDING_GSU = 'pending_gsu';

    public const STATUS_PENDING_VPAF = 'pending_vpaf';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    /** Closed because the citations behind it were removed. */
    public const STATUS_WITHDRAWN = 'withdrawn';

    /** Removed from the admin and VPAF endorsement lists. Not reopened automatically. */
    public const STATUS_CLEARED = 'cleared';

    /** @var list<string> */
    public const OPEN_STATUSES = [self::STATUS_PENDING_GSU, self::STATUS_PENDING_VPAF];

    protected $fillable = [
        'user_id',
        'offense_level',
        'violation_log_id',
        'plate_number',
        'status',
        'endorsed_by',
        'created_at',
        'gsu_reviewed_by',
        'gsu_reviewed_at',
        'gsu_remarks',
        'vpaf_reviewed_by',
        'vpaf_reviewed_at',
        'vpaf_remarks',
        'effective_from',
        'effective_until',
        'closed_at',
    ];

    /**
     * Class: App\Models\SanctionEndorsement.
     *
     * casts — Tells Laravel how to read these saved fields.
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'offense_level' => 'integer',
            'gsu_reviewed_by' => 'integer',
            'vpaf_reviewed_by' => 'integer',
            'created_at' => 'datetime',
            'gsu_reviewed_at' => 'datetime',
            'vpaf_reviewed_at' => 'datetime',
            'effective_from' => 'datetime',
            'effective_until' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * Class: App\Models\SanctionEndorsement.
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
     * Class: App\Models\SanctionEndorsement.
     *
     * isOpen — Answers whether this is a open.
     *
     * Used by: OffenseStatus.php, endorsements.blade.php.
     */
    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    /**
     * True when this case has been forwarded to (or decided by) the VPAF.
     * GSU-only rejects do not count — they never reached VPAF.
     */
    public function reachedVpaf(): bool
    {
        if ($this->status === self::STATUS_PENDING_VPAF) {
            return true;
        }

        return (int) $this->offense_level >= 3
            && in_array($this->status, [self::STATUS_APPROVED, self::STATUS_REJECTED], true)
            && $this->vpaf_reviewed_at !== null;
    }

    /**
     * User ids whose cases have been endorsed to the VPAF (pending or decided).
     *
     * @return list<int>
     */
    public static function userIdsEndorsedToVpaf(): array
    {
        return static::query()
            ->where(function ($query) {
                $query->where('status', self::STATUS_PENDING_VPAF)
                    ->orWhere(function ($inner) {
                        $inner->where('offense_level', '>=', 3)
                            ->whereIn('status', [self::STATUS_APPROVED, self::STATUS_REJECTED])
                            ->whereNotNull('vpaf_reviewed_at');
                    });
            })
            ->get(['user_id'])
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Whether this user has at least one case endorsed to the VPAF.
     */
    public static function isUserEndorsedToVpaf(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        return static::query()
            ->where(function ($query) use ($userId) {
                $query->where('user_id', $userId)
                    ->orWhere('user_id', (string) $userId);
            })
            ->where(function ($query) {
                $query->where('status', self::STATUS_PENDING_VPAF)
                    ->orWhere(function ($inner) {
                        $inner->where('offense_level', '>=', 3)
                            ->whereIn('status', [self::STATUS_APPROVED, self::STATUS_REJECTED])
                            ->whereNotNull('vpaf_reviewed_at');
                    });
            })
            ->exists();
    }

    /**
     * Class: App\Models\SanctionEndorsement.
     *
     * offenseLabel — Offense label.
     *
     * Used by: OffenseStatus.php, endorsements.blade.php.
     */
    public function offenseLabel(): string
    {
        return $this->offense_level >= 3 ? '3rd Offense' : '2nd Offense';
    }

    /**
     * Class: App\Models\SanctionEndorsement.
     *
     * sanctionLabel — Sanction label.
     *
     * Used by: OffenseStatus.php, endorsements.blade.php, dashboard.blade.php, and 1 more.
     */
    public function sanctionLabel(): string
    {
        return $this->offense_level >= 3
            ? 'Revocation of parking privileges'
            : 'Six-month parking permit suspension';
    }

    /**
     * Class: App\Models\SanctionEndorsement.
     *
     * statusLabel — Status label.
     *
     * Used by: OffenseStatus.php, endorsements.blade.php.
     */
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_GSU => 'Awaiting GSU review',
            self::STATUS_PENDING_VPAF => 'Awaiting VPAF approval',
            self::STATUS_APPROVED => $this->offense_level >= 3 ? 'Approved by VPAF' : 'Approved by GSU',
            self::STATUS_REJECTED => 'Not approved',
            self::STATUS_WITHDRAWN => 'Withdrawn',
            default => (string) $this->status,
        };
    }
}
