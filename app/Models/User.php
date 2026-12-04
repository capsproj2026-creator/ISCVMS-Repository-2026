<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/User.php
| Class    : App\Models\User
| Other files that mention this class (14 of 117):
|   app/Console/Commands/ImportMysqlToMongo.php
|   app/Console/Commands/PurgeUserDataCommand.php
|   app/Console/Commands/RetryPendingVerificationEmailsCommand.php
|   app/Http/Controllers/AccessLogController.php
|   app/Http/Controllers/Admin/EndorsementController.php
|   app/Http/Controllers/Admin/GuardRegistrationController.php
|   app/Http/Controllers/Admin/RegistrationController.php
|   app/Http/Controllers/Admin/ReportController.php
|   app/Http/Controllers/Admin/RfidController.php
|   app/Http/Controllers/Admin/SettingsController.php
|   app/Http/Controllers/Admin/UserManagementController.php
|   app/Http/Controllers/Admin/ViolationController.php
|   app/Http/Controllers/Admin/VpafAccountController.php
|   app/Http/Controllers/Auth/EmailCheckController.php
|   … +103 more files (search the project for this class name)
| Public methods on this class: isTemporaryAccount, isUnregisteredStudentFaculty, displayRoleLabel, displayEmail, temporaryAccessExpired, role, department, vehicleType, vehicles, notifications, gateLogs, roleName, …
|
|
| How to follow this file
| Class: App\Models\User.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

