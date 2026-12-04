<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/LiveCameraController.php
| Class    : App\Http\Controllers\LiveCameraController
| URLs that call this class (open the route file and find the path):
|   GET /admin/parking/status → status() | name: admin.parking.status | role: Admin | routes/web.php
|   GET /admin/live-cameras → index() | name: admin.live-cameras | role: Admin | routes/web.php
|   GET /admin/ai-parking/stream/{camera?} → stream() | name: admin.ai-parking.stream | role: Admin | routes/web.php
|   GET /guard/parking/status → status() | name: guard.parking.status | role: Guard | routes/web.php
|   GET /guard/live-cameras → index() | name: guard.live-cameras | role: Guard | routes/web.php
|   GET /guard/ai-parking → aiMonitor() | name: guard.ai-parking | role: Guard | routes/web.php
|   POST /guard/ai-parking/correct-plate → correctPlate() | name: guard.ai-parking.correct-plate | role: Guard | routes/web.php
|   POST /guard/ai-parking/test-scan → testScan() | name: guard.ai-parking.test-scan | role: Guard | routes/web.php
|   GET /guard/ai-parking/plate-crop/{camera}/{track} → plateCrop() | name: guard.ai-parking.plate-crop | role: Guard | routes/web.php
|   GET /guard/ai-parking/vehicle-crop/{camera}/{track} → vehicleCrop() | name: guard.ai-parking.vehicle-crop | role: Guard | routes/web.php
|   GET /guard/ai-parking/stream/{camera?} → stream() | name: guard.ai-parking.stream | role: Guard | routes/web.php
| Views or Blade templates this class opens or includes:
|   cameras.live  →  resources/views/cameras/live.blade.php
|   guard.ai-parking-monitor  →  resources/views/guard/ai-parking-monitor.blade.php
| Other project classes used by this file:
|   App\Events\AiParkingRealtime  →  app/Events/AiParkingRealtime.php
|   App\Models\ParkingArea  →  app/Models/ParkingArea.php
|   App\Services\AiCameraRegistry  →  app/Services/AiCameraRegistry.php
|   App\Services\AiParkingHealthService  →  app/Services/AiParkingHealthService.php
|   App\Services\AiParkingOccupancyService  →  app/Services/AiParkingOccupancyService.php
|   App\Services\WebRtcStream  →  app/Services/WebRtcStream.php
|   App\Support\PlateLookup  →  app/Support/PlateLookup.php
| Other files that mention this class (7 of 7):
|   app/Http/Controllers/Api/AiParkingController.php
|   app/Http/Controllers/ParkingController.php
|   app/Services/WebRtcStream.php
|   hardware/ai_parking/monitor_scan.py
|   resources/views/cameras/live.blade.php
|   resources/views/guard/ai-parking-monitor.blade.php
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\LiveCameraController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers;

use App\Events\AiParkingRealtime;
use App\Models\ParkingArea;
use App\Services\AiCameraRegistry;
use App\Services\AiParkingHealthService;
use App\Services\AiParkingOccupancyService;
use App\Services\WebRtcStream;
use App\Support\PlateLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class: App\Http\Controllers\LiveCameraController.
 *
 * Pages for Live Cameras and the AI Parking Monitor.
 * Do not probe the MJPEG stream inside index(). That can block the page for a long time.
 * Prefer the nginx /cctv path. PHP stream() is only a fallback.
 * Video path: camera RTSP, then ai_parking_service.py, then the public /cctv address.
 * See AiParkingHealthService, AiCameraRegistry, and hardware/README.md.
 */
