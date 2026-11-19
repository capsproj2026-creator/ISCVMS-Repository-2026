<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Middleware/EnsureRole.php
| Class    : App\Http\Middleware\EnsureRole
| Other project classes used by this file:
|   App\Services\NavigationService  →  app/Services/NavigationService.php
| Other files that mention this class (1 of 1):
|   bootstrap/app.php
| Public methods on this class: handle
|
|
| How to follow this file
| Class: App\Http\Middleware\EnsureRole.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Middleware;

use App\Services\NavigationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Class: App\Http\Middleware\EnsureRole.
     *
     * handle — Laravel runs this before the controller.
     *
     * It either lets the request continue or stops it.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->canAccessPortal()) {
            return redirect()->route('login')->with('error', $user?->loginBlockedReason() ?? 'Please sign in to continue.');
        }

        $allowed = collect($roles)
            ->flatMap(fn (string $role) => array_map('trim', explode(',', $role)))
            ->map(fn (string $role) => strtolower($role))
            ->all();

        $userRole = strtolower($user->roleName());

        if (! in_array($userRole, $allowed, true)) {
            return redirect()
                ->to(NavigationService::dashboardUrlFor($user))
                ->with('error', 'You do not have permission to access that area.');
        }

        return $next($request);
    }
}
