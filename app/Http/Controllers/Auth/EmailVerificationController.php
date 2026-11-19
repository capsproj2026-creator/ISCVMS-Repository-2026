<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Auth/EmailVerificationController.php
| Class    : App\Http\Controllers\Auth\EmailVerificationController
| URLs that call this class (open the route file and find the path):
|   GET /email/resend → resendForm() | name: verification.resend | routes/web.php
|   POST /email/resend → resend() | name: verification.resend.send | routes/web.php
|   GET /email/verify → notice() | name: verification.notice | routes/web.php
|   GET /email/verify/{id}/{hash} → verify() | name: verification.verify | routes/web.php
|   POST /email/verification-notification → send() | name: verification.send | routes/web.php
| Views or Blade templates this class opens or includes:
|   auth.verify-email  →  resources/views/auth/verify-email.blade.php
|   auth.resend-verification  →  resources/views/auth/resend-verification.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\Notification  →  app/Models/Notification.php
|   App\Models\User  →  app/Models/User.php
|   App\Services\NavigationService  →  app/Services/NavigationService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Auth\EmailVerificationController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\User;
use App\Services\NavigationService;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    /**
     * Class: App\Http\Controllers\Auth\EmailVerificationController.
     *
     * notice — Show the "verify your email" notice after registration or login.
     *
     * Route: GET /email/verify (verification.notice).
     *
     * Used by: web.php.
     */
    public function notice(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user?->hasVerifiedEmail()) {
            if ($user->canAccessPortal()) {
                return redirect()->to(NavigationService::dashboardUrlFor($user));
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerate(true);

            return redirect()->route('login')->with(
                'success',
                'Your email is verified. You can sign in once an administrator approves your account.'
            );
        }

        return view('auth.verify-email', [
            'email' => $user?->email,
        ]);
    }

    /**
     * Class: App\Http\Controllers\Auth\EmailVerificationController.
     *
     * verify — Handle the signed verification link from the email.
     *
     * Route: GET /email/verify/{id}/{hash} (verification.verify).
     *
     * Used by: web.php, routes/web.php.
     */
    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->fulfill();

            Notification::query()->create([
                'user_id' => $request->user()->id,
                'sender_id' => $request->user()->id,
                'title' => 'Email Verified',
                'message' => 'Your email address has been verified successfully. Please wait for admin approval.',
                'type' => 'System',
                'is_read' => false,
                'created_at' => now(),
            ]);
        }

        $user = $request->user()->fresh();

        if ($user->canAccessPortal()) {
            return redirect()
                ->to(NavigationService::dashboardUrlFor($user))
                ->with('success', 'Your email has been verified successfully.');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerate(true);

        return redirect()->route('login')->with(
            'success',
            'Email verified successfully. You can sign in once your account is approved by an administrator.'
        );
    }

    /**
     * Class: App\Http\Controllers\Auth\EmailVerificationController.
     *
     * send — Sends the this.
     *
     * Resend the Laravel verification email (signed link). ForgotPasswordController.php and 5
     * more.
     *
     * Route: POST /email/verification-notification (verification.send).
     *
     * Used by: TestMailCommand.php, RegistrationController.php, routes/web.php,
     * ForgotPasswordController.php, and 5 more.
     */
    public function send(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            if ($request->user()->canAccessPortal()) {
                return redirect()->to(NavigationService::dashboardUrlFor($request->user()));
            }

            return redirect()->route('login')->with(
                'success',
                'Your email is already verified. You can sign in once approved.'
            );
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('success', 'A new verification email has been sent to '.$request->user()->email.'.');
    }

    /**
     * Class: App\Http\Controllers\Auth\EmailVerificationController.
     *
     * resendForm — Signed-out form: request a fresh verification link by email address.
     * form.
     *
     * Route: GET /email/resend (verification.resend).
     *
     * Used by: web.php, routes/web.php.
     */
    public function resendForm(): View
    {
        return view('auth.resend-verification');
    }

    /**
     * Class: App\Http\Controllers\Auth\EmailVerificationController.
     *
     * resend — Send a new verification link without signing in. Always answers the same way so
     *
     * the form cannot be used to probe accounts.
     *
     * Route: POST /email/resend (verification.resend.send).
     *
     * Used by: web.php, routes/web.php.
     */
    public function resend(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        try {
            $user = User::query()->where('email', $validated['email'])->first();
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->with('error', 'Database connection is not available. Please try again.')
                ->onlyInput('email');
        }

        if ($user && ! $user->hasVerifiedEmail() && ! $user->isTemporaryAccount()) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                report($e);

                return back()
                    ->with('error', 'We could not send the verification email. Please try again in a minute.')
                    ->onlyInput('email');
            }
        }

        return back()->with(
            'success',
            'If that email is registered and not yet verified, we sent a new verification link. Check your inbox and spam folder.'
        );
    }
}
