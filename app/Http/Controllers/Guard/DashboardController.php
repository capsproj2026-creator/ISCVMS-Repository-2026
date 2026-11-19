<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Guard/DashboardController.php
| Class    : App\Http\Controllers\Guard\DashboardController
| URLs that call this class (open the route file and find the path):
|   GET /guard → index() | name: guard.dashboard | role: Guard | routes/web.php
| Views or Blade templates this class opens or includes:
|   guard.dashboard  →  resources/views/guard/dashboard.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Services\DashboardStatsService  →  app/Services/DashboardStatsService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Guard\DashboardController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Guard;

use App\Http\Controllers\Controller;
use App\Services\DashboardStatsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Class: App\Http\Controllers\Guard\DashboardController.
     *
     * index — Opens the guard page.
     *
     * Route: GET /guard (guard.dashboard), Guard only.
     */
    public function index(DashboardStatsService $stats): View
    {
        return view('guard.dashboard', $stats->guardStats());
    }
}