class LiveCameraController extends Controller
{
    /**
     * Class: App\Http\Controllers\LiveCameraController.
     *
     * index — Shows the main page for this
     * section.
     *
     */
    public function index(
        AiParkingOccupancyService $ai,
        AiParkingHealthService $health,
        AiCameraRegistry $registry
    ): View {
        $routeName = request()->route()?->getName() ?? '';
        $isGuard = str_contains($routeName, 'guard.');
        $layout = $isGuard ? 'layouts.guard' : 'layouts.portal';

        $cameras = [];
        // Area names for tile titles — mapped from AI_CAMERA_N_AREA_ID in .env
        $areaIds = collect($registry->cameras())->pluck('area_id')->filter()->unique()->values()->all();
        $areasById = $areaIds === []
            ? collect()
            : ParkingArea::query()->whereIn('id', $areaIds)->get()->keyBy('id');

        $webrtc = WebRtcStream::fromConfig();

        foreach ($registry->cameras() as $cam) {
            // Do not probe MJPEG here — that blocked Live Cameras for 60s+.
            // Prefer WebRTC (MEDIAMTX_WHEP_BASE) when the browser can reach it; else MJPEG.
            $whepUrl = $webrtc->whepUrl($cam['id']);
            // Public iscvms.com cannot open campus-PC MediaMTX at 127.0.0.1 — fall back to /cctv MJPEG.
            if (is_string($whepUrl) && $health->viewerIsRemote()
                && preg_match('#://(127\.0\.0\.1|localhost)(:|/|$)#i', $whepUrl)) {
                $whepUrl = null;
            }
            // withAiOverlay=false → clean live path (.../stream.mjpg), not .../ai/stream.mjpg
            // Keep MJPEG even when WHEP is configured so the browser can fall back if WebRTC fails.
            $streamUrl = $health->streamBrowserUrl($cam['id'], false) ?? ($cam['stream_url'] ?? null);
            $snap = $ai->latestSnapshot($cam['id']);
            $area = $areasById->get($cam['area_id']);
            $parkingUrl = $isGuard
                ? route('guard.parking', ['zone_id' => $cam['area_id']])
                : route('admin.parking', ['zone_id' => $cam['area_id']]);

            $hasStream = filled($whepUrl) || filled($streamUrl);
            // Online = Python /health says RTSP connected. Placeholder "RTSP reconnecting" frames ≠ online.
            $online = $health->isCameraOnline($cam['id']);
            $ingestActive = $health->isIngestActive($cam['id']);

            $cameras[] = [
                'id' => strtolower(str_replace('_', '-', $cam['id'])),
                'camera_id' => $cam['id'],
                'name' => filled($cam['name'] ?? null) ? $cam['name'] : ($area?->area_name ?? 'Camera'),
                'location' => $cam['location'],
                'stream_url' => $streamUrl,
                'whep_url' => $whepUrl,
                'playback' => $whepUrl ? 'webrtc' : 'mjpeg',
                'has_stream' => $hasStream,
                'online' => $online,
                'ai_monitored' => false,
                'parking_url' => $parkingUrl,
                'vehicle_count' => $snap['vehicle_count'] ?? null,
                'occupied' => $snap['occupied'] ?? null,
                'available' => $snap['available'] ?? null,
                'updated_at_label' => $snap['updated_at_label'] ?? null,
                'ingest_active' => $ingestActive,
            ];
        }

        // Only show configured AI CCTV feeds on Live Cameras (no fake offline placeholders).

        $primary = $registry->primaryCameraId();
        $areaId = $registry->resolveAreaId($primary);
        $area = ParkingArea::query()->find($areaId);
        $streamUrl = $health->streamBrowserUrl($primary);
        $aiHealth = $health->statusFast($isGuard, $primary);

        $cameras = $this->swapCameraPositions($cameras, 'CAM-1', 'CAM-3');

        $total = count($cameras);
        $online = collect($cameras)->where('online', true)->count();

        return view('cameras.live', [
            'layout' => $layout,
            'streamUrl' => $streamUrl,
            'ai' => $ai->latestSnapshot($primary),
            'aiCameras' => $ai->allSnapshots(),
            'aiHealth' => $aiHealth,
            'aiCamerasHealth' => $health->statusAll($isGuard, false),
            'aiAreaId' => $areaId,
            'aiAreaName' => $area?->area_name ?? 'Parking area',
            'cameras' => $cameras,
            'cameraStats' => [
                'total' => $total,
                'online' => $online,
                'offline' => $total - $online,
            ],
            'statusUrl' => $isGuard
                ? route('guard.parking.status')
                : route('admin.parking.status'),
            'parkingUrl' => $isGuard
                ? route('guard.parking', ['zone_id' => $areaId])
                : route('admin.parking', ['zone_id' => $areaId]),
        ]);
    }

