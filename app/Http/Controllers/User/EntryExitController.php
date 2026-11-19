<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/User/EntryExitController.php
| Class    : App\Http\Controllers\User\EntryExitController
| URLs that call this class (open the route file and find the path):
|   GET /user/entry-exit → index() | name: user.entry-exit | role: Student,Staff | routes/web.php
| Views or Blade templates this class opens or includes:
|   user.entry-exit  →  resources/views/user/entry-exit.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\GateLog  →  app/Models/GateLog.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\User\EntryExitController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\GateLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EntryExitController extends Controller
{
    /**
     * Class: App\Http\Controllers\User\EntryExitController.
     *
     * index — Opens the entry exit page.
     *
     * Route: GET /user/entry-exit (user.entry-exit), Student,Staff only.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $action = trim((string) $request->query('action', 'all'));
        if (! in_array($action, ['all', 'Entry', 'Exit'], true)) {
            $action = 'all';
        }

        $query = GateLog::query()
            ->where('user_id', $user->id)
            ->orderByDesc('timestamp');

        if ($action !== 'all') {
            $query->where('action', $action);
        }

        if ($from = $request->date('date_from')) {
            $query->where('timestamp', '>=', $from->startOfDay());
        }

        if ($to = $request->date('date_to')) {
            $query->where('timestamp', '<=', $to->endOfDay());
        }

        return view('user.entry-exit', [
            'logs' => $query->paginate(20)->withQueryString(),
            'actionFilter' => $action,
            'dateFrom' => $request->query('date_from', ''),
            'dateTo' => $request->query('date_to', ''),
        ]);
    }
}
