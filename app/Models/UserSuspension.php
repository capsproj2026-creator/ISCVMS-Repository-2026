<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/UserSuspension.php
| Class    : App\Models\UserSuspension
| Other files that mention this class (8 of 8):
|   app/Console/Commands/ImportMysqlToMongo.php
|   app/Console/Commands/PurgeUserDataCommand.php
|   app/Models/User.php
|   app/Services/SanctionEndorsementService.php
|   app/Services/ViolationEnforcementService.php
|   app/Support/OffenseStatus.php
|   app/Support/ParkingSanctions.php
|   tests/Feature/ParkingPolicyWorkflowTest.php
| Public methods on this class: isRevocation, isActive, user
|
|
| How to follow this file
| Class: App\Models\UserSuspension.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSuspension extends MongoModel
{
    protected $collection = 'user_suspensions';

    public $timestamps = false;

    public const KIND_SUSPENSION = 'suspension';

    public const KIND_REVOCATION = 'revocation';

    protected $fillable = [
        'user_id',
        'strike_count',
        'is_suspended',
        'suspended_until',
        'kind',
        'endorsement_id',
        'starts_at',
    ];

    /**
     * Class: App\Models\UserSuspension.
     *
     * casts — Tells Laravel how to read these saved fields.
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'strike_count' => 'integer',
            'is_suspended' => 'boolean',
            'suspended_until' => 'datetime',
            'endorsement_id' => 'integer',
            'starts_at' => 'datetime',
        ];
    }

    /**
     * Class: App\Models\UserSuspension.
     *
     * isRevocation — Answers whether this is a revocation.
     *
     * Used by: User.php, ViolationEnforcementService.php, OffenseStatus.php, and 1 more.
     */
    public function isRevocation(): bool
    {
        if ((string) ($this->kind ?? '') === 'revocation') {
            return true;
        }

        return (bool) $this->is_suspended
            && $this->suspended_until === null
            && (string) ($this->kind ?? '') !== 'suspension';
    }

    /**
     * Class: App\Models\UserSuspension.
     *
     * isActive — Answers whether this is a active.
     *
     */
    public function isActive(): bool
    {
        if (! $this->is_suspended) {
            return false;
        }

        if ($this->suspended_until === null) {
            return true;
        }

        return $this->suspended_until->gte(now());
    }

    /**
     * Class: App\Models\UserSuspension.
     *
     * user — Links this record to its User.
     *
     * Use it when you need that related record.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
