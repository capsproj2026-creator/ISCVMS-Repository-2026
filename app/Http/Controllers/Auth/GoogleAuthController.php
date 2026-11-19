<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Auth/GoogleAuthController.php
| Class    : App\Http\Controllers\Auth\GoogleAuthController
| URLs that call this class (open the route file and find the path):
|   GET /auth/google → redirect() | name: auth.google | routes/web.php
|   GET /auth/google/callback → callback() | name: auth.google.callback | routes/web.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\User  →  app/Models/User.php
|   App\Services\NavigationService  →  app/Services/NavigationService.php
|   App\Services\ViolationEnforcementService  →  app/Services/ViolationEnforcementService.php
| Other files that mention this class (3 of 3):
|   app/Http/Controllers/Auth/LoginController.php
|   routes/web.php
|   tests/Feature/GoogleSignInDomainTest.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Auth\GoogleAuthController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NavigationService;
use App\Services\ViolationEnforcementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class GoogleAuthController extends Controller
{
    /**
     * Class: App\Http\Controllers\Auth\GoogleAuthController.
     *
     * isConfigured — Answers whether this is a configured.
     * is a configured.
     *
     * Used by: LoginController.php.
     */
    public static function isConfigured(): bool
    {
        $clientId = trim((string) config('services.google.client_id', ''));
        $clientSecret = trim((string) config('services.google.client_secret', ''));

        return $clientId !== '' && $clientSecret !== '';
    }

    /**
     * Class: App\Http\Controllers\Auth\GoogleAuthController.
     *
     * allowedDomains — Google sign-in domains from GOOGLE_ALLOWED_DOMAIN.
     * domains from GOOGLE_ALLOWED_DOMAIN.
     *
     * (comma-separated). Empty = any domain. @return list<string>.
     */
    public static function allowedDomains(): array
    {
        $raw = (string) config('services.google.allowed_domain', '');

        return array_values(array_unique(array_filter(array_map(
            fn (string $d) => ltrim(strtolower(trim($d)), '@'),
            explode(',', $raw)
        ))));
    }

    /**
     * Class: App\Http\Controllers\Auth\GoogleAuthController.
     *
     * emailDomainAllowed — Email Domain Allowed.
     * domain allowed.
     *
     * Used by: GoogleSignInDomainTest.php.
     */
    public static function emailDomainAllowed(string $email): bool
    {
        $domains = self::allowedDomains();
        if ($domains === []) {
            return true;
        }

        // Exact domain after "@": cspc.edu.ph must not also admit evil-cspc.edu.ph.
        $domain = strtolower((string) substr(strrchr($email, '@') ?: '', 1));

        return in_array($domain, $domains, true);
    }

    /**
     * Class: App\Http\Controllers\Auth\GoogleAuthController.
     *
     * redirect — Loads the auth google data.
     *
     * Used by: web.php.
     *
     * Route: GET /auth/google (auth.google).
     */
    public function redirect(): RedirectResponse|SymfonyRedirectResponse
    {
        if (! self::isConfigured()) {
            return redirect()
                ->route('login')
                ->with('error', 'Google sign-in is not configured yet. Ask an admin to set GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET.');
        }

        // max_age=0 makes Google ask for the account password again instead of reusing the browser's Google session.
        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->with(['prompt' => 'select_account', 'max_age' => '0'])
            ->redirect();
    }

    /**
     * Class: App\Http\Controllers\Auth\GoogleAuthController.
     *
     * callback — Loads the auth google callback data.
     *
     * Used by: web.php.
     *
     * Route: GET /auth/google/callback (auth.google.callback).
     */
    public function callback(): RedirectResponse
    {
        if (! self::isConfigured()) {
            return redirect()
                ->route('login')
                ->with('error', 'Google sign-in is not configured.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            Log::warning('Google OAuth callback failed', ['message' => $e->getMessage()]);

            return redirect()
                ->route('login')
                ->with('error', 'Google sign-in was cancelled or failed. Please try again.');
        }

        $email = strtolower(trim((string) $googleUser->getEmail()));
        if ($email === '') {
            return redirect()
                ->route('login')
                ->with('error', 'Google did not return an email address for that account.');
        }

        $allowedDomains = self::allowedDomains();
        if ($allowedDomains !== [] && ! self::emailDomainAllowed($email)) {
            $list = implode(', ', array_map(fn (string $d) => '@'.$d, $allowedDomains));

            return redirect()
                ->route('login')
                ->with('error', "Only {$list} Google accounts can sign in.");
        }

        try {
            $user = User::query()
                ->with('role')
                ->where('email', $email)
                ->first();

            if (! $user && filled($googleUser->getId())) {
                $user = User::query()
                    ->with('role')
                    ->where('google_id', (string) $googleUser->getId())
                    ->first();
            }
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('login')
                ->with('error', 'Database connection is not available. Please try again once the database is configured.');
        }

        if (! $user) {
            return redirect()
                ->route('register')
                ->with('error', 'No campus account exists for '.$email.'. Register first, then use Continue with Google.')
                ->withInput(['email' => $email]);
        }

        $updates = [];
        if (filled($googleUser->getId()) && (string) ($user->google_id ?? '') !== (string) $googleUser->getId()) {
            $updates['google_id'] = (string) $googleUser->getId();
        }
        if (! $user->hasVerifiedEmail()) {
            $updates['email_verified_at'] = now();
            $updates['email_verification_token'] = null;
            $updates['email_verification_expires_at'] = null;
        }
        if ($updates !== []) {
            $user->fill($updates);
            $user->save();
        }

        try {
            app(ViolationEnforcementService::class)->reconcileFromViolationHistory($user);
            $user->refresh();
        } catch (Throwable $e) {
            report($e);
        }

        if ($blockedReason = $user->loginBlockedReason()) {
            return redirect()->route('login')->with('error', $blockedReason);
        }

        Auth::login($user, true);
        request()->session()->regenerate();

        return redirect()->to(NavigationService::dashboardUrlFor($user));
    }
}
