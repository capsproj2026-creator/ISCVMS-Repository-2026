<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Vpaf/DashboardController.php
| Class    : App\Http\Controllers\Vpaf\DashboardController
| URLs that call this class (open the route file and find the path):
|   GET /vpaf → index() | name: vpaf.dashboard | role: VPAF | routes/web.php
| Views or Blade templates this class opens or includes:
|   vpaf.dashboard  →  resources/views/vpaf/dashboard.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\SanctionEndorsement  →  app/Models/SanctionEndorsement.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Vpaf\DashboardController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Vpaf;

use App\Http\Controllers\Controller;
use App\Models\SanctionEndorsement;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Class: App\Http\Controllers\Vpaf\DashboardController.
     *
     * index — Opens the vpaf page.
     *
     * Route: GET /vpaf (vpaf.dashboard), VPAF only.
     */
    public function index(): View
    {
        $pending = SanctionEndorsement::query()
            ->with('user')
            ->where('status', SanctionEndorsement::STATUS_PENDING_VPAF)
            ->orderBy('created_at')
            ->get();

        $decided = SanctionEndorsement::query()
            ->where('offense_level', '>=', 3)
            ->whereIn('status', [
                SanctionEndorsement::STATUS_APPROVED,
                SanctionEndorsement::STATUS_REJECTED,
            ])
            ->count();

        return view('vpaf.dashboard', [
            'pending' => $pending,
            'pendingCount' => $pending->count(),
            'decidedCount' => $decided,
        ]);
    }
}
