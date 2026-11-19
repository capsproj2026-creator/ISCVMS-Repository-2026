<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Auth/OrCrScanController.php
| Class    : App\Http\Controllers\Auth\OrCrScanController
| URLs that call this class (open the route file and find the path):
|   POST /register/scan-orcr → scan() | name: register.scan-orcr | routes/web.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Services\CampusId\OrCrOcrService  →  app/Services/CampusId/OrCrOcrService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Auth\OrCrScanController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\CampusId\OrCrOcrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class OrCrScanController extends Controller
{
    // No direct URL in routes/web.php or routes/api.php. Another method in this class, or another PHP file, calls this.
    /**
     * Class: App\Http\Controllers\Auth\OrCrScanController.
     *
     * __construct — Sets up a new OrCrScanController object with the values passed in.
     */
    public function __construct(
        private readonly OrCrOcrService $ocrService,
    ) {}

    /**
     * Class: App\Http\Controllers\Auth\OrCrScanController.
     *
     * scan — Scans the this.
     *
     * Route: POST /register/scan-orcr (register.scan-orcr).
     */
    public function scan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'kind' => ['required', 'in:or,cr'],
            'plate_number' => ['nullable', 'string', 'max:20'],
        ]);

        try {
            $result = $this->ocrService->scan(
                $validated['document'],
                $validated['kind'],
                $validated['plate_number'] ?? null
            );
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'ok' => true,
                'kind' => $validated['kind'],
                'plate_number' => null,
                'warnings' => ['Could not auto-check this file. Review it manually before submitting.'],
                'message' => 'Could not auto-check this file. Review it manually before submitting.',
            ]);
        }

        return response()->json($result);
    }
}
