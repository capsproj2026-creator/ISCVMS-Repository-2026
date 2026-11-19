<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Services/WebRtcStream.php
| Class    : App\Services\WebRtcStream
| Other files that mention this class (4 of 4):
|   app/Http/Controllers/LiveCameraController.php
|   scripts/write_mediamtx_config.py
|   tests/Unit/WebRtcStreamTest.php
| Public methods on this class: enabled, pathFor, whepUrl
|
|
| How to follow this file
| Class: App\Services\WebRtcStream.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Services;

/**
 * Class: App\Services\WebRtcStream.
 *
 * Builds the public WebRTC address for a Live Cameras tile.
 * The browser only receives that address. Camera passwords stay in .env.
 * If MEDIAMTX_WHEP_BASE is empty, Live Cameras falls back to MJPEG (/cctv).
 * Path names must match scripts/write_mediamtx_config.py (CAM-1 becomes cam-1).
 */
class WebRtcStream
{
    /**
     * Class: App\Services\WebRtcStream.
     *
     * __construct — Sets up a new WebRtcStream object with the values passed in.
     */
    public function __construct(private readonly string $whepBase = '') {}

    /**
     * Class: App\Services\WebRtcStream.
     *
     * fromConfig — Factory from config('services.
     *
     * Ai_parking.whep_base'). MEDIAMTX_WHEP_BASE.
     *
     * Used by: LiveCameraController.php.
     */
    public static function fromConfig(): self
    {
        return new self(trim((string) config('services.ai_parking.whep_base', '')));
    }

    /**
     * Class: App\Services\WebRtcStream.
     *
     * enabled — True when WebRTC is configured.
     *
     * False → use MJPEG tiles only.
     */
    public function enabled(): bool
    {
        return $this->whepBase !== '';
    }

    /**
     * Class: App\Services\WebRtcStream.
     *
     * pathFor — MediaMTX path slug for a camera id (e.
     *
     * G. CAM-1 → cam-1). Must stay in sync with write_mediamtx_config.py path naming. Do not put
     * credentials or query strings in the path.
     *
     * Used by: WebRtcStreamTest.php.
     */
    public function pathFor(string $cameraId): string
    {
        $slug = strtolower(trim($cameraId));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';

        return trim($slug, '-');
    }

    /**
     * Class: App\Services\WebRtcStream.
     *
     * whepUrl — Full WHEP URL for the browser, or null if WebRTC is disabled bad id.
     * WebRTC is disabled bad id.
     *
     * LiveCameraController discards URLs that point at 127.0.0.1 when the viewer is remote
     * (iscvms.com). Publish MediaMTX on a public HTTPS host or leave MEDIAMTX_WHEP_BASE empty
     * and usecctv MJPEG.
     *
     * Used by: LiveCameraController.php, WebRtcStreamTest.php.
     */
    public function whepUrl(string $cameraId): ?string
    {
        if (! $this->enabled()) {
            return null;
        }

        $path = $this->pathFor($cameraId);
        if ($path === '') {
            return null;
        }

        return rtrim($this->whepBase, '/').'/'.$path.'/whep';
    }
}
