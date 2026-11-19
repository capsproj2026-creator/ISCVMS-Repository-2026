<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/Notification.php
| Class    : App\Models\Notification
| Other files that mention this class (14 of 36):
|   app/Console/Commands/ImportMysqlToMongo.php
|   app/Console/Commands/PurgeUserDataCommand.php
|   app/Http/Controllers/Admin/NotificationController.php
|   app/Http/Controllers/Admin/OvernightPermitController.php
|   app/Http/Controllers/Admin/RegistrationController.php
|   app/Http/Controllers/Admin/SettingsController.php
|   app/Http/Controllers/Auth/EmailVerificationController.php
|   app/Http/Controllers/Auth/RegisterController.php
|   app/Http/Controllers/Guard/NotificationController.php
|   app/Http/Controllers/Guard/ViolationController.php
|   app/Http/Controllers/OvernightParkingController.php
|   app/Http/Controllers/StalledVehicleController.php
|   app/Http/Controllers/User/NotificationController.php
|   app/Http/Controllers/User/RegistrationResubmitController.php
|   … +22 more files (search the project for this class name)
| Public methods on this class: scopeUnread, user, sender
|
|
| How to follow this file
| Class: App\Models\Notification.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends MongoModel
{
    protected $collection = 'notifications';

    public $timestamps = false;

    const CREATED_AT = 'created_at';

    protected $fillable = [
        'user_id',
        'sender_id',
        'title',
        'message',
        'type',
        'violation_log_id',
        'is_read',
        'created_at',
    ];

    /**
     * Class: App\Models\Notification.
     *
     * casts — Tells Laravel how to read these saved fields.
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'sender_id' => 'integer',
            'is_read' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Class: App\Models\Notification.
     *
     * scopeUnread — Scope unread.
     */
    public function scopeUnread(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('is_read', false)
                ->orWhere('is_read', 0)
                ->orWhereNull('is_read');
        });
    }

    /**
     * Class: App\Models\Notification.
     *
     * user — Links this record to its User.
     *
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Class: App\Models\Notification.
     *
     * sender — Links this record to its User.
     *
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
