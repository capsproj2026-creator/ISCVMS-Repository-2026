<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Events/GateScanProcessed.php
| Class    : App\Events\GateScanProcessed
| Other project classes used by this file:
|   App\Models\GateLog  →  app/Models/GateLog.php
|   App\Support\GateScanPresenter  →  app/Support/GateScanPresenter.php
| Other files that mention this class (8 of 8):
|   app/Services/GateHardwareService.php
|   app/Services/GateLogService.php
|   app/Services/RfidAccessService.php
|   resources/views/guard/gate-monitor.blade.php
|   resources/views/partials/access-logs-page.blade.php
|   tests/Feature/AccessLogsUiTest.php
|   tests/Feature/GateMonitorRealtimeTest.php
|   tests/Feature/RfidGateApiTest.php
| Public methods on this class: broadcastOn, broadcastAs, broadcastWith
|
|
| How to follow this file
| Class: App\Events\GateScanProcessed.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Events;

use App\Models\GateLog;
use App\Support\GateScanPresenter;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GateScanProcessed implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * Class: App\Events\GateScanProcessed.
     *
     * __construct — Fills in a new object with the values it needs.
     */
    public function __construct(public array $scan) {}

    /**
     * Class: App\Events\GateScanProcessed.
     *
     * dispatchFromLog — Broadcast after the HTTP response is sent so ESP32 gate clients are not
     * blocked by Reverb presenter work (avoids read timeouts).
     *
     * blocked by Reverb presenter work (avoids read timeouts).
     *
     * Used by: GateHardwareService.php, GateLogService.php, RfidAccessService.php.
     */
    public static function dispatchFromLog(GateLog $log): void
    {
        $logId = $log->getKey();

        dispatch(function () use ($logId) {
            try {
                $log = GateLog::query()->find($logId);
                if (! $log) {
                    return;
                }

                event(new self(GateScanPresenter::fromLog($log, withStats: false)));
            } catch (\Throwable $e) {
                report($e);
            }
        })->afterResponse();
    }

    /**
     * Class: App\Events\GateScanProcessed.
     *
     * broadcastOn — Broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('gate.scans'),
        ];
    }

    /**
     * Class: App\Events\GateScanProcessed.
     *
     * broadcastAs — Broadcast As.
     *
     * Returns 'GateScanProcessed'.
     */
    public function broadcastAs(): string
    {
        return 'GateScanProcessed';
    }

    /**
     * Class: App\Events\GateScanProcessed.
     *
     * broadcastWith — Broadcast with.
     */
    public function broadcastWith(): array
    {
        return $this->scan;
    }
}