    /**
     * Class: App\Http\Controllers\LiveCameraController.
     *
     * aiMonitor — Ai Monitor.
     *
     * Used by: web.php.
     */
    public function aiMonitor(
        AiParkingOccupancyService $ai,
        AiParkingHealthService $health,
        AiCameraRegistry $registry
    ): View {
        $primary = $registry->primaryCameraId();
        $areaId = $registry->resolveAreaId($primary);
        $area = ParkingArea::query()->find($areaId);
        $aiHealth = $health->statusFast(true, $primary);

        return view('guard.ai-parking-monitor', [
            'streamUrl' => $health->streamBrowserUrl($primary, true),
            'ai' => $ai->latestSnapshot($primary, false),
            'aiDayEvents' => $ai->dayViolationEvents(),
            'aiHealth' => $aiHealth,
            'aiCameras' => $ai->allSnapshots(),
            'aiCamerasHealth' => $health->statusAll(true, false),
            'registryCameras' => $this->swapCameraPositions($registry->cameras(), 'CAM-1', 'CAM-3'),
            'aiAreaId' => $areaId,
            'aiAreaName' => $area?->area_name ?? 'Parking area',
            'statusUrl' => route('guard.parking.status'),
            'correctPlateUrl' => route('guard.ai-parking.correct-plate'),
            'aiCropOrigin' => $health->viewerIsRemote() ? null : $health->pythonServiceBaseUrl(),
            'plateCropUrlTemplate' => url('/guard/ai-parking/plate-crop/__CAMERA__/__TRACK__'),
            'parkingUrl' => route('guard.parking', ['zone_id' => $areaId]),
        ]);
    }

    /**
     * Class: App\Http\Controllers\LiveCameraController.
     *
     * swapCameraPositions — Swap Camera Positions.
     * positions.
     */
    private function swapCameraPositions(array $cameras, string $leftId, string $rightId): array
    {
        $indexOf = function (string $id) use ($cameras): ?int {
            $needle = strtoupper($id);
            foreach ($cameras as $index => $row) {
                $rowId = strtoupper((string) ($row['camera_id'] ?? $row['id'] ?? ''));
                if ($rowId === $needle) {
                    return $index;
                }
            }

            return null;
        };

        $left = $indexOf($leftId);
        $right = $indexOf($rightId);
        if ($left === null || $right === null) {
            return $cameras;
        }

        [$cameras[$left], $cameras[$right]] = [$cameras[$right], $cameras[$left]];

        return array_values($cameras);
    }

