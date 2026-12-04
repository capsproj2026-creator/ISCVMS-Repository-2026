<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/CameraClipController.php
| Class    : App\Http\Controllers\CameraClipController
| URLs that call this class (open the route file and find the path):
|   GET /admin/clips → index() | name: admin.clips | role: Admin | routes/web.php
|   GET /admin/clips/{id}/play → play() | name: admin.clips.play | role: Admin | routes/web.php
|   GET /guard/clips → index() | name: guard.clips | role: Guard | routes/web.php
|   POST /guard/clips → save() | name: guard.clips.save | role: Guard | routes/web.php
|   GET /guard/clips/{id}/play → play() | name: guard.clips.play | role: Guard | routes/web.php
| Views or Blade templates this class opens or includes:
|   cameras.clips  →  resources/views/cameras/clips.blade.php
| Other project classes used by this file:
|   App\Models\CameraClip  →  app/Models/CameraClip.php
|   App\Services\AiCameraRegistry  →  app/Services/AiCameraRegistry.php
|   App\Services\IncidentClipService  →  app/Services/IncidentClipService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\CameraClipController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers;

use App\Models\CameraClip;
use App\Services\AiCameraRegistry;
use App\Services\IncidentClipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CameraClipController extends Controller
{
    /**
     * Class: App\Http\Controllers\CameraClipController.
     *
     * index — Opens the clips page.
     *
     * Route: GET /admin/clips (admin.clips), Admin only.
     *
     * Route: GET /guard/clips (guard.clips), Guard only.
     */
    public function index(Request $request, AiCameraRegistry $registry): View
    {
        $isGuard = str_contains((string) $request->route()?->getName(), 'guard.');
        $locations = [];
        foreach ($registry->cameras() as $camera) {
            $id = strtoupper((string) ($camera['id'] ?? ''));
            if ($id === '') {
                continue;
            }
            $locations[$id] = (string) ($camera['location'] ?? $camera['name'] ?? $id);
        }

        return view('cameras.clips', [
            'layout' => $isGuard ? 'layouts.guard' : 'layouts.portal',
            'clips' => CameraClip::query()->orderByDesc('created_at')->paginate(10),
            'clipStats' => [
                'total' => CameraClip::query()->count(),
                'ai' => CameraClip::query()->where('source', 'ai')->count(),
                'manual' => CameraClip::query()->where('source', 'manual')->count(),
            ],
            'playRoute' => $isGuard ? 'guard.clips.play' : 'admin.clips.play',
            'saveRoute' => 'guard.clips.save',
            'canSave' => $isGuard,
            'cameras' => $isGuard ? $registry->cameras() : [],
            'cameraLocations' => $locations,
        ]);
    }

    /**
     * Class: App\Http\Controllers\CameraClipController.
     *
     * save — Saves the this.
     *
     * GoogleAuthController.php and 4 more.
     *
     * Used by: RetryPendingVerificationEmailsCommand.php, ForgotPasswordController.php,
     * GoogleAuthController.php, and 4 more.
     *
     * Route: POST /guard/clips (guard.clips.save), Guard only.
     */
    public function save(Request $request, IncidentClipService $clips): RedirectResponse
    {
        abort_unless(
            str_contains((string) $request->route()?->getName(), 'guard.'),
            403,
            'Only guards can save incident clips.'
        );

        $validated = $request->validate([
            'camera_id' => ['required', 'string', 'max:64'],
        ]);

        $clip = $clips->capture(
            $validated['camera_id'],
            null,
            'manual',
            (int) $request->user()->id,
        );

        if (! $clip) {
            return redirect()
                ->route('guard.clips')
                ->with('error', $clips->failureMessage() ?? 'No clip was saved. The camera needs a live picture from the last minute.');
        }

        return redirect()
            ->route('guard.clips')
            ->with('success', 'Incident clip saved.');
    }

    /**
     * Class: App\Http\Controllers\CameraClipController.
     *
     * play — Loads the clips play data.
     *
     * Used by: web.php.
     *
     * Route: GET /admin/clips/{id}/play (admin.clips.play), Admin only.
     *
     * Route: GET /guard/clips/{id}/play (guard.clips.play), Guard only.
     */
    public function play(int $id): BinaryFileResponse
    {
        $clip = CameraClip::query()->findOrFail($id);
        $absolute = $this->clipFile($clip->file_path);
        if ($absolute === null) {
            abort(404);
        }

        // BinaryFileResponse honors Range so the scrubber can jump without re-downloading.
        return response()->file($absolute, [
            'Content-Type' => 'video/mp4',
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    /**
     * Class: App\Http\Controllers\CameraClipController.
     *
     * clipFile — Absolute path of a saved clip, or null when it is missing.
     *
     * Used by: play().
     */
    private function clipFile(mixed $filePath): ?string
    {
        $relative = str_replace('\\', '/', (string) $filePath);
        if ($relative === '' || str_contains($relative, '..') || ! str_starts_with($relative, 'incident-clips/')) {
            return null;
        }

        $candidates = [
            Storage::disk('private')->path($relative),
            storage_path('app/private/'.$relative),
        ];

        foreach ($candidates as $absolute) {
            if (is_file($absolute) && filesize($absolute) >= 32) {
                return $absolute;
            }
        }

        return null;
    }
}
