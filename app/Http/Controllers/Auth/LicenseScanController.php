<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Auth/LicenseScanController.php
| Class    : App\Http\Controllers\Auth\LicenseScanController
| URLs that call this class (open the route file and find the path):
|   POST /register/scan-license → scan() | name: register.scan-license | routes/web.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Services\CampusId\LicenseOcrService  →  app/Services/CampusId/LicenseOcrService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Auth\LicenseScanController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\CampusId\LicenseOcrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class LicenseScanController extends Controller
{
    // No direct URL in routes/web.php or routes/api.php. Another method in this class, or another PHP file, calls this.
    /**
     * Class: App\Http\Controllers\Auth\LicenseScanController.
     *
     * __construct — Sets up a new LicenseScanController object with the values passed in.
     */
    public function __construct(
        private readonly LicenseOcrService $ocrService,
    ) {}

    /**
     * Class: App\Http\Controllers\Auth\LicenseScanController.
     *
     * scan — Scans the this.
     *
     * Route: POST /register/scan-license (register.scan-license).
     */
    public function scan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'driver_license' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'driver_license.required' => 'Please capture or upload a driver\'s license photo to scan.',
            'driver_license.mimes' => 'Auto-scan supports JPG and PNG photos only.',
        ]);

        try {
            $result = $this->ocrService->scan($validated['driver_license']);
        } catch (Throwable $e) {
            report($e);

            $message = 'Unable to scan the license right now. Enter your details manually.';
            if (config('app.debug')) {
                $detail = trim($e->getMessage());
                if ($detail !== '') {
                    $message = $detail;
                }
            }

            return response()->json([
                'ok' => false,
                'message' => $message,
                'full_name' => null,
                'address' => null,
                'phone_number' => null,
                'driver_license_number' => null,
                'plate_number' => null,
                'warnings' => [],
            ], 422);
        }

        $status = ($result['ok'] ?? false) ? 200 : 422;

        return response()->json($result, $status);
    }
}
