<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Auth/LoginController.php
| Class    : App\Http\Controllers\Auth\LoginController
| URLs that call this class (open the route file and find the path):
|   GET /login → show() | name: login | routes/web.php
|   POST /login → login() | routes/web.php
|   MATCH /logout → logout() | name: logout | routes/web.php
| Views or Blade templates this class opens or includes:
|   auth.login  →  resources/views/auth/login.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\User  →  app/Models/User.php
|   App\Services\NavigationService  →  app/Services/NavigationService.php
|   App\Services\ViolationEnforcementService  →  app/Services/ViolationEnforcementService.php
| Other files that mention this class (2 of 2):
|   app/Http/Middleware/PreventPageCache.php
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Auth\LoginController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NavigationService;
use App\Services\ViolationEnforcementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Class: App\Http\Controllers\Auth\LoginController.
     *
     * show — Opens the login page.
     *
     * Route: GET /login (login).
     */
    public function show(): View|RedirectResponse
    {
        $user = Auth::user();

        if ($user) {
            if (! $user->hasVerifiedEmail()) {
                return redirect()->route('verification.notice');
            }

            if ($user->canAccessPortal()) {
                return redirect()->to(NavigationService::dashboardUrlFor($user));
            }

            Auth::logout();
            request()->session()->invalidate();
            request()->session()->regenerate(true);
        }

        return view('auth.login', [
            'googleSignInEnabled' => \App\Http\Controllers\Auth\GoogleAuthController::isConfigured(),
        ]);
    }

    /**
     * Class: App\Http\Controllers\Auth\LoginController.
     *
     * login — Saves the login form.
     *
     * Used by: GoogleAuthController.php, RegisterController.php, web.php, and 1 more.
     *
     * Route: POST /login.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        try {
            $user = User::query()
                ->with('role')
                ->where('email', $credentials['email'])
                ->first();
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->with('error', 'Database connection is not available. Please try again once the database is configured.')
                ->onlyInput('email');
        }

        if (! $user || ! password_verify($credentials['password'], $user->password)) {
            return back()->with('error', 'Invalid email or password.')->onlyInput('email');
        }

        if ($user->isTemporaryAccount()) {
            $token = trim((string) ($user->temp_conversion_token ?? ''));
            if ($token !== '') {
                return redirect()
                    ->route('register', ['temp' => $token])
                    ->with('success', 'Complete your student/faculty vehicle registration to keep campus access.');
            }

            return back()->with('error', $user->loginBlockedReason() ?? 'Complete full registration to continue.')->onlyInput('email');
        }

        try {
            app(ViolationEnforcementService::class)->reconcileFromViolationHistory($user);
            $user->refresh();
        } catch (\Throwable $e) {
            report($e);
        }

        // Allow unverified users to authenticate so they can reach the verification page.
        if (! $user->hasVerifiedEmail()) {
            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            // intended(): finish an emailed verification link that sent them here to sign in.
            return redirect()
                ->intended(route('verification.notice'))
                ->with('error', 'You must verify your email address before accessing the portal. Please check your inbox for the verification link.');
        }

        if ($blockedReason = $user->loginBlockedReason()) {
            return redirect()->route('login')->with('error', $blockedReason)->onlyInput('email');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->to(NavigationService::dashboardUrlFor($user));
    }

    /**
     * Class: App\Http\Controllers\Auth\LoginController.
     *
     * logout — Logout.
     *
     * Used by: EmailVerificationController.php, RegisterController.php, EnsureGranted.php, and 5
     * more.
     */
    public function logout(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            Auth::guard('web')->logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'You have been signed out. You can sign in again below.')
            ->withHeaders(self::noCacheHeaders());
    }

    /**
     * Class: App\Http\Controllers\Auth\LoginController.
     *
     * noCacheHeaders — No Cache Headers.
     * headers.
     *
     * Used by: PreventPageCache.php.
     */
    public static function noCacheHeaders(): array
    {
        return [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0, private',
            'Pragma' => 'no-cache',
            'Expires' => 'Sat, 01 Jan 2000 00:00:00 GMT',
        ];
    }
}
