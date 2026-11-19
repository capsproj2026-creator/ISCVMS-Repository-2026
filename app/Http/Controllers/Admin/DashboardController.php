<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Admin/DashboardController.php
| Class    : App\Http\Controllers\Admin\DashboardController
| URLs that call this class (open the route file and find the path):
|   GET /admin → index() | name: admin.dashboard | role: Admin | routes/web.php
| Views or Blade templates this class opens or includes:
|   admin.dashboard  →  resources/views/admin/dashboard.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Services\DashboardStatsService  →  app/Services/DashboardStatsService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Admin\DashboardController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardStatsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Class: App\Http\Controllers\Admin\DashboardController.
     *
     * index — Opens the admin page.
     *
     * Route: GET /admin (admin.dashboard), Admin only.
     */
    public function index(DashboardStatsService $stats): View
    {
        return view('admin.dashboard', $stats->adminStats());
    }
}
