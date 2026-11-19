<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Services/AiParkingHealthService.php
| Class    : App\Services\AiParkingHealthService
| Other files that mention this class (7 of 7):
|   app/Console/Commands/AiParkingCheckCommand.php
|   app/Http/Controllers/LiveCameraController.php
|   app/Services/AiCameraRegistry.php
|   app/Services/AiParkingOccupancyService.php
|   app/Services/IncidentClipService.php
|   app/Services/SystemHealthService.php
|   tests/Unit/IncidentClipServiceTest.php
| Public methods on this class: streamBrowserUrl, viewerIsRemote, sameOriginStreamUrl, publicBrowserUrl, upstreamStreamUrl, upstreamStreamUrlLegacy, streamProxyRouteName, streamProxyUrl, serviceHealthUrl, pythonServiceBaseUrl, isStreamReachable, serviceHealthPayload, …
|
|
| How to follow this file
| Class: App\Services\AiParkingHealthService.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Class: App\Services\AiParkingHealthService.
 *
 * Checks whether a camera stream is online and builds a browser-safe stream address.
 * A local 127.0.0.1 address is rewritten to the public /cctv path.
 * Do not download the endless .mjpg file to test it. Use the /health JSON check.
 */
class AiParkingHealthService
{
    /**
     * Class: App\Services\AiParkingHealthService.
     *
     * streamBrowserUrl — Stream Browser Url.
     *
     * Used by: LiveCameraController.php.
     */
    public function streamBrowserUrl(?string $cameraId = null, bool $withAiOverlay = true): ?string
    {
        $upstream = null;

        if ($cameraId) {
            $camera = app(AiCameraRegistry::class)->find($cameraId);
            if ($camera) {
                if ($withAiOverlay && ! empty($camera['ai_stream_url'])) {
                    $upstream = (string) $camera['ai_stream_url'];
                } elseif (! empty($camera['stream_url'])) {
                    $upstream = (string) $camera['stream_url'];
                }
            }
        }

        if ($upstream === null && $withAiOverlay) {
            $browser = trim((string) config('services.ai_parking.stream_browser_url', ''));
            if ($browser !== '') {
                $upstream = $browser;
            }
        }

        $upstream ??= $this->upstreamStreamUrl($cameraId, $withAiOverlay);
        $public = $this->publicBrowserUrl($upstream);

        // iscvms.com must use /cctv/ so nginx carries the MJPEG.
        // The Laravel stream route leaves the guard tile black.
        if ($this->viewerIsRemote() && is_string($public) && str_starts_with($public, '/')) {
            return $public;
        }

        if ($this->viewerIsRemote()) {
            return $this->sameOriginStreamUrl($cameraId, $withAiOverlay);
        }

        return $public;
    }

    /**
     * Class: App\Services\AiParkingHealthService.
     *
     * viewerIsRemote — True when the person viewing the page is not on this machine.
     * the page is not on this machine.
     *
     * Their browser cannot open 127.0.0.1:8090, so the page must use this site.
     *
     * Used by: LiveCameraController.php.
     */
    public function viewerIsRemote(): bool
    {
        if (app()->runningInConsole() || ! app()->bound('request')) {
            return false;
        }

        $host = strtolower((string) request()->getHost());

        return $host !== '' && ! in_array($host, ['127.0.0.1', 'localhost', '::1'], true);
    }

    /**
     * Class: App\Services\AiParkingHealthService.
     *
     * sameOriginStreamUrl — Same Origin Stream Url.
     * stream url.
     */
    public function sameOriginStreamUrl(?string $cameraId = null, bool $withAiOverlay = true): ?string
    {
        if ($this->upstreamStreamUrl($cameraId, $withAiOverlay) === null) {
            return null;
        }

        $isGuard = request()->is('guard') || request()->is('guard/*');
        $params = ['ai' => $withAiOverlay ? 1 : 0];
        if ($cameraId) {
            $params['camera'] = $cameraId;
        }

        return route($isGuard ? 'guard.ai-parking.stream' : 'admin.ai-parking.stream', $params);
    }

    /**
     * Class: App\Services\AiParkingHealthService.
     *
     * publicBrowserUrl — Rewrite a campus-PC stream address onto the public site path.
     * address onto the public site path.
     *
     * (/cctv/...). Leave local 127.0.0.1 URLs unchanged when no public base is configured.
     */
    public function publicBrowserUrl(?string $upstream): ?string
    {
        if ($upstream === null || trim($upstream) === '') {
            return null;
        }

        $upstream = trim($upstream);
        $publicBase = (string) config('services.ai_parking.public_stream_base', '');
        if ($publicBase === '') {
            return $upstream;
        }

        $path = parse_url($upstream, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            return $upstream;
        }

        $query = parse_url($upstream, PHP_URL_QUERY);
        $suffix = is_string($query) && $query !== '' ? '?'.$query : '';
        if ($path === $publicBase || str_starts_with($path, $publicBase.'/')) {
            return $path.$suffix;
        }

        return $publicBase.$path.$suffix;
    }

