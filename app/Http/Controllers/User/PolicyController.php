<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/User/PolicyController.php
| Class    : App\Http\Controllers\User\PolicyController
| URLs that call this class (open the route file and find the path):
|   GET /user/policy → index() | name: user.policy | role: Student,Staff | routes/web.php
| Views or Blade templates this class opens or includes:
|   user.policy  →  resources/views/user/policy.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Support\CampusParkingPolicy  →  app/Support/CampusParkingPolicy.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\User\PolicyController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Support\CampusParkingPolicy;
use Illuminate\View\View;

class PolicyController extends Controller
{
    /**
     * Class: App\Http\Controllers\User\PolicyController.
     *
     * index — Opens the policy page.
     *
     * Route: GET /user/policy (user.policy), Student,Staff only.
     */
    public function index(): View
    {
        return view('user.policy', [
            'reference' => CampusParkingPolicy::REFERENCE,
            'policyTitle' => CampusParkingPolicy::TITLE,
            'sections' => CampusParkingPolicy::sections(),
        ]);
    }
}
