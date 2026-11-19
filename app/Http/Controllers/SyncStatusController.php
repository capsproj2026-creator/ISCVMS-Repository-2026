<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/SyncStatusController.php
| Class    : App\Http\Controllers\SyncStatusController
| URLs that call this class (open the route file and find the path):
|   GET /sync/status → status() | name: sync.status | routes/web.php
| Other project classes used by this file:
|   App\Services\Sync\AtlasSyncService  →  app/Services/Sync/AtlasSyncService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\SyncStatusController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers;

use App\Services\Sync\AtlasSyncService;
use Illuminate\Http\JsonResponse;

/**
 * versa) — status is based on the same short-timeout, cached ping AtlasSyncService uses for
 * the scheduler.
 *
 * Backend-verified online/offline indicator for local-first laptops. Deliberately does NOT
 * rely on navigator.onLine (a laptop can have Wi-Fi but no route to Atlas, or vice versa) —.
 */
class SyncStatusController extends Controller
{
    /**
     * Class: App\Http\Controllers\SyncStatusController.
     *
     * status — Loads the sync status data.
     *
     * Route: GET /sync/status (sync.status).
     */
    public function status(AtlasSyncService $sync): JsonResponse
    {
        if (! $sync->enabled()) {
            // Cloud/Atlas-only deployment or plain local dev: sync feature
            // is off, so there is nothing meaningful to show — the caller
            // should hide the banner entirely in this case.
            return response()->json(['enabled' => false]);
        }

        return response()->json([
            'enabled' => true,
            'device_id' => (string) config('sync.device_id', ''),
            'atlas_configured' => $sync->atlasConfigured(),
            'atlas_reachable' => $sync->isAtlasReachable(),
        ]);
    }
}
