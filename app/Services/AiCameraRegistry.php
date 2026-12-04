<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Services/AiCameraRegistry.php
| Class    : App\Services\AiCameraRegistry
| Other files that mention this class (14 of 15):
|   app/Console/Commands/AiParkingCheckCommand.php
|   app/Http/Controllers/Api/AiParkingController.php
|   app/Http/Controllers/CameraClipController.php
|   app/Http/Controllers/LiveCameraController.php
|   app/Http/Controllers/ParkingController.php
|   app/Http/Controllers/User/ParkingController.php
|   app/Services/AiParkingHealthService.php
|   app/Services/AiParkingOccupancyService.php
|   app/Services/AiParkingViolationService.php
|   app/Services/ParkingLayoutService.php
|   app/Services/SystemHealthService.php
|   scripts/check-ai-parking-propagation.php
|   scripts/simulate_plate_scan.php
|   … +1 more files (search the project for this class name)
| Public methods on this class: cameras, find, resolveAreaId, monitoredAreaIds, isMonitoredArea, primaryCameraId
|
|
| How to follow this file
| Class: App\Services\AiCameraRegistry.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Services;

/**
 * Class: App\Services\AiCameraRegistry.
 *
 * The server-side list of CCTV cameras for Live Cameras and AI Parking.
 * Values come from .env through config/services.php. Laravel never opens RTSP.
 * Camera passwords are for the Python service only.
 * After a .env change, run: php artisan config:clear
 */
class AiCameraRegistry
{
    /** Fallback ParkingArea id when camera area_id is missing (CapstoneSeeder). */
    public const DEFAULT_AREA_ID = 4;

    /**
     * Class: App\Services\AiCameraRegistry.
     *
     * cameras — Enabled cameras as normalized arrays for controllers/views.
     * controllers/views.
     *
     * Reads config cameras[], drops disabled/empty ids, fills stream_url ai_stream_url from
     * stream_base + paths when URLs are blank. CRITICAL RULES: - CAM-2+ need ENABLED=true AND
     * (IP or STREAM_URL or AI_STREAM_URL). - stream_base must match campus AI_STREAM_PORT (often
     * http://127.0.0.1:8091). - area_id must match a real ParkingArea for occupancy mapping. 3.
     * - Cached config: forgotten config:clear → site shows old IPs/names. - Changing only
     * AI_CAMERA_N_IP helps Python; Laravel tiles use STREAM_URL. @return list<array{ id: string,
     * name: string, location: string, area_id: int, stream_path: string, stream_url: string,
     * enabled: bool }> LiveCameraController.php and 4 more.
     *
     * Used by: AiParkingCheckCommand.php, CameraClipController.php, LiveCameraController.php,
     * and 4 more.
     */
    public function cameras(): array
    {
        $configured = config('services.ai_parking.cameras');
        if (is_array($configured) && $configured !== []) {
            return array_values(array_filter(
                array_map(fn ($row) => $this->normalizeCamera(is_array($row) ? $row : []), $configured),
                fn ($row) => $row !== null
            ));
        }

        // Backward-compatible single camera from legacy config keys.
        $legacy = $this->normalizeCamera([
            'id' => (string) config('services.ai_parking.cameras.0.id', 'CAM-AI-1'),
            'name' => (string) config('services.ai_parking.cameras.0.name', 'Duran Hall Front'),
            'location' => (string) config('services.ai_parking.cameras.0.location', 'Duran Hall Front'),
            'area_id' => (int) config('services.ai_parking.area_id', self::DEFAULT_AREA_ID),
            'stream_path' => '/stream.mjpg',
            'stream_url' => config('services.ai_parking.stream_browser_url')
                ?: config('services.ai_parking.stream_url'),
            'enabled' => true,
        ]);

        return $legacy ? [$legacy] : [];
    }

    /**
     * Class: App\Services\AiCameraRegistry.
     *
     * find — Find one camera by id (case-insensitive).
     *
     * Null if missing/disabled more.
     *
     * Used by: AiParkingCheckCommand.php, GateScanProcessed.php, RfidController.php.
     */
    public function find(string $cameraId): ?array
    {
        $needle = strtoupper(trim($cameraId));
        foreach ($this->cameras() as $camera) {
            if (strtoupper($camera['id']) === $needle) {
                return $camera;
            }
        }

        return null;
    }

