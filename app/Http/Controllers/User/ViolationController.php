<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/User/ViolationController.php
| Class    : App\Http\Controllers\User\ViolationController
| URLs that call this class (open the route file and find the path):
|   GET /user/violations → index() | name: user.violations | role: Student,Staff | routes/web.php
|   GET /user/violations/{id}/evidence/{index?} → evidence() | name: user.violations.evidence | role: Student,Staff | routes/web.php
| Views or Blade templates this class opens or includes:
|   user.violations  →  resources/views/user/violations.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\ViolationLog  →  app/Models/ViolationLog.php
|   App\Support\PrivateEvidence  →  app/Support/PrivateEvidence.php
|   App\Support\ViolationEvidence  →  app/Support/ViolationEvidence.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\User\ViolationController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ViolationLog;
use App\Support\PrivateEvidence;
use App\Support\ViolationEvidence;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ViolationController extends Controller
{
    /**
     * Class: App\Http\Controllers\User\ViolationController.
     *
     * index — Opens the violations page.
     *
     * Route: GET /user/violations (user.violations), Student,Staff only.
     */
    public function index(): View
    {
        $user = Auth::user();

        $logs = ViolationLog::query()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('user.violations', [
            'user' => $user->load('role'),
            'logs' => $logs,
            'strikeCount' => (int) ($user->strike_count ?? 0),
            'maxStrikes' => \App\Models\User::MAX_STRIKES,
        ]);
    }

    /**
     * Class: App\Http\Controllers\User\ViolationController.
     *
     * evidence — Loads the violations evidence data.
     *
     * Route: GET /user/violations/{id}/evidence/{index?} (user.violations.evidence), Student,Staff
     * only.
     */
    public function evidence(string $id, int $index = 0): \Symfony\Component\HttpFoundation\Response
    {
        $log = ViolationEvidence::findAuthorized($id);
        $user = Auth::user();

        if ((int) $log->user_id !== (int) $user->id) {
            abort(403);
        }

        return PrivateEvidence::response(ViolationEvidence::pathAt($log, $index));
    }
}
