<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Admin/SystemHealthController.php
| Class    : App\Http\Controllers\Admin\SystemHealthController
| URLs that call this class (open the route file and find the path):
|   GET /admin/system-health → index() | name: admin.system-health | role: Admin | routes/web.php
|   GET /admin/system-health/status → status() | name: admin.system-health.status | role: Admin | routes/web.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Services\SystemHealthService  →  app/Services/SystemHealthService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Admin\SystemHealthController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SystemHealthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Admin-only system health page and JSON snapshot for ISCVMS operations.
 */
class SystemHealthController extends Controller
{
    /**
     * Class: App\Http\Controllers\Admin\SystemHealthController.
     *
     * index — Shows the main page for this section.
     *
     * Route: GET /admin/system-health (admin.system-health), Admin only.
     */
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.settings', ['section' => 'health']);
    }

    /**
     * Class: App\Http\Controllers\Admin\SystemHealthController.
     *
     * status — Loads the system health status data.
     *
     * Route: GET /admin/system-health/status (admin.system-health.status), Admin only.
     */
    public function status(SystemHealthService $health): JsonResponse
    {
        return response()->json($health->snapshot());
    }
}
