<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Admin/RegisteredPlatesController.php
| Class    : App\Http\Controllers\Admin\RegisteredPlatesController
| URLs that call this class (open the route file and find the path):
|   GET /admin/plates → index() | name: admin.plates | role: Admin | routes/web.php
|   POST /admin/plates/rebuild → rebuild() | name: admin.plates.rebuild | role: Admin | routes/web.php
| Views or Blade templates this class opens or includes:
|   admin.registered-plates  →  resources/views/admin/registered-plates.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Services\RegisteredPlateService  →  app/Services/RegisteredPlateService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Admin\RegisteredPlatesController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\RegisteredPlateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class RegisteredPlatesController extends Controller
{
    /**
     * Class: App\Http\Controllers\Admin\RegisteredPlatesController.
     *
     * index — Opens the plates page.
     *
     * Route: GET /admin/plates (admin.plates), Admin only.
     */
    public function index(Request $request, RegisteredPlateService $plates): View
    {
        $search = trim((string) $request->query('q', ''));
        $all = $plates->allForMonitor($search !== '' ? $search : null);
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 10;
        $items = $all->slice(($page - 1) * $perPage, $perPage)->values();
        $paginator = new LengthAwarePaginator(
            $items,
            $all->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('admin.registered-plates', [
            'plates' => $paginator,
            'search' => $search,
        ]);
    }

    /**
     * Class: App\Http\Controllers\Admin\RegisteredPlatesController.
     *
     * rebuild — Saves the plates rebuild form.
     *
     * Route: POST /admin/plates/rebuild (admin.plates.rebuild), Admin only.
     */
    public function rebuild(RegisteredPlateService $plates): RedirectResponse
    {
        $count = $plates->rebuild();

        return back()->with('success', "Rebuilt scan table with {$count} plate(s).");
    }
}
