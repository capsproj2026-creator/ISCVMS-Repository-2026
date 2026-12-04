<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Providers/AppServiceProvider.php
| Class    : App\Providers\AppServiceProvider
| Other project classes used by this file:
|   App\Models\GateLog  →  app/Models/GateLog.php
|   App\Models\Notification  →  app/Models/Notification.php
|   App\Models\UserRole  →  app/Models/UserRole.php
|   App\Observers\GateLogObserver  →  app/Observers/GateLogObserver.php
|   App\Services\NavigationService  →  app/Services/NavigationService.php
|   App\Services\SystemSettingService  →  app/Services/SystemSettingService.php
|   App\Support\AppDateTime  →  app/Support/AppDateTime.php
|   App\Support\MongoConnection  →  app/Support/MongoConnection.php
| Public methods on this class: register, boot
|
|
| How to follow this file
| Class: App\Providers\AppServiceProvider.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Providers;

use App\Filesystem\BackingLocalFilesystemAdapter;
use App\Models\GateLog;
use App\Models\Notification;
use App\Models\UserRole;
use App\Observers\GateLogObserver;
use App\Observers\NotificationObserver;
use App\Services\NavigationService;
use App\Services\SystemSettingService;
use App\Support\AppDateTime;
use App\Support\MongoConnection;
use DateTimeZone;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Request;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use League\Flysystem\Filesystem as Flysystem;
use League\Flysystem\Local\LocalFilesystemAdapter as LocalAdapter;
use League\Flysystem\UnixVisibility\PortableVisibilityConverter;
use League\Flysystem\Visibility;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Class: App\Providers\AppServiceProvider.
     *
     * register — Register any application services.
     *
     */
    public function register(): void
    {
        //
    }

    /**
     * Replace Laravel's plain verification email with the campus layout.
     */
    private function configureVerificationMail(): void
    {
        VerifyEmail::toMailUsing(function (object $notifiable, string $url) {
            $name = trim((string) ($notifiable->fullname ?? ''));

            return (new MailMessage)
                ->subject('Verify your email — Smart Campus VMS')
                ->view('mail.verify-email', [
                    'url' => $url,
                    'name' => $name,
                    'logoUrl' => rtrim((string) config('app.url'), '/').'/images/cspc-logo.png',
                ]);
        });
    }

    public function boot(): void
    {
        Storage::extend('backing-local', function ($app, array $config) {
            $visibility = PortableVisibilityConverter::fromArray(
                $config['permissions'] ?? [],
                $config['directory_visibility'] ?? $config['visibility'] ?? Visibility::PRIVATE
            );

            $links = ($config['links'] ?? null) === 'skip'
                ? LocalAdapter::SKIP_LINKS
                : LocalAdapter::DISALLOW_LINKS;

            $adapter = new LocalAdapter(
                $config['root'],
                $visibility,
                $config['lock'] ?? LOCK_EX,
                $links
            );

            return (new BackingLocalFilesystemAdapter(
                new Flysystem($adapter, Arr::only($config, [
                    'directory_visibility',
                    'disable_asserts',
                    'retain_visibility',
                    'temporary_url',
                    'url',
                    'visibility',
                ])),
                $adapter,
                $config
            ))->diskName((string) ($config['name'] ?? 'local'))->shouldServeSignedUrls(
                $config['serve'] ?? false,
                fn () => $app['url'],
            );
        });

        $this->configureVerificationMail();
        $this->configureApplicationTimezone();
        $this->ensureVpafRole();

        Event::listen(DiagnosingHealth::class, function (): void {
            if (config('database.default') !== 'mongodb') {
                return;
            }

            MongoConnection::ping();
        });

        RateLimiter::for('login', function (Request $request) {
            $key = strtolower((string) $request->input('email')).'|'.$request->ip();

            return Limit::perMinute(5)->by($key)->response(function () {
                return back()
                    ->withInput(request()->only('email'))
                    ->with('error', 'Too many login attempts. Please try again in a minute.');
            });
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(3)->by($request->ip())->response(function () {
                return back()
                    ->withInput(request()->except('password', '_token'))
                    ->with('error', 'Too many registration attempts. Please try again later.');
            });
        });

        RateLimiter::for('register-scan-id', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip())->response(function () {
                if (request()->expectsJson()) {
                    return response()->json([
                        'ok' => false,
                        'message' => 'Too many ID scan attempts. Please wait about a minute, then try again.',
                        'id_number' => null,
                        'first_name' => null,
                        'last_name' => null,
                        'middle_name' => null,
                        'warnings' => [],
                    ], 429);
                }

                return response('Too Many Attempts.', 429);
            });
        });

        RateLimiter::for('password-reset', function (Request $request) {
            $key = strtolower((string) $request->input('email')).'|'.$request->ip();

            return Limit::perMinute(5)->by($key)->response(function () {
                return back()
                    ->withInput(request()->only('email'))
                    ->with('error', 'Too many password reset attempts. Please try again in a minute.');
            });
        });

        RateLimiter::for('visitor-pre-register', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip())->response(function () {
                return back()
                    ->withInput(request()->except('_token', 'website'))
                    ->withErrors(['form' => 'Too many pre-registration attempts. Please try again in a minute.']);
            });
        });

        RateLimiter::for('visitor-pre-register-webhook', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });

        GateLog::observe(GateLogObserver::class);
        Notification::observe(NotificationObserver::class);

        View::share('appTimezone', AppDateTime::timezone());

        View::composer(['layouts.app', 'layouts.guard', 'layouts.portal'], function ($view): void {
            $user = Auth::user();

            if (! $user) {
                $view->with([
                    'notificationCount' => 0,
                    'notificationsUrl' => null,
                ]);

                return;
            }

            $roleId = (int) ($user->user_role_id ?? 0);
            $notificationsRoute = NavigationService::notificationsRouteFor($user);

            if ($notificationsRoute === null) {
                $view->with([
                    'notificationCount' => 0,
                    'notificationsUrl' => null,
                ]);

                return;
            }

            // Avoid a Mongo count on every page paint (badge can lag ~30s).
            $cacheKey = 'layout.unread_notifications.'.$user->id.'.'.$roleId;
            $notificationCount = Cache::remember($cacheKey, 30, function () use ($user, $roleId) {
                if ($roleId === NavigationService::ROLE_GUARD) {
                    return Notification::query()
                        ->unread()
                        ->where('user_id', $user->id)
                        ->whereIn('type', ['System', 'General', 'Parking', 'Update'])
                        ->count();
                }

                return Notification::query()
                    ->unread()
                    ->where('user_id', $user->id)
                    ->count();
            });

            $view->with([
                'notificationCount' => $notificationCount,
                'notificationsUrl' => route($notificationsRoute),
            ]);
        });
    }

    /**
     * Class: App\Providers\AppServiceProvider.
     *
     * ensureVpafRole — Makes sure the vpaf role.
     *
     */
    private function ensureVpafRole(): void
    {
        try {
            if (Cache::get('roles.vpaf.ready') === true) {
                return;
            }

            UserRole::query()->updateOrCreate(
                ['id' => NavigationService::ROLE_VPAF],
                ['id' => NavigationService::ROLE_VPAF, 'role_name' => 'VPAF']
            );
            Cache::put('roles.vpaf.ready', true, 86400);
        } catch (Throwable) {
            // Database may be offline during boot.
        }
    }

    /**
     * Class: App\Providers\AppServiceProvider.
     *
     * configureApplicationTimezone — Configure Application Timezone.
     * application timezone.
     */
    private function configureApplicationTimezone(): void
    {
        $timezone = AppDateTime::DEFAULT_TIMEZONE;

        try {
            $configured = app(SystemSettingService::class)->get('timezone', AppDateTime::DEFAULT_TIMEZONE);
            if (is_string($configured) && $configured !== '') {
                // DateTimeZone construct is cheap; timezone_identifiers_list() is not.
                new DateTimeZone($configured);
                $timezone = $configured;
            }
        } catch (Throwable) {
            // Keep Asia/Manila when settings/DB are unavailable during boot.
        }

        config(['app.timezone' => $timezone]);
        date_default_timezone_set($timezone);
    }
}
