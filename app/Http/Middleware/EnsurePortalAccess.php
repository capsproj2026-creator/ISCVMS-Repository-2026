<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Middleware/EnsurePortalAccess.php
| Class    : App\Http\Middleware\EnsurePortalAccess
| Other files that mention this class (1 of 1):
|   bootstrap/app.php
| Public methods on this class: handle
|
|
| How to follow this file
| Class: App\Http\Middleware\EnsurePortalAccess.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allows fully granted users and declined-remedial users (limited portal).
 */
class EnsurePortalAccess
{
    /**
     * Class: App\Http\Middleware\EnsurePortalAccess.
     *
     * handle — Laravel runs this before the
     * controller.
     *
     * It either lets the request continue or stops it.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        if (! $user->canAccessPortal()) {
            $message = $user->loginBlockedReason() ?? 'You do not have access to this system.';
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerate(true);

            return redirect()->route('login')->with('error', $message);
        }

        return $next($request);
    }
}
