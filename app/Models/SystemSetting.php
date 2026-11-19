<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/SystemSetting.php
| Class    : App\Models\SystemSetting
| Other files that mention this class (1 of 1):
|   app/Services/SystemSettingService.php
|
|
| How to follow this file
| Class: App\Models\SystemSetting.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

class SystemSetting extends MongoModel
{
    protected $collection = 'system_settings';

    public $timestamps = false;

    public const SINGLETON_ID = 1;

    protected $fillable = [
        'campus_name',
        'timezone',
        'contact_email',
        'contact_phone',
        'auto_lock_on_3rd_violation',
        'send_violation_notifications',
        'enable_visitor_time_limits',
        'require_photo_evidence',
    ];

    /**
     * Class: App\Models\SystemSetting.
     *
     * casts — Tells Laravel how to read these saved fields.
     */
    protected function casts(): array
    {
        return [
            'auto_lock_on_3rd_violation' => 'boolean',
            'send_violation_notifications' => 'boolean',
            'enable_visitor_time_limits' => 'boolean',
            'require_photo_evidence' => 'boolean',
        ];
    }
}