    /**
     * Class: App\Http\Controllers\LiveCameraController.
     *
     * stream — Fallback video proxy when /cctv is not available.
     * On this laptop it sends the browser to the local AI stream port.
     * On the public site it copies the upstream video through PHP.
     * Prefer the nginx /cctv path for normal tiles. ?ai=0 is the clean camera. ?ai=1 is the overlay.
     *
     * Route: GET /admin/ai-parking/stream/{camera} (admin.ai-parking.stream), Admin only.
     *
     * Route: GET /guard/ai-parking/stream/{camera} (guard.ai-parking.stream), Guard only.
     */
    public function stream(AiParkingHealthService $health, ?string $camera = null): RedirectResponse|StreamedResponse|Response
    {
        $withAi = request()->boolean('ai', true);
        $upstream = $this->localAiUrl($health->upstreamStreamUrl($camera, $withAi), 'AI parking stream');

        // Local laptop: redirect to 127.0.0.1:AI_STREAM_PORT so artisan is not stuck on MJPEG.
        // Remote (iscvms.com): relay bytes (or better: browser uses /cctv from streamBrowserUrl).
        if (! $health->viewerIsRemote()) {
            return redirect()->away($upstream);
        }

        return response()->stream(function () use ($upstream) {
            $handle = $this->openUpstream($upstream);
            // If SSH tunnel (18090) is down, try uplink relay port 18091 when configured.
            if ($handle === false) {
                $uplink = preg_replace('#://(127\.0\.0\.1|localhost):18090(?=/|$)#', '://127.0.0.1:18091', $upstream);
                if (is_string($uplink) && $uplink !== $upstream) {
                    $handle = $this->openUpstream($uplink);
                }
            }
            if ($handle === false) {
                return;
            }
            while (! feof($handle) && ! connection_aborted()) {
                $chunk = fread($handle, 65536);
                if ($chunk === false || $chunk === '') {
                    break;
                }
                echo $chunk;
                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
            }
            fclose($handle);
        }, 200, [
            'Content-Type' => 'multipart/x-mixed-replace; boundary=frame',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * Class: App\Http\Controllers\LiveCameraController.
     *
     * openUpstream — Opens the upstream.
     *
     */
    private function openUpstream(string $upstream)
    {
        return @fopen($upstream, 'rb', false, stream_context_create([
            'http' => ['timeout' => 8],
        ]));
    }

    /**
     * Class: App\Http\Controllers\LiveCameraController.
     *
     * status — Status.
     */
    public function status(AiParkingOccupancyService $ai): JsonResponse
    {
        // Release the file session lock before the occupancy read. Otherwise this
        // poll (several times a second) blocks every other page for the same user.
        if (session()->isStarted()) {
            session()->save();
        }

        $zoneFilter = request()->query('zone_id');
        $zoneId = is_numeric($zoneFilter) ? (int) $zoneFilter : null;

        return response()->json($ai->statusPayload($zoneId, request()->boolean('lite')));
    }

    /**
     * Class: App\Http\Controllers\LiveCameraController.
     *
     * correctPlate — Guard manual plate correction on AI
     *
     * Parking Monitor. Validates camera_id against registry; requires track_id or
     * recognition_session_id. Emits AiParkingRealtime EVENT_PLATE_MANUAL_ENTRY. Does not re-open
     * only updates occupancy identity in Laravel/Mongo.
     *
     * Route: POST /guard/ai-parking/correct-plate.
     */
    public function correctPlate(Request $request, AiParkingOccupancyService $ai, AiCameraRegistry $registry): JsonResponse
    {
        $validated = $request->validate([
            'camera_id' => ['required', 'string', 'max:64'],
            'track_id' => ['nullable', 'integer', 'min:0'],
            'recognition_session_id' => ['nullable', 'integer', 'min:1'],
            'plate' => ['required', 'string', 'min:4', 'max:32'],
        ]);

        $cameraId = strtoupper(trim($validated['camera_id']));
        $known = collect($registry->cameras())->pluck('id')->map(fn ($id) => strtoupper((string) $id));
        if ($known->isNotEmpty() && ! $known->contains($cameraId) && $ai->latestSnapshot($cameraId) === null) {
            return response()->json(['ok' => false, 'message' => 'Unknown camera.'], 422);
        }

        $trackId = array_key_exists('track_id', $validated) && $validated['track_id'] !== null
            ? (int) $validated['track_id']
            : null;
        $sessionId = array_key_exists('recognition_session_id', $validated) && $validated['recognition_session_id'] !== null
            ? (int) $validated['recognition_session_id']
            : null;

        if ($trackId === null && $sessionId === null) {
            return response()->json(['ok' => false, 'message' => 'Track id is required.'], 422);
        }

        try {
            $identity = $ai->correctPlate(
                $cameraId,
                $trackId,
                $validated['plate'],
                $request->user()?->id,
                $sessionId
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        AiParkingRealtime::emit(AiParkingRealtime::EVENT_PLATE_MANUAL_ENTRY, [
            'cameraId' => $cameraId,
            'trackingId' => $trackId,
            'recognitionSessionId' => $sessionId,
            'plateNumber' => $identity['plate'] ?? PlateLookup::normalize($validated['plate']),
            'source' => 'MANUAL',
            'ownerName' => $identity['owner_name'] ?? $identity['owner_label'] ?? null,
            'userRole' => $identity['owner_role'] ?? $identity['role'] ?? null,
            'vehicleType' => $identity['vehicle_details'] ?? null,
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Plate updated.',
            'data' => $identity,
        ]);
    }

    /**
     * Class: App\Http\Controllers\LiveCameraController.
     *
     * testScan — Zoom-region plate OCR for monitor testing. Looks
     *
     * up the owner in memory never writes Mongo.
     *
     * Route: POST /guard/ai-parking/test-scan.
     *
     * Used by: web.php, routes/web.php.
     */
    public function testScan(Request $request, AiCameraRegistry $registry, AiParkingHealthService $health): JsonResponse
    {
        $validated = $request->validate([
            'camera_id' => ['required', 'string', 'max:64'],
            'view' => ['nullable', 'array'],
            'view.x' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'view.y' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'view.w' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'view.h' => ['nullable', 'numeric', 'min:0', 'max:1'],
        ]);

        $cameraId = strtoupper(trim($validated['camera_id']));
        $known = collect($registry->cameras())->pluck('id')->map(fn ($id) => strtoupper((string) $id));
        if ($known->isNotEmpty() && ! $known->contains($cameraId)) {
            return response()->json([
                'ok' => false,
                'saved' => false,
                'message' => 'Unknown camera.',
            ], 422);
        }

        $base = $health->pythonServiceBaseUrl();
        if ($base === null) {
            return response()->json([
                'ok' => false,
                'saved' => false,
                'message' => 'AI parking service is not configured.',
            ], 503);
        }

        $token = trim((string) config('services.ai_parking.api_token', ''));

        try {
            $response = Http::connectTimeout(2)
                ->timeout(20)
                ->acceptJson()
                ->withHeaders($token !== '' ? ['X-AI-TOKEN' => $token] : [])
                ->post($base.'/test-scan', [
                    'camera_id' => $cameraId,
                    'view' => $validated['view'] ?? ['x' => 0, 'y' => 0, 'w' => 1, 'h' => 1],
                ]);
        } catch (\Throwable) {
            return response()->json([
                'ok' => false,
                'saved' => false,
                'message' => 'AI parking service is unreachable. Start the YOLO service and try again.',
            ], 503);
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            return response()->json([
                'ok' => false,
                'saved' => false,
                'message' => 'AI parking service returned an invalid response.',
            ], $response->successful() ? 502 : 503);
        }

        $ocrText = trim((string) ($payload['ocr_text'] ?? $payload['plate_text'] ?? $payload['plate'] ?? ''));
        $plateStatus = strtolower(trim((string) ($payload['plate_status'] ?? '')));
        $identity = [
            'registered' => false,
            'owner_name' => null,
            'owner_label' => 'Unknown',
            'registration_status' => 'Plate Not Registered',
            'plate' => $ocrText !== '' ? $ocrText : null,
            'role' => null,
            'vehicle_details' => null,
        ];

        if ($ocrText !== '' && $plateStatus !== 'unreadable') {
            $identity = PlateLookup::identity($ocrText);
        }

        $registered = (bool) ($identity['registered'] ?? false);

        return response()->json([
            'ok' => (bool) ($payload['ok'] ?? $response->successful()),
            'saved' => false,
            'camera_id' => $cameraId,
            'plate' => $registered ? ($identity['plate'] ?: $ocrText) : ($ocrText !== '' ? $ocrText : null),
            'ocr_text' => $ocrText !== '' ? $ocrText : null,
            'plate_status' => $ocrText === '' ? ($plateStatus !== '' ? $plateStatus : 'empty') : 'ok',
            'ocr_confidence' => $payload['ocr_confidence'] ?? null,
            'registered' => $registered,
            'owner_name' => $registered ? ($identity['owner_name'] ?? null) : null,
            'owner_label' => $registered ? ($identity['owner_name'] ?? 'Registered') : 'Unknown',
            'registration_status' => $registered
                ? (string) ($identity['registration_status'] ?? 'Registered')
                : ($ocrText !== '' ? 'Plate Not Registered' : 'Plate Unreadable'),
            'vehicle_details' => $identity['vehicle_details'] ?? null,
            'crop_jpeg_base64' => $payload['crop_jpeg_base64'] ?? null,
            'message' => $payload['message'] ?? ($ocrText === '' ? 'Plate Unreadable' : null),
        ]);
    }

    /**
     * Class: App\Http\Controllers\LiveCameraController.
     *
     * plateCrop — Loads the ai parking plate crop data.
     *
     * Used by: web.php.
     *
     * Route: GET /guard/ai-parking/plate-crop/{camera}/{track} (guard.ai-parking.plate-crop),
     * Guard only.
     */
    public function plateCrop(string $camera, int $track, AiCameraRegistry $registry, AiParkingHealthService $health): RedirectResponse|Response
    {
        return $this->redirectTrackCrop($camera, $track, 'plate-crop', $registry, $health);
    }

    /**
     * Class: App\Http\Controllers\LiveCameraController.
     *
     * vehicleCrop — Loads the ai parking vehicle crop data.
     *
     * Used by: web.php.
     *
     * Route: GET /guard/ai-parking/vehicle-crop/{camera}/{track} (guard.ai-parking.vehicle-crop),
     * Guard only.
     */
    public function vehicleCrop(string $camera, int $track, AiCameraRegistry $registry, AiParkingHealthService $health): RedirectResponse|Response
    {
        return $this->redirectTrackCrop($camera, $track, 'vehicle-crop', $registry, $health);
    }

    /**
     * Class: App\Http\Controllers\LiveCameraController.
     *
     * redirectTrackCrop — Redirect to the local AI JPEG — never proxy through php artisan serve
     * AI JPEG — never proxy through php artisan serve (monitor polls crops every second and that
     * freezes occupancy/status).
     *
     * (monitor polls crops every second and that freezes occupancy/status).
     */
    private function redirectTrackCrop(
        string $camera,
        int $track,
        string $kind,
        AiCameraRegistry $registry,
        AiParkingHealthService $health
    ): RedirectResponse|Response {
        $cameraId = strtoupper(trim($camera));
        $known = collect($registry->cameras())->pluck('id')->map(fn ($id) => strtoupper((string) $id));
        if ($known->isNotEmpty() && ! $known->contains($cameraId)) {
            abort(404);
        }

        $base = $health->pythonServiceBaseUrl();
        if ($base === null) {
            abort(503, 'AI parking service is not configured.');
        }

        $kind = $kind === 'vehicle-crop' ? 'vehicle-crop' : 'plate-crop';
        $upstream = $this->localAiUrl($base.'/'.rawurlencode($cameraId).'/'.$kind.'/'.$track.'.jpg', 'AI parking crop');

        if (! $health->viewerIsRemote()) {
            return redirect()->away($upstream);
        }

        try {
            $response = Http::connectTimeout(2)->timeout(4)->get($upstream);
        } catch (\Throwable) {
            abort(503, 'AI parking service is unreachable.');
        }

        if (! $response->successful()) {
            abort($response->status() === 404 ? 404 : 503);
        }

        return response($response->body(), 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * Class: App\Http\Controllers\LiveCameraController.
     *
     * localAiUrl — Local Ai Url.
     */
    private function localAiUrl(?string $upstream, string $label): string
    {
        if ($upstream === null || trim($upstream) === '') {
            abort(503, $label.' is not configured.');
        }

        $host = strtolower((string) parse_url($upstream, PHP_URL_HOST));
        if (! in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
            abort(503, $label.' host is not allowed.');
        }

        return $upstream;
    }
}