    /**
     * Class: App\Services\AiCameraRegistry.
     *
     * resolveAreaId — Resolve parking area_id for occupancy posts (never trust client area_id
     * posts (never trust client area_id alone).
     *
     * alone).
     *
     * Prefer registered camera's area_id postedAreaId is ignored for security when camera_id is
     * keeps AI from writing into the wrong lot. AiParkingViolationService.php.
     *
     * Used by: AiParkingController.php, LiveCameraController.php, AiParkingViolationService.php.
     */
    public function resolveAreaId(?string $cameraId, ?int $postedAreaId = null): int
    {
        if ($cameraId) {
            $camera = $this->find($cameraId);
            if ($camera) {
                return (int) $camera['area_id'];
            }
        }

        // Unknown/missing camera_id: accept a posted area only when it is a monitored lot.
        if ($postedAreaId && $postedAreaId > 0 && in_array($postedAreaId, $this->monitoredAreaIds(), true)) {
            return $postedAreaId;
        }

        // Legacy posts without a registered camera_id: pin to primary lot.
        return (int) config('services.ai_parking.area_id', self::DEFAULT_AREA_ID);
    }

    /**
     * Class: App\Services\AiCameraRegistry.
     *
     * monitoredAreaIds — ParkingLayoutService.php and 3 more.
     *
     * Used by: ParkingController.php, AiParkingOccupancyService.php, ParkingLayoutService.php,
     * and 3 more.
     */
    public function monitoredAreaIds(): array
    {
        return array_values(array_unique(array_map(
            fn (array $c) => (int) $c['area_id'],
            $this->cameras()
        )));
    }

    /**
     * Class: App\Services\AiCameraRegistry.
     *
     * isMonitoredArea — Answers whether this is a monitored
     * area.
     *
     */
    public function isMonitoredArea(int $areaId): bool
    {
        return in_array($areaId, $this->monitoredAreaIds(), true);
    }

    /**
     * Class: App\Services\AiCameraRegistry.
     *
     * primaryCameraId — AiParkingHealthService.php and 2 more.
     *
     * Used by: AiParkingController.php, LiveCameraController.php, AiParkingHealthService.php,
     * and 2 more.
     */
    public function primaryCameraId(): string
    {
        $cameras = $this->cameras();

        return $cameras[0]['id'] ?? 'CAM-AI-1';
    }

    /**
     * Class: App\Services\AiCameraRegistry.
     *
     * normalizeCamera — Cleans the camera.
     *
     */
    private function normalizeCamera(array $row): ?array
    {
        $id = trim((string) ($row['id'] ?? ''));
        if ($id === '') {
            return null;
        }

        $enabled = filter_var($row['enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        if (! $enabled) {
            return null;
        }

        // Default campus-PC base; must match AI_STREAM_PORT (often 8091, not 8090).
        $base = rtrim((string) config('services.ai_parking.stream_base', 'http://127.0.0.1:8090'), '/');
        $path = trim((string) ($row['stream_path'] ?? ''));
        if ($path === '') {
            $path = '/'.$id.'/stream.mjpg';
        } elseif ($path[0] !== '/') {
            $path = '/'.$path;
        }

        // Explicit AI_CAMERA_N_STREAM_URL wins; else base + stream_path.
        $streamUrl = trim((string) ($row['stream_url'] ?? ''));
        if ($streamUrl === '') {
            $streamUrl = $base.$path;
        }

        // Overlay path: .../CAM-2/ai/stream.mjpg (AiParkingHealthService may rewrite to /cctv/...)
        $aiPath = trim((string) ($row['ai_stream_path'] ?? ''));
        if ($aiPath === '') {
            if (str_ends_with($path, '/stream.mjpg') && $path !== '/stream.mjpg') {
                $aiPath = substr($path, 0, -strlen('stream.mjpg')).'ai/stream.mjpg';
            } else {
                $aiPath = '/'.$id.'/ai/stream.mjpg';
            }
        } elseif ($aiPath[0] !== '/') {
            $aiPath = '/'.$aiPath;
        }
        $aiStreamUrl = trim((string) ($row['ai_stream_url'] ?? ''));
        if ($aiStreamUrl === '') {
            $aiStreamUrl = $base.$aiPath;
        }

        return [
            'id' => $id,
            'name' => trim((string) ($row['name'] ?? $id)) ?: $id,
            'location' => trim((string) ($row['location'] ?? 'Campus')) ?: 'Campus',
            'area_id' => (int) ($row['area_id'] ?? self::DEFAULT_AREA_ID),
            'stream_path' => $path,
            'stream_url' => $streamUrl,
            'ai_stream_path' => $aiPath,
            'ai_stream_url' => $aiStreamUrl,
            'enabled' => true,
        ];
    }
}
