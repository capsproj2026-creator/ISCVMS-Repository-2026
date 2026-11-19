<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/User/DashboardController.php
| Class    : App\Http\Controllers\User\DashboardController
| URLs that call this class (open the route file and find the path):
|   GET /user → index() | name: user.dashboard | role: Student,Staff | routes/web.php
| Views or Blade templates this class opens or includes:
|   user.dashboard  →  resources/views/user/dashboard.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\GeneralInformation  →  app/Models/GeneralInformation.php
|   App\Models\ParkingRule  →  app/Models/ParkingRule.php
|   App\Models\StalledVehicle  →  app/Models/StalledVehicle.php
|   App\Services\DashboardStatsService  →  app/Services/DashboardStatsService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\User\DashboardController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\GeneralInformation;
use App\Models\ParkingRule;
use App\Models\StalledVehicle;
use App\Services\DashboardStatsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Class: App\Http\Controllers\User\DashboardController.
     *
     * index — Opens the user page.
     *
     * Route: GET /user (user.dashboard), Student,Staff only.
     */
    public function index(DashboardStatsService $stats): View
    {
        $user = Auth::user()->load(['role', 'vehicleType']);

        return view('user.dashboard', array_merge(
            $stats->userStats($user),
            [
                'user' => $user,
                'parkingRules' => ParkingRule::query()
                    ->orderBy('id')
                    ->get()
                    ->filter(fn (ParkingRule $rule) => $rule->isActive())
                    ->values(),
                'generalInfo' => GeneralInformation::query()
                    ->orderBy('id')
                    ->get()
                    ->filter(fn (GeneralInformation $info) => $info->isActive())
                    ->values(),
                'stalledVehicles' => StalledVehicle::query()
                    ->orderBy('id')
                    ->get()
                    ->filter(fn (StalledVehicle $item) => $item->isActive())
                    ->values(),
            ]
        ));
    }
}