    /**
     * Class: App\Services\AiParkingHealthService.
     *
     * upstreamStreamUrl — Upstream Stream Url.
     * url.
     *
     * Used by: LiveCameraController.php, SystemHealthService.php.
     */
    public function upstreamStreamUrl(?string $cameraId = null, bool $withAiOverlay = false): ?string
    {
        if ($cameraId) {
            $camera = app(AiCameraRegistry::class)->find($cameraId);
            if ($camera) {
                if ($withAiOverlay && ! empty($camera['ai_stream_url'])) {
                    return (string) $camera['ai_stream_url'];
                }
                if (! empty($camera['stream_url'])) {
                    return (string) $camera['stream_url'];
                }
            }
        }

        $url = trim((string) config('services.ai_parking.stream_url', ''));

        return $url !== '' ? $url : null;
    }

    /**
     * Class: App\Services\AiParkingHealthService.
     *
     * upstreamStreamUrlLegacy — Upstream Stream Url Legacy.
     * stream url legacy.
     */
    public function upstreamStreamUrlLegacy(?string $cameraId = null): ?string
    {
        return $this->upstreamStreamUrl($cameraId, false);
    }

    /**
     * Class: App\Services\AiParkingHealthService.
     *
     * streamProxyRouteName — Stream Proxy Route Name.
     * route name.
     */
    public function streamProxyRouteName(bool $isGuard): string
    {
        return $isGuard ? 'guard.ai-parking.stream' : 'admin.ai-parking.stream';
    }

    /**
     * Class: App\Services\AiParkingHealthService.
     *
     * streamProxyUrl — Stream Proxy Url.
     */
    public function streamProxyUrl(bool $isGuard = true, ?string $cameraId = null, bool $withAiOverlay = true): ?string
    {
        if ($this->upstreamStreamUrl($cameraId, $withAiOverlay) === null) {
            return null;
        }

        $params = $cameraId ? ['camera' => $cameraId] : [];

        return route($this->streamProxyRouteName($isGuard), $params);
    }

    /**
     * Class: App\Services\AiParkingHealthService.
     *
     * serviceHealthUrl — Fast JSON health URL for the Python MJPEG service (never hit endless.
     * Python MJPEG service (never hit endless .
     *
     * Mjpg).
     *
     * Used by: SystemHealthService.php.
     */
    public function serviceHealthUrl(): ?string
    {
        $base = trim((string) config('services.ai_parking.stream_base', ''));
        if ($base === '') {
            $stream = $this->upstreamStreamUrl();
            if ($stream === null) {
                return null;
            }
            $parts = parse_url($stream);
            if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
                return null;
            }
            $port = isset($parts['port']) ? ':'.$parts['port'] : '';
            $base = $parts['scheme'].'://'.$parts['host'].$port;
        }

