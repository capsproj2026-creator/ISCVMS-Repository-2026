<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/GateLog.php
| Class    : App\Models\GateLog
| Other files that mention this class (14 of 30):
|   app/Console/Commands/ImportMysqlToMongo.php
|   app/Console/Commands/PurgeUserDataCommand.php
|   app/Events/GateScanProcessed.php
|   app/Http/Controllers/AccessLogController.php
|   app/Http/Controllers/Admin/UserManagementController.php
|   app/Http/Controllers/Guard/GateMonitorController.php
|   app/Http/Controllers/User/EntryExitController.php
|   app/Models/User.php
|   app/Observers/GateLogObserver.php
|   app/Providers/AppServiceProvider.php
|   app/Services/DashboardStatsService.php
|   app/Services/GateHardwareService.php
|   app/Services/GateLogService.php
|   app/Services/OvernightParkingService.php
|   … +16 more files (search the project for this class name)
| Public methods on this class: user, visitor, accessGranted, displayResultLabel, displayGate, displayRfid, displayReason
|
|
| How to follow this file
| Class: App\Models\GateLog.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

use App\Models\Concerns\HasSyncMetadata;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GateLog extends MongoModel
{
    use HasSyncMetadata;

    protected $collection = 'gate_logs';

    public $timestamps = false;

    const CREATED_AT = 'timestamp';

    protected $fillable = [
        'daily_log_id',
        'user_id',
        'visitor_id',
        'action',
        'gate_id',
        'rfid_uid',
        'result',
        'reason',
        'log_date',
        'timestamp',
    ];

    /**
     * Class: App\Models\GateLog.
     *
     * casts — Tells Laravel how to read these saved fields.
     */
    protected function casts(): array
    {
        return [
            'daily_log_id' => 'integer',
            'user_id' => 'integer',
            'visitor_id' => 'integer',
            'log_date' => 'date',
            'timestamp' => 'datetime',
        ];
    }

    /**
     * Class: App\Models\GateLog.
     *
     * user — Links this record to its User.
     *
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Class: App\Models\GateLog.
     *
     * visitor — Links this record to its Visitor.
     *
     */
    public function visitor(): BelongsTo
    {
        return $this->belongsTo(Visitor::class, 'visitor_id');
    }

    /**
     * Class: App\Models\GateLog.
     *
     * accessGranted — Access granted.
     *
     * Used by: AccessLogController.php, GateScanPresenter.php, dashboard.blade.php.
     */
    public function accessGranted(): bool
    {
        $result = strtolower(trim((string) ($this->result ?? '')));

        return $result === '' || in_array($result, ['access granted', 'granted'], true);
    }

    /**
     * Class: App\Models\GateLog.
     *
     * displayResultLabel — Shows the result label.
     *
     * Used by: AccessLogController.php, view-user.blade.php.
     */
    public function displayResultLabel(): string
    {
        return $this->accessGranted() ? 'Granted' : 'Denied';
    }

    /**
     * Class: App\Models\GateLog.
     *
     * displayGate — Shows the gate and 4 more.
     *
     * Used by: AccessLogController.php, OvernightParkingService.php, GateScanPresenter.php, and 4
     * more.
     */
    public function displayGate(): string
    {
        $gate = trim((string) ($this->gate_id ?? ''));

        if ($gate === '') {
            return '—';
        }

        return (string) str_replace(['_', '-'], ' ', $gate);
    }

    /**
     * Class: App\Models\GateLog.
     *
     * displayRfid — Shows the rfid.
     *
     * Used by: AccessLogController.php, GateScanPresenter.php, view-user.blade.php.
     */
    public function displayRfid(): string
    {
        $uid = trim((string) ($this->rfid_uid ?? ''));

        if ($uid === '') {
            $uid = trim((string) ($this->user?->rfid_uid ?? $this->visitor?->rfid_uid ?? ''));
        }

        return $uid !== '' ? $uid : '—';
    }

    /**
     * Class: App\Models\GateLog.
     *
     * displayReason — Shows the reason more.
     *
     * Used by: AccessLogController.php, GateScanPresenter.php, view-user.blade.php.
     */
    public function displayReason(): string
    {
        $stored = trim((string) ($this->reason ?? ''));
        if ($stored !== '') {
            return $stored;
        }

        if ($this->accessGranted()) {
            return '';
        }

        return match (strtolower(trim((string) ($this->result ?? '')))) {
            'card not registered' => 'RFID card is not registered in the system.',
            'already inside' => 'Vehicle is already inside campus.',
            'already outside' => 'Vehicle is already outside campus.',
            'access denied', 'denied' => 'Access was denied at the gate.',
            default => trim((string) ($this->result ?? '')) ?: 'Access was denied at the gate.',
        };
    }
}
