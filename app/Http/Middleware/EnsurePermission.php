<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Middleware/EnsurePermission.php
| Class    : App\Http\Middleware\EnsurePermission
| Other project classes used by this file:
|   App\Services\NavigationService  →  app/Services/NavigationService.php
|   App\Services\RolePermissionService  →  app/Services/RolePermissionService.php
| Other files that mention this class (1 of 1):
|   bootstrap/app.php
| Public methods on this class: handle
|
|
| How to follow this file
| Class: App\Http\Middleware\EnsurePermission.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Middleware;

use App\Services\NavigationService;
use App\Services\RolePermissionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * Class: App\Http\Middleware\EnsurePermission.
     *
     * __construct — Sets up a new EnsurePermission object with the values passed in.
     */
    public function __construct(
        private readonly RolePermissionService $permissions,
    ) {}

    /**
     * Class: App\Http\Middleware\EnsurePermission.
     *
     * handle — Laravel runs this before the
     * controller.
     *
     * It either lets the request continue or stops it.
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user || ! $this->permissions->allows($user, $permission)) {
            return redirect()
                ->to(NavigationService::dashboardUrlFor($user))
                ->with('error', 'You do not have permission to perform that action.');
        }

        return $next($request);
    }
}
