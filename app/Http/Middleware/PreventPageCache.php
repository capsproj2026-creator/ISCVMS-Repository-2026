<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Middleware/PreventPageCache.php
| Class    : App\Http\Middleware\PreventPageCache
| Other project classes used by this file:
|   App\Http\Controllers\Auth\LoginController  →  app/Http/Controllers/Auth/LoginController.php
| Other files that mention this class (1 of 1):
|   bootstrap/app.php
| Public methods on this class: handle
|
|
| How to follow this file
| Class: App\Http\Middleware\PreventPageCache.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Middleware;

use App\Http\Controllers\Auth\LoginController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventPageCache
{
    /**
     * Class: App\Http\Middleware\PreventPageCache.
     *
     * handle — Laravel runs this before the
     * controller.
     *
     * It either lets the request continue or stops it.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (LoginController::noCacheHeaders() as $name => $value) {
            $response->headers->set($name, $value);
        }

        return $response;
    }
}
