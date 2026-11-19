<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Auth/CampusIdScanController.php
| Class    : App\Http\Controllers\Auth\CampusIdScanController
| URLs that call this class (open the route file and find the path):
|   POST /register/scan-id → scan() | name: register.scan-id | routes/web.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Services\CampusId\CampusIdOcrService  →  app/Services/CampusId/CampusIdOcrService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Auth\CampusIdScanController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\CampusId\CampusIdOcrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class CampusIdScanController extends Controller
{
    // No direct URL in routes/web.php or routes/api.php. Another method in this class, or another PHP file, calls this.
    /**
     * Class: App\Http\Controllers\Auth\CampusIdScanController.
     *
     * __construct — Sets up a new CampusIdScanController object with the values passed in.
     */
    public function __construct(
        private readonly CampusIdOcrService $ocrService,
    ) {}

    /**
     * Class: App\Http\Controllers\Auth\CampusIdScanController.
     *
     * scan — Scans the this.
     *
     * Route: POST /register/scan-id (register.scan-id).
     */
    public function scan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_document' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'id_document.required' => 'Please choose a campus ID photo to scan.',
            'id_document.mimes' => 'Auto-scan supports JPG and PNG photos only.',
        ]);

        try {
            $result = $this->ocrService->scan($validated['id_document']);
        } catch (Throwable $e) {
            report($e);

            $message = 'Unable to scan the ID right now. Enter your details manually.';
            if (config('app.debug')) {
                $detail = trim($e->getMessage());
                if ($detail !== '') {
                    $message = $detail;
                }
            }

            return response()->json([
                'ok' => false,
                'message' => $message,
                'id_number' => null,
                'full_name' => null,
                'name_complete' => false,
                'warnings' => [],
            ], 422);
        }

        $status = ($result['ok'] ?? false) ? 200 : 422;

        return response()->json($result, $status);
    }
}
