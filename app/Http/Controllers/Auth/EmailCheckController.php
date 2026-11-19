<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Auth/EmailCheckController.php
| Class    : App\Http\Controllers\Auth\EmailCheckController
| URLs that call this class (open the route file and find the path):
|   GET /register/check-email → check() | name: register.check-email | routes/web.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\User  →  app/Models/User.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Auth\EmailCheckController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmailCheckController extends Controller
{
    /**
     * Class: App\Http\Controllers\Auth\EmailCheckController.
     *
     * check — Loads the register check email data.
     *
     * Used by: LoginController.php, RegistrationCooldown.php, app.php, and 1 more.
     *
     * Route: GET /register/check-email (register.check-email).
     */
    public function check(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc,dns', 'max:100'],
        ], [
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address with a working domain (format and DNS check).',
        ]);

        $email = $validated['email'];

        return response()->json([
            'exists' => User::query()->where('email', $email)->exists(),
            'domain_valid' => true,
        ]);
    }
}
