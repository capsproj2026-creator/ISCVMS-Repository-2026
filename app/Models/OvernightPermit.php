<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/OvernightPermit.php
| Class    : App\Models\OvernightPermit
| Other files that mention this class (3 of 3):
|   app/Http/Controllers/Admin/OvernightPermitController.php
|   app/Http/Controllers/User/OvernightPermitController.php
|   app/Support/PlateLookup.php
| Public methods on this class: user, coversNow
|
|
| How to follow this file
| Class: App\Models\OvernightPermit.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OvernightPermit extends MongoModel
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $collection = 'overnight_permits';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'plate_number',
        'starts_at',
        'ends_at',
        'reason',
        'proof_path',
        'status',
        'reviewed_by',
        'review_note',
        'created_at',
    ];

    /**
     * Class: App\Models\OvernightPermit.
     *
     * casts — Tells Laravel how to read these saved fields.
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'reviewed_by' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Class: App\Models\OvernightPermit.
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
     * Class: App\Models\OvernightPermit.
     *
     * coversNow — Covers now.
     *
     * Used by: PlateLookup.php.
     */
    public function coversNow(): bool
    {
        if ($this->status !== self::STATUS_APPROVED || $this->starts_at === null || $this->ends_at === null) {
            return false;
        }

        return $this->starts_at->lte(now()) && $this->ends_at->gte(now());
    }
}