        return rtrim($base, '/').'/health';
    }

    /**
     * Class: App\Services\AiParkingHealthService.
     *
     * pythonServiceBaseUrl — Local Python MJPEG/OCR service origin (127.
     * service origin (127.
     *
     * 0.0.1 only). IncidentClipService.php.
     *
     * Used by: LiveCameraController.php, AiParkingOccupancyService.php, IncidentClipService.php.
     */
    public function pythonServiceBaseUrl(): ?string
    {
        $health = $this->serviceHealthUrl();
        if ($health === null) {
            return null;
        }

        $parts = parse_url($health);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (! in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
            return null;
        }

        return rtrim(str_replace('/health', '', $health), '/');
    }

    /**
     * Class: App\Services\AiParkingHealthService.
     *
     * isStreamReachable — Answers whether this is a stream reachable.
     * stream reachable.
     *
     * Used by: AiParkingCheckCommand.php, SystemHealthService.php.
     */
    public function isStreamReachable(?string $url = null): bool
    {
        // Prefer the lightweight /health JSON endpoint. Opening MJPEG with Http::get()
        // can hang until PHP max_execution_time because the multipart stream never ends.
        $healthUrl = $this->serviceHealthUrl();
        $probeUrl = $healthUrl ?? $url ?? $this->upstreamStreamUrl();
        if ($probeUrl === null) {
            return false;
        }

        $cacheKey = 'ai_parking:stream_reachable:'.md5($probeUrl);

        return (bool) Cache::remember($cacheKey, now()->addSeconds(45), function () use ($probeUrl, $healthUrl) {
            try {
                if ($healthUrl !== null && $probeUrl === $healthUrl) {
                    $payload = $this->serviceHealthPayload();

                    return is_array($payload) && (($payload['ok'] ?? false) === true || isset($payload['camera_status']));
                }

                // Fallback: tiny ranged GET — still keep timeouts aggressive.
                $response = Http::connectTimeout(1)
                    ->timeout(1.5)
                    ->withHeaders(['Range' => 'bytes=0-63'])
                    ->get($probeUrl);

                return $response->status() < 500;
            } catch (\Throwable) {
                return false;
            }
        });
    }

    /**
     * Class: App\Services\AiParkingHealthService.
     *
     * serviceHealthPayload — Cached JSON body from the Python MJPEG servicehealth endpoint.
     * the Python MJPEG servicehealth endpoint.
     *
     * @return array<string, mixed>|null.
     *
     * Used by: SystemHealthService.php.
     */
    public function serviceHealthPayload(): ?array
    {
        $healthUrl = $this->serviceHealthUrl();
        if ($healthUrl === null) {
            return null;
        }

        $cacheKey = 'ai_parking:service_health_json:'.md5($healthUrl);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        // A failed probe is remembered only briefly. Caching it as long as a
        // success made the guard page stick on Offline after the live video started.
        $missKey = $cacheKey.':miss';
        if (Cache::get($missKey) === 1) {
            return null;
        }

        foreach ($this->healthProbeUrls($healthUrl) as $probeUrl) {
            try {
                // The first URL is the SSH tunnel. While the picture is playing,
                // that probe often takes about 3 seconds. The second URL is the
                // camera's own uplink and is used only when the tunnel is down.
                $response = Http::connectTimeout(2)
                    ->timeout($probeUrl === $healthUrl ? 8 : 3)
                    ->acceptJson()
                    ->get($probeUrl);

                if ($response->successful()) {
                    $json = $response->json();
                    if (is_array($json)) {
                        Cache::put($cacheKey, $json, now()->addSeconds(8));

                        return $json;
                    }
                }
            } catch (\Throwable) {
                continue;
            }
        }

        Cache::put($missKey, 1, now()->addSeconds(2));

        return null;
    }

    /**
     * Class: App\Services\AiParkingHealthService.
     *
     * healthProbeUrls — Health Probe Urls.
     */
    private function healthProbeUrls(string $healthUrl): array
    {
        $urls = [$healthUrl];
        $uplink = preg_replace('#://(127\.0\.0\.1|localhost):18090(?=/|$)#', '://127.0.0.1:18091', $healthUrl);
        if (is_string($uplink) && $uplink !== $healthUrl) {
            $urls[] = $uplink;
        }

        return $urls;
    }

    /**
     * Class: App\Services\AiParkingHealthService.
     *
     * isCameraOnline — True only when Pythonhealth reports this camera's RTSP feed is live
     * reports this camera's RTSP feed is live has_frame alone is NOT enough (placeholder “RTSP
     * reconnecting” still has frames).
     *
     * has_frame alone is NOT enough (placeholder “RTSP reconnecting” still has frames).
     *
     * LIVE badge on Live Cameras depends on this method. Null payload → false (AI down or cache
     * miss).
     *
     * Used by: LiveCameraController.php, SystemHealthService.php.
     */
    public function isCameraOnline(?string $cameraId = null): bool
    {
        $cameraId = $cameraId ?: app(AiCameraRegistry::class)->primaryCameraId();
        $payload = $this->serviceHealthPayload();
        if ($payload === null) {
            return false;
        }

        $statusMap = $payload['camera_status'] ?? null;
        if (! is_array($statusMap) || $statusMap === []) {
            // Older health payload without per-camera detail.
            return (bool) ($payload['any_online'] ?? $payload['ok'] ?? false);
        }

        $row = $statusMap[$cameraId] ?? null;
        if (! is_array($row)) {
            foreach ($statusMap as $id => $candidate) {
                if (strcasecmp((string) $id, (string) $cameraId) === 0 && is_array($candidate)) {
                    $row = $candidate;
                    break;
                }
            }
        }

        if (! is_array($row)) {
            return false;
        }

        return (bool) ($row['online'] ?? false);
    }

    /**
     * Class: App\Services\AiParkingHealthService.
     *
     * isIngestActive — True if Laravel still has a fresh occupancy snapshot for this camera.
     * fresh occupancy snapshot for this camera.
     *
     * Stale window = AI_PARKING_INGEST_STALE_SECONDS (default 45). Stream can be online while
     * ingest is stale (token/API base wrong).
     *
     * Used by: AiParkingCheckCommand.php, LiveCameraController.php.
     */
    public function isIngestActive(?string $cameraId = null, ?int $maxAgeSeconds = null): bool
    {
        $maxAgeSeconds ??= (int) config('services.ai_parking.ingest_stale_seconds', 45);
        $snapshot = app(AiParkingOccupancyService::class)->latestSnapshot($cameraId);
        if (! is_array($snapshot) || empty($snapshot['updated_at'])) {
            return false;
        }

        try {
            $updatedAt = Carbon::parse((string) $snapshot['updated_at']);
        } catch (\Throwable) {
            return false;
        }

        return $updatedAt->greaterThanOrEqualTo(now()->subSeconds($maxAgeSeconds));
    }

    /**
     * Class: App\Services\AiParkingHealthService.
     *
     * statusFast — Page-load safe health blob for Live Cameras AI monitor (no MJPEG.
     * Live Cameras AI monitor (no MJPEG.
     *
     * Probe). Safe for every request. Keys include live_stream_url (clean) and ai_stream_url
     * (overlay). connected ≡ isCameraOnline(). @return array<string, mixed>.
     *
     * Used by: LiveCameraController.php.
     */
    public function statusFast(bool $isGuard = true, ?string $cameraId = null): array
    {
        $upstream = $this->upstreamStreamUrl($cameraId);
        $snapshot = app(AiParkingOccupancyService::class)->latestSnapshot($cameraId);
        $ingestActive = $this->isIngestActive($cameraId);
        $cameraOnline = $upstream !== null && $this->isCameraOnline($cameraId);

        return [
            'camera_id' => $cameraId ?? app(AiCameraRegistry::class)->primaryCameraId(),
            'configured' => $upstream !== null,
            'stream_reachable' => $cameraOnline,
            'ingest_active' => $ingestActive,
            'connected' => $cameraOnline,
            'upstream_stream_url' => $upstream,
            'stream_proxy_url' => $this->streamProxyUrl($isGuard, $cameraId, true),
            'stream_browser_url' => $this->streamBrowserUrl($cameraId, true),
            'live_stream_url' => $this->streamBrowserUrl($cameraId, false),
            'ai_stream_url' => $this->streamBrowserUrl($cameraId, true),
            'last_update' => is_array($snapshot) ? ($snapshot['updated_at'] ?? null) : null,
            'last_update_label' => is_array($snapshot) ? ($snapshot['updated_at_label'] ?? null) : null,
            'vehicle_count' => is_array($snapshot) ? ($snapshot['vehicle_count'] ?? null) : null,
            'occupied' => is_array($snapshot) ? ($snapshot['occupied'] ?? null) : null,
            'available' => is_array($snapshot) ? ($snapshot['available'] ?? null) : null,
        ];
    }

    /**
     * Class: App\Services\AiParkingHealthService.
     *
     * status — Status.
     */
    public function status(bool $isGuard = true, ?string $cameraId = null, bool $probeStream = true): array
    {
        if (! $probeStream) {
            return $this->statusFast($isGuard, $cameraId);
        }

        $upstream = $this->upstreamStreamUrl($cameraId);
        $snapshot = app(AiParkingOccupancyService::class)->latestSnapshot($cameraId);
        $ingestActive = $this->isIngestActive($cameraId);
        $cameraOnline = $upstream !== null && $this->isCameraOnline($cameraId);

        return [
            'camera_id' => $cameraId ?? app(AiCameraRegistry::class)->primaryCameraId(),
            'configured' => $upstream !== null,
            'stream_reachable' => $cameraOnline,
            'ingest_active' => $ingestActive,
            'connected' => $cameraOnline,
            'upstream_stream_url' => $upstream,
            'stream_proxy_url' => $this->streamProxyUrl($isGuard, $cameraId, true),
            'stream_browser_url' => $this->streamBrowserUrl($cameraId, true),
            'live_stream_url' => $this->streamBrowserUrl($cameraId, false),
            'ai_stream_url' => $this->streamBrowserUrl($cameraId, true),
            'last_update' => is_array($snapshot) ? ($snapshot['updated_at'] ?? null) : null,
            'last_update_label' => is_array($snapshot) ? ($snapshot['updated_at_label'] ?? null) : null,
            'vehicle_count' => is_array($snapshot) ? ($snapshot['vehicle_count'] ?? null) : null,
            'occupied' => is_array($snapshot) ? ($snapshot['occupied'] ?? null) : null,
            'available' => is_array($snapshot) ? ($snapshot['available'] ?? null) : null,
        ];
    }
    /**
     * Class: App\Services\AiParkingHealthService.
     *
     * statusAll — @return array<string, array<string,
     * mixed>>.
     *
     * Used by: LiveCameraController.php, AiParkingOccupancyService.php.
     */
    public function statusAll(bool $isGuard = true, bool $probeStream = true): array
    {
        $out = [];
        foreach (app(AiCameraRegistry::class)->cameras() as $camera) {
            $out[$camera['id']] = $this->status($isGuard, $camera['id'], $probeStream);
        }

        return $out;
    }
}
