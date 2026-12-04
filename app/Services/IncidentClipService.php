<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Services/IncidentClipService.php
| Class    : App\Services\IncidentClipService
| Other project classes used by this file:
|   App\Models\CameraClip  →  app/Models/CameraClip.php
| Other files that mention this class (3 of 3):
|   app/Http/Controllers/CameraClipController.php
|   app/Services/AiParkingViolationService.php
|   tests/Unit/IncidentClipServiceTest.php
| Public methods on this class: failureMessage, capture
|
|
| How to follow this file
| Class: App\Services\IncidentClipService.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Services;

use App\Models\CameraClip;
use App\Support\UploadBackup;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class IncidentClipService
{
    private ?string $failureMessage = null;

    /**
     * Class: App\Services\IncidentClipService.
     *
     * failureMessage — Failure Message.
     *
     * Used by: CameraClipController.php, IncidentClipServiceTest.php.
     */
    public function failureMessage(): ?string
    {
        return $this->failureMessage;
    }

    /**
     * Class: App\Services\IncidentClipService.
     *
     * capture — Capture.
     *
     * Used by: CameraClipController.php, AiParkingViolationService.php, index.php.
     */
    public function capture(string $cameraId, ?string $violationLogId = null, string $source = 'manual', ?int $savedBy = null): ?CameraClip
    {
        $this->failureMessage = null;
        $cameraId = trim($cameraId);
        if ($cameraId === '') {
            $this->failureMessage = 'No camera was selected.';

            return null;
        }

        $filename = 'clip-'.now()->format('YmdHis').'-'.Str::lower(Str::random(8)).'.mp4';
        $directory = storage_path('app/private/incident-clips');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $base = app(AiParkingHealthService::class)->pythonServiceBaseUrl();
        if ($base === null) {
            $this->failureMessage = 'AI parking service is not configured on this server.';
            Log::warning('Incident clip skipped: AI parking service is not configured.');

            return null;
        }

        $token = trim((string) config('services.ai_parking.api_token', ''));
        $headers = $token !== '' ? ['X-AI-TOKEN' => $token] : [];

        try {
            $response = Http::connectTimeout(3)
                ->timeout(45)
                ->acceptJson()
                ->withHeaders($headers)
                ->post($base.'/save-clip', [
                    'camera_id' => $cameraId,
                    'filename' => $filename,
                ]);
        } catch (\Throwable $e) {
            $this->failureMessage = 'Could not reach the AI camera service to save a clip.';
            Log::warning('Incident clip request failed: '.$e->getMessage());

            return null;
        }

        if (! $response->ok() || ! $response->json('ok')) {
            $aiMessage = trim((string) ($response->json('message') ?? ''));
            $this->failureMessage = $aiMessage !== ''
                ? $aiMessage
                : 'No clip was saved. The camera needs a live picture from the last minute.';
            Log::warning('Incident clip was not saved.', [
                'camera' => $cameraId,
                'body' => $response->json(),
            ]);

            return null;
        }

        $storedName = basename((string) $response->json('filename', $filename));
        if ($storedName === '' || ! str_ends_with(strtolower($storedName), '.mp4')) {
            $this->failureMessage = 'AI returned an invalid clip filename.';

            return null;
        }

        $relative = 'incident-clips/'.$storedName;
        $localPath = storage_path('app/private/'.$relative);

        // Same machine: AI already wrote into Laravel storage. Split deploy
        // (iscvms.com ↔ campus AI): pull the MP4 over the AI HTTP API.
        if (! is_file($localPath) || filesize($localPath) < 32) {
            if (! $this->pullClipFromAi($base, $storedName, $localPath, $headers)) {
                return null;
            }
        }

        if (! is_file($localPath) || filesize($localPath) < 32) {
            $this->failureMessage = 'Clip was created by the AI service but could not be stored on this server.';

            return null;
        }

        // Play reads the private uploads disk. That disk is a different folder
        // from storage/app whenever ISCVMS_UPLOADS_ROOT is set.
        if (! $this->publishToPrivateDisk($relative, $localPath)) {
            $this->failureMessage = 'Clip was created by the AI service but could not be stored on this server.';

            return null;
        }

        UploadBackup::copyInto('private', $relative, $localPath);

        return CameraClip::query()->create([
            'camera_id' => (string) ($response->json('camera_id') ?: $cameraId),
            'violation_log_id' => $violationLogId,
            'file_path' => $relative,
            'frame_count' => (int) $response->json('frames', 0),
            'source' => $source,
            'saved_by' => $savedBy,
            'created_at' => now(),
        ]);
    }

    /**
     * Class: App\Services\IncidentClipService.
     *
     * pullClipFromAi — Pull Clip From Ai.
     */
    private function pullClipFromAi(string $base, string $storedName, string $localPath, array $headers): bool
    {
        try {
            $file = Http::connectTimeout(3)
                ->timeout(60)
                ->withHeaders($headers)
                ->get($base.'/incident-clip/'.$storedName);
        } catch (\Throwable $e) {
            $this->failureMessage = 'Clip was created on the camera PC but could not be downloaded to this server.';
            Log::warning('Incident clip download failed: '.$e->getMessage());

            return false;
        }

        if (! $file->ok() || strlen($file->body()) < 32) {
            $this->failureMessage = 'Clip was created on the camera PC but could not be downloaded to this server.';
            Log::warning('Incident clip download rejected.', [
                'status' => $file->status(),
                'bytes' => strlen($file->body()),
            ]);

            return false;
        }

        $dir = dirname($localPath);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        if (file_put_contents($localPath, $file->body()) === false) {
            $this->failureMessage = 'Could not write the incident clip on this server.';

            return false;
        }

        return true;
    }

    /**
     * Class: App\Services\IncidentClipService.
     *
     * publishToPrivateDisk — Copy a clip onto the private uploads disk.
     */
    private function publishToPrivateDisk(string $relative, string $localPath): bool
    {
        $diskPath = Storage::disk('private')->path($relative);
        $samePlace = strcasecmp(
            rtrim(str_replace('\\', '/', $diskPath), '/'),
            rtrim(str_replace('\\', '/', $localPath), '/')
        ) === 0;
        if ($samePlace || (is_file($diskPath) && filesize($diskPath) >= 32)) {
            return true;
        }

        $dir = dirname($diskPath);
        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            return false;
        }

        return copy($localPath, $diskPath) && is_file($diskPath) && filesize($diskPath) >= 32;
    }
}
