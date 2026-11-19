<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Guard/PlateLookupController.php
| Class    : App\Http\Controllers\Guard\PlateLookupController
| URLs that call this class (open the route file and find the path):
|   GET /guard/plate-lookup → index() | name: guard.plate-lookup | role: Guard | routes/web.php
|   POST /guard/plate-lookup → index() | name: guard.plate-lookup.submit | role: Guard | routes/web.php
|   POST /guard/plate-lookup/search → lookup() | name: guard.plate-lookup.lookup | role: Guard | routes/web.php
| Views or Blade templates this class opens or includes:
|   guard.plate-lookup  →  resources/views/guard/plate-lookup.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Support\PlateLookup  →  app/Support/PlateLookup.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Guard\PlateLookupController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Guard;

use App\Http\Controllers\Controller;
use App\Support\PlateLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlateLookupController extends Controller
{
    /**
     * Class: App\Http\Controllers\Guard\PlateLookupController.
     *
     * index — Opens the plate lookup page.
     *
     * Route: GET /guard/plate-lookup (guard.plate-lookup), Guard only.
     *
     * Route: POST /guard/plate-lookup (guard.plate-lookup.submit), Guard only.
     */
    public function index(Request $request): View
    {
        $plate = (string) $request->input('plate', $request->query('plate', ''));
        $result = null;

        if (filled($plate)) {
            PlateLookup::forgetIndex();
            $result = PlateLookup::identity($plate);
        }

        return view('guard.plate-lookup', [
            'plate' => $plate,
            'result' => $result,
        ]);
    }

    /**
     * Class: App\Http\Controllers\Guard\PlateLookupController.
     *
     * lookup — Looks up the this.
     *
     * Route: POST /guard/plate-lookup/search (guard.plate-lookup.lookup), Guard only.
     */
    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plate' => ['required', 'string', 'max:32'],
        ]);

        PlateLookup::forgetIndex();

        return response()->json([
            'status' => 'ok',
            'data' => PlateLookup::identity($validated['plate']),
        ]);
    }
}