use App\Models\Concerns\HasSequentialId;
use App\Models\Concerns\HasSyncMetadata;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use MongoDB\Laravel\Auth\User as Authenticatable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasSequentialId;
    use HasSyncMetadata;
    use MustVerifyEmailTrait;
    use Notifiable;

    public const STATUS_PENDING = 'Pending';

    public const STATUS_GRANTED = 'Granted';

    public const STATUS_DENIED = 'Denied';

    public const STATUS_LOCKED = 'Locked';

    public const MAX_STRIKES = 3;

    public const GATE_ACCESS_PENDING = 'Pending';

    public const GATE_ACCESS_GRANTED = 'Granted';

    public const GATE_ACCESS_DENIED = 'Denied';

    /** @deprecated Legacy value; treat the same as GRANTED in hasGateAccess() */
    public const GATE_ACCESS_LEGACY = 'Access';

    /** User-facing name for the stored Staff role. */
    public const STAFF_DISPLAY_LABEL = 'Teaching / Non-teaching Staff';

    public const GATE_ACCESS_REMEDIAL = 'Remedial';

    public const REGISTRATION_PENDING = 'pending';

    public const REGISTRATION_GRANTED = 'granted';

    public const REGISTRATION_DECLINED_REMEDIAL = 'declined_remedial';

    public const REGISTRATION_DENIED_FINAL = 'denied_final';

    public const DECLINE_CATEGORY_DOCUMENTS_ILLEGIBLE = 'documents_illegible';

    public const DECLINE_CATEGORY_LICENSE_EXPIRED = 'license_expired';

    public const DECLINE_CATEGORY_OR_CR_INVALID = 'or_cr_invalid';

    public const DECLINE_CATEGORY_OTHER = 'other';

    /** @var list<string> */
    public const DECLINE_CATEGORIES = [
        self::DECLINE_CATEGORY_DOCUMENTS_ILLEGIBLE,
        self::DECLINE_CATEGORY_LICENSE_EXPIRED,
        self::DECLINE_CATEGORY_OR_CR_INVALID,
        self::DECLINE_CATEGORY_OTHER,
    ];

    protected $connection = 'mongodb';

    protected $collection = 'users';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'int';

    public $timestamps = false;

    const CREATED_AT = 'created_at';

    protected $fillable = [
        'fullname',
        'profile_pic',
        'phone_number',
        'email',
        'password',
        'user_role_id',
        'department_code',
        'vehicle_id',
        'id_number',
        'plate_number',
        'driver_license',
        'driver_license_number',
        'or_cr_photo',
        'lto_or_photo',
        'lto_cr_photo',
        'address',
        'application_date',
        'vehicle_model',
        'vehicle_color',
        'ownership_type',
        'ownership_other',
        'usage_type',
        'usage_other',
        'affiliation',
        'affiliation_other',
        'course_year_section',
        'status',
        'strike_count',
        'Gate_access',
        'rfid_uid',
        'temp_rfid_uid',
        'payment_status',
        'payment_reference',
        'paid_at',
        'google_id',
        'job_title',
        'id_document',
        'declined_at',
        'decline_remarks',
        'last_decline_remarks',
        'registration_state',
        'decline_category',
        'remedial_expires_at',
        'remedial_gate_enabled',
        'resubmitted_at',
        'document_resubmit_count',
        'account_type',
        'temporary_expires_at',
        'temporary_sequence',
        'temp_identity_key',
        'temp_conversion_token',
        'credential_photo_hashes',
        'credential_photo_ahashes',
        'email_verified_at',
        'email_verification_token',
        'email_verification_expires_at',
        'created_at',
    ];

    protected $hidden = [
        'password',
    ];

    /**
     * Class: App\Models\User.
     *
     * casts — Tells Laravel how to read these saved fields.
     */
    protected function casts(): array
    {
        return [
            'strike_count' => 'integer',
            'user_role_id' => 'integer',
            'vehicle_id' => 'integer',
            'created_at' => 'datetime',
            'application_date' => 'datetime',
            'declined_at' => 'datetime',
            'remedial_expires_at' => 'datetime',
            'resubmitted_at' => 'datetime',
            'remedial_gate_enabled' => 'boolean',
            'document_resubmit_count' => 'integer',
            'temporary_expires_at' => 'datetime',
            'temporary_sequence' => 'integer',
            'paid_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'email_verification_expires_at' => 'datetime',
            'credential_photo_hashes' => 'array',
            'credential_photo_ahashes' => 'array',
        ];
    }

    /**
     * Class: App\Models\User.
     *
     * isTemporaryAccount — Answers whether this is a temporary account.
     *
     * Used by: RegistrationController.php, RfidController.php, EmailVerificationController.php,
     * and 6 more.
     */
    public function isTemporaryAccount(): bool
    {
        return ($this->account_type ?? '') === \App\Services\TemporaryRfidService::ACCOUNT_TEMPORARY;
    }

    /**
     * Class: App\Models\User.
     *
     * isUnregisteredStudentFaculty — Answers whether this is an unregistered student or faculty member.
     *
     * Used by: registrations.blade.php, rfid-assignment.blade.php, user-management.blade.php, and
     * 1 more.
     */
    public function isUnregisteredStudentFaculty(): bool
    {
        if ($this->isTemporaryAccount()) {
            return true;
        }

        $name = mb_strtolower(trim((string) ($this->fullname ?? $this->name ?? '')));

        return in_array($name, [
            mb_strtolower(\App\Services\TemporaryRfidService::PLACEHOLDER_NAME),
            'temporary access',
            'unregistered student / faculty',
            'unregistered student/faculty',
        ], true);
    }

    /**
     * Class: App\Models\User.
     *
     * displayRoleLabel — Shows the role label.
     *
     * Used by: AccessLogController.php, ReportController.php, AiParkingViolationService.php, and
     * 18 more.
     */
    public function displayRoleLabel(): string
    {
        if ($this->isUnregisteredStudentFaculty()) {
            return 'Student / Faculty';
        }

        $name = $this->roleName();

        return strcasecmp($name, 'Staff') === 0 ? self::STAFF_DISPLAY_LABEL : $name;
    }

    /**
     * Class: App\Models\User.
     *
     * displayEmail — Shows the email user-management.
     *
     * Used by: registrations.blade.php, rfid-assignment.blade.php, user-management.blade.php, and
     * 1 more.
     */
    public function displayEmail(): string
    {
        $email = trim((string) ($this->email ?? ''));
        if ($this->isUnregisteredStudentFaculty() || $email === '' || str_ends_with(strtolower($email), '.invalid')) {
            return '—';
        }

        return $email;
    }

    /**
     * Class: App\Models\User.
     *
     * temporaryAccessExpired — Temporary access expired.
     *
     * Used by: RfidAccessService.php.
     */
    public function temporaryAccessExpired(): bool
    {
        if (! $this->isTemporaryAccount()) {
            return false;
        }

        $expires = $this->temporary_expires_at;

        return $expires !== null && $expires->lte(now());
    }

    /**
     * Class: App\Models\User.
     *
     * role — Links this record to its UserRole.
     *
     * Use it when you need that related record.
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(UserRole::class, 'user_role_id');
    }

    /**
     * Class: App\Models\User.
     *
     * department — Links this record to its Department.
     *
     * Use it when you need that related record.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_code', 'departmentcode');
    }

    /**
     * Class: App\Models\User.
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
     * Class: App\Models\User.
     *
     * vehicles — Links this record to its UserVehicle rows.
     *
     * Use it when you need that list.
     */
    public function vehicles(): HasMany
    {
        return $this->hasMany(UserVehicle::class, 'user_id');
    }

    /**
     * Class: App\Models\User.
     *
     * notifications — Links this record to its Notification rows.
     *
     * Use it when you need that list.
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Class: App\Models\User.
     *
     * gateLogs — Links this record to its GateLog rows.
     *
     * Use it when you need that list.
     */
    public function gateLogs(): HasMany
    {
        return $this->hasMany(GateLog::class);
    }

    /**
     * Class: App\Models\User.
     *
     * roleName — Role name.
     *
     * Used by: ViolationController.php, ParkingController.php, EnsureRole.php, and 14 more.
     */
    public function roleName(): string
    {
        return $this->role?->role_name ?? 'User';
    }

    /**
     * Class: App\Models\User.
     *
     * getNameAttribute — Legacy imports may store the person name as "fullname" or "Name".
     *
     */
    public function getNameAttribute($value = null): ?string
    {
        if (is_string($value) && trim($value) !== '') {
            return $value;
        }

        foreach (['name', 'fullname', 'Name'] as $key) {
            $candidate = $this->attributes[$key] ?? null;
            if (is_string($candidate) && trim($candidate) !== '') {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Class: App\Models\User.
     *
     * setNameAttribute — Sets the name attribute.
     *
     */
    public function setNameAttribute(?string $value): void
    {
        $this->attributes['name'] = $value;

        foreach (['fullname', 'Name'] as $legacyKey) {
            if (array_key_exists($legacyKey, $this->attributes)) {
                $this->attributes[$legacyKey] = $value;
            }
        }
    }

    /**
     * Class: App\Models\User.
     *
     * displayName — Shows the name.
     *
     */
    public function displayName(): string
    {
        $name = trim((string) ($this->name ?? ''));

        return $name !== '' ? $name : 'Unknown';
    }

    /**
     * Class: App\Models\User.
     *
     * isGranted — Answers whether this is a granted.
     *
     * Used by: PlateLookup.php.
     */
    public function isGranted(): bool
    {
        return $this->status === self::STATUS_GRANTED;
    }

    /**
     * Class: App\Models\User.
     *
     * isLocked — Answers whether this is a locked more.
     *
     * Used by: RegistrationController.php, ReportController.php, RfidController.php.
     */
    public function isLocked(): bool
    {
        return $this->status === self::STATUS_LOCKED || $this->status === 'Suspended';
    }

    private ?UserSuspension $parkingSanctionMemo = null;

    private bool $parkingSanctionLoaded = false;

    /**
     * Class: App\Models\User.
     *
     * activeParkingSanction — GSU-approved six-month suspension or VPAF-approved revocation
     * currently in force.
     *
     * currently in force.
     *
     * Used by: ViolationEnforcementService.php, ParkingPolicyWorkflowTest.php.
     */
    public function activeParkingSanction(): ?UserSuspension
    {
        if (! $this->parkingSanctionLoaded) {
            $this->parkingSanctionLoaded = true;
            $this->parkingSanctionMemo = UserSuspension::query()
                ->where('user_id', $this->id)
                ->where('is_suspended', true)
                ->get()
                ->first(fn (UserSuspension $row) => $row->isActive());
        }

        return $this->parkingSanctionMemo;
    }

    /**
     * Class: App\Models\User.
     *
     * forgetParkingSanction — Forget parking sanction.
     *
     * Used by: SanctionEndorsementService.php, ViolationEnforcementService.php,
     * ParkingPolicyWorkflowTest.php.
     */
    public function forgetParkingSanction(): void
    {
        $this->parkingSanctionLoaded = false;
        $this->parkingSanctionMemo = null;
    }

    /**
     * Class: App\Models\User.
     *
     * parkingSanctionReason — Parking sanction reason.
     *
     * Used by: GateLogService.php, RfidAccessService.php, ParkingPolicyWorkflowTest.php.
     */
    public function parkingSanctionReason(): ?string
    {
        $sanction = $this->activeParkingSanction();
        if (! $sanction) {
            return null;
        }

        if ($sanction->isRevocation()) {
            return 'Parking privileges revoked (3rd offense). Contact the GSU office.';
        }

        return 'Parking permit suspended until '.ph_date($sanction->suspended_until, 'M j, Y').' (2nd offense).';
    }

    /**
     * Class: App\Models\User.
     *
     * registrationState — Registration state.
     *
     * Used by: RegistrationCooldown.php, CapstoneSystemPassTest.php, RemedialRegistrationTest.php.
     */
    public function registrationState(): string
    {
        $state = trim((string) ($this->registration_state ?? ''));
        if ($state !== '') {
            return $state;
        }

        if ($this->isGranted()) {
            return self::REGISTRATION_GRANTED;
        }

        if ($this->status === self::STATUS_DENIED) {
            return self::REGISTRATION_DENIED_FINAL;
        }

        return self::REGISTRATION_PENDING;
    }

    /**
     * Class: App\Models\User.
     *
     * isRemedialDeclined — Answers whether this is a remedial declined.
     *
     * Used by: RegistrationResubmitController.php, RemedialRfidService.php, RfidAccessService.php,
     * and 5 more.
     */
    public function isRemedialDeclined(): bool
    {
        return $this->registrationState() === self::REGISTRATION_DECLINED_REMEDIAL;
    }

    /**
     * Class: App\Models\User.
     *
     * isFinalDenied — Answers whether this is a final denied.
     *
     * Used by: RegistrationCooldown.php, RemedialRegistrationTest.php.
     */
    public function isFinalDenied(): bool
    {
        return $this->registrationState() === self::REGISTRATION_DENIED_FINAL;
    }

    /**
     * Class: App\Models\User.
     *
     * remedialAccessExpired — Remedial access expired.
     *
     * Used by: RemedialRfidService.php, RfidAccessService.php, RegistrationCooldown.php, and 2
     * more.
     */
    public function remedialAccessExpired(): bool
    {
        if (! $this->isRemedialDeclined()) {
            return false;
        }

        $expires = $this->remedial_expires_at;

        return $expires !== null && $expires->lte(now());
    }

    /**
     * Class: App\Models\User.
     *
     * hasPendingResubmission — Answers whether this has pending resubmission.
     *
     * Used by: dashboard.blade.php, RemedialRegistrationTest.php.
     */
    public function hasPendingResubmission(): bool
    {
        return $this->status === self::STATUS_PENDING
            && $this->resubmitted_at !== null
            && filled($this->last_decline_remarks ?? null);
    }

    /**
     * Class: App\Models\User.
     *
     * canAccessRemedialPortal — Answers whether this can access remedial portal.
     *
     * Used by: RemedialRegistrationTest.php.
     */
    public function canAccessRemedialPortal(): bool
    {
        if (! $this->isRemedialDeclined() || $this->isLocked()) {
            return false;
        }

        if ($this->remedialAccessExpired()) {
            return false;
        }

        return $this->hasVerifiedEmail();
    }

    /**
     * Class: App\Models\User.
     *
     * canAccessPortal — Answers whether this can access portal.
     *
     * Used by: EmailVerificationController.php, LoginController.php, RegisterController.php, and 7
     * more.
     */
    public function canAccessPortal(): bool
    {
        if ($this->isLocked()) {
            return false;
        }

        if ($this->isGranted()) {
            return true;
        }

        if ($this->hasPendingResubmission()) {
            return $this->hasVerifiedEmail();
        }

        return $this->canAccessRemedialPortal();
    }

    /**
     * Class: App\Models\User.
     *
     * declineCategoryLabel — Decline category label.
     *
     * Used by: dashboard.blade.php, registration-resubmit.blade.php.
     */
    public function declineCategoryLabel(): ?string
    {
        return match ($this->decline_category) {
            self::DECLINE_CATEGORY_DOCUMENTS_ILLEGIBLE => 'Documents not readable',
            self::DECLINE_CATEGORY_LICENSE_EXPIRED => 'Driver\'s license expired',
            self::DECLINE_CATEGORY_OR_CR_INVALID => 'OR/CR invalid or expired',
            self::DECLINE_CATEGORY_OTHER => 'Other',
            default => null,
        };
    }

    /**
     * Class: App\Models\User.
     *
     * hasGateAccess — Answers whether this has gate access.
     *
     * Used by: RfidController.php, GateLogService.php, RfidAccessService.php, and 1 more.
     */
    public function hasGateAccess(): bool
    {
        // Parking suspension/revocation is enforced separately on Entry only
        // (see parkingSanctionReason), so Exit remains available for people already inside.
        return in_array($this->Gate_access ?? '', [
            self::GATE_ACCESS_GRANTED,
            self::GATE_ACCESS_LEGACY,
        ], true);
    }

    /**
     * Class: App\Models\User.
     *
     * isCampusVehicleOwner — Answers whether this is a campus vehicle owner.
     *
     * Used by: RegistrationController.php, RfidAccessService.php.
     */
    public function isCampusVehicleOwner(): bool
    {
        return in_array((int) ($this->user_role_id ?? 0), [
            \App\Services\NavigationService::ROLE_STUDENT,
            \App\Services\NavigationService::ROLE_STAFF,
        ], true);
    }

    /**
     * Class: App\Models\User.
     *
     * gateRoleLabel — Gate role label.
     *
     * Used by: RfidAccessService.php, GateScanPresenter.php, UserDisplayRoleTest.php.
     */
    public function gateRoleLabel(): string
    {
        $label = $this->displayRoleLabel();

        return $label !== '' ? $label : 'Unknown';
    }

    /**
     * Class: App\Models\User.
     *
     * loginBlockedReason — Login blocked reason.
     *
     * Used by: GoogleAuthController.php, LoginController.php, EnsureGranted.php.
     */
    public function loginBlockedReason(): ?string
    {
        if ($this->isLocked()) {
            return 'Your account is locked. Contact the GSU office.';
        }

        if ($this->isTemporaryAccount()) {
            if ($this->temporaryAccessExpired()) {
                return \App\Services\TemporaryRfidService::EXPIRED_MESSAGE;
            }

            return 'This is an unregistered student/faculty gate pass. Complete vehicle registration to keep campus access.';
        }

        if ($this->isRemedialDeclined()) {
            if ($this->remedialAccessExpired()) {
                return \App\Services\RemedialRfidService::EXPIRED_MESSAGE;
            }

            if ($this->canAccessRemedialPortal()) {
                return null;
            }

            return \App\Services\RemedialRfidService::GATE_DISABLED_MESSAGE;
        }

        if ($this->isFinalDenied() || ($this->status === self::STATUS_DENIED && ! $this->isRemedialDeclined())) {
            $remarks = trim((string) ($this->decline_remarks ?? ''));

            return $remarks !== ''
                ? 'Your registration was declined: '.$remarks
                : 'Your registration was declined.';
        }

        if ($this->hasPendingResubmission()) {
            return null;
        }

        if ($this->status === self::STATUS_PENDING) {
            return 'Account is awaiting Admin approval.';
        }

        if (! $this->isGranted()) {
            return 'You do not have access to this system.';
        }

        return null;
    }

    /**
     * Class: App\Models\User.
     *
     * resolveDocumentAbsolutePath — Finds the document absolute path.
     *
     * Used by: UserManagementController.php.
     */
    public function resolveDocumentAbsolutePath(string $field, string $directory): ?string
    {
        $path = $this->uploadedDocumentPath($field, $directory);
        if (! $path) {
            return null;
        }

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->path($path);
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->path($path);
        }

        // Legacy copies left under storage/app before ISCVMS_UPLOADS_ROOT was enabled.
        foreach ([
            storage_path('app/private/'.$path),
            storage_path('app/public/'.$path),
        ] as $legacy) {
            if (is_file($legacy)) {
                return $legacy;
            }
        }

        return null;
    }

    /**
     * Class: App\Models\User.
     *
     * hasUploadedProfilePicture — Answers whether this has uploaded profile picture.
     *
     * Used by: avatar.blade.php.
     */
    public function hasUploadedProfilePicture(): bool
    {
        $filename = $this->profile_pic;

        if (! $filename || in_array($filename, ['default_avatar.png', 'N/A', ''], true)) {
            return false;
        }

        if (Storage::disk('public')->exists('uploads/profile/'.$filename)) {
            return true;
        }

        return is_file(storage_path('app/public/uploads/profile/'.$filename));
    }

    /**
     * Class: App\Models\User.
     *
     * profilePictureUrl — Profile picture url.
     *
     * Used by: GateScanPresenter.php, view-user.blade.php, avatar.blade.php.
     */
    public function profilePictureUrl(): string
    {
        if ($this->hasUploadedProfilePicture()) {
            return asset('storage/uploads/profile/'.$this->profile_pic);
        }

        // Offline-safe: empty URL lets UIs fall back to local initials (no CDN).
        return '';
    }

    /**
     * Class: App\Models\User.
     *
     * uploadedDocumentPath — Uploaded document path.
     */
    public function uploadedDocumentPath(string $field, string $directory): ?string
    {
        $filename = basename(str_replace('\\', '/', (string) ($this->{$field} ?? '')));
        if ($filename === '' || in_array($filename, ['N/A', 'default_avatar.png', '.', '..'], true)) {
            return null;
        }
        if (preg_match('/[\/\\\\]/', (string) ($this->{$field} ?? ''))) {
            return null;
        }

        return $directory.'/'.$filename;
    }

    /**
     * Class: App\Models\User.
     *
     * uploadedDocumentUrl — Uploaded document url.
     *
     * Used by: view-user.blade.php.
     */
    public function uploadedDocumentUrl(string $field, string $directory): ?string
    {
        $path = $this->uploadedDocumentPath($field, $directory);
        if (! $path) {
            return null;
        }

        // Prefer private local disk; fall back to legacy public / storage/app copies.
        $onDisk = Storage::disk('local')->exists($path) || Storage::disk('public')->exists($path);
        $legacy = is_file(storage_path('app/private/'.$path)) || is_file(storage_path('app/public/'.$path));
        if ($onDisk || $legacy) {
            $doc = match ($field) {
                'or_cr_photo', 'lto_or_photo' => $field === 'lto_or_photo' ? 'or' : 'orcr',
                'lto_cr_photo' => 'cr',
                'id_document' => 'id',
                default => 'license',
            };

            return route('admin.users.document', ['id' => $this->id, 'doc' => $doc]);
        }

        return null;
    }

    /**
     * Class: App\Models\User.
     *
     * isImageDocument — Answers whether this is a image document.
     *
     * Used by: view-user.blade.php.
     */
    public function isImageDocument(string $field): bool
    {
        $filename = strtolower((string) ($this->{$field} ?? ''));
        if ($filename === '') {
            return false;
        }

        return (bool) preg_match('/\.(jpe?g|png|gif|webp)$/', $filename);
    }
}
