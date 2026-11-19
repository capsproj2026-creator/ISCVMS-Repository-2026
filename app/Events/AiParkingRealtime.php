<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Events/AiParkingRealtime.php
| Class    : App\Events\AiParkingRealtime
| Other files that mention this class (4 of 4):
|   app/Http/Controllers/LiveCameraController.php
|   app/Services/AiParkingViolationService.php
|   resources/views/guard/ai-parking-monitor.blade.php
|   tests/Feature/AiParkingRealtimeTest.php
| Public methods on this class: broadcastOn, broadcastAs, broadcastWith
|
|
| How to follow this file
| Class: App\Events\AiParkingRealtime.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

/**
 * Real-time AI parking pipeline events for the guard monitor (Reverb / Echo).
 *
 * Payload shape:
 * {
 *   "event": "violation_created",
 *   "timestamp": "2026-09-18T04:10:39Z",
 *   "data": { ... }
 * }
 */
class AiParkingRealtime implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public const EVENT_VEHICLE_DETECTED = 'vehicle_detected';

    public const EVENT_VEHICLE_MOVING = 'vehicle_moving';

    public const EVENT_VEHICLE_STATIONARY = 'vehicle_stationary';

    public const EVENT_PLATE_SCAN_STARTED = 'plate_scan_started';

    public const EVENT_PLATE_SCAN_RESULT = 'plate_scan_result';

    public const EVENT_PLATE_SCAN_FAILED = 'plate_scan_failed';

    public const EVENT_PLATE_NOT_READ = 'plate_not_read';

    public const EVENT_PLATE_MANUAL_ENTRY = 'plate_manual_entry';

    public const EVENT_VEHICLE_IDENTIFIED = 'vehicle_identified';

    public const EVENT_VIOLATION_DETECTED = 'violation_detected';

    public const EVENT_VIOLATION_CREATED = 'violation_created';

    public const EVENT_VIOLATION_NOTIFICATION_SENT = 'violation_notification_sent';

    /**
     * Class: App\Events\AiParkingRealtime.
     *
     * __construct — Fills in a new object with the values it needs.
     */
    public function __construct(
        public string $eventName,
        public array $data = [],
        public ?string $timestamp = null,
    ) {
        $this->timestamp = $timestamp ?? Carbon::now('UTC')->toIso8601String();
    }

    /**
     * Class: App\Events\AiParkingRealtime.
     *
     * Emit — AiParkingRealtimeTest.php.
     *
     * Used by: LiveCameraController.php, AiParkingViolationService.php, AiParkingRealtimeTest.php.
     */
    public static function emit(string $eventName, array $data = []): void
    {
        try {
            event(new self($eventName, $data));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Class: App\Events\AiParkingRealtime.
     *
     * broadcastOn — Broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('ai.parking'),
        ];
    }

    /**
     * Class: App\Events\AiParkingRealtime.
     *
     * broadcastAs — Broadcast As.
     *
     * Returns 'AiParkingRealtime'.
     */
    public function broadcastAs(): string
    {
        return 'AiParkingRealtime';
    }

    /**
     * Class: App\Events\AiParkingRealtime.
     *
     * broadcastWith — @return array{event: string, timestamp: string, data: array<string,.
     *
     * Mixed>}.
     */
    public function broadcastWith(): array
    {
        return [
            'event' => $this->eventName,
            'timestamp' => (string) $this->timestamp,
            'data' => $this->data,
        ];
    }
}
