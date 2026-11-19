<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Support/OfflineMode.php
| Class    : App\Support\OfflineMode
| Other files that mention this class (1 of 1):
|   scripts/_check_dual_mode.php
|
|
| How to follow this file
| Class: App\Support\OfflineMode.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Support;

/**
 * auto — force
 * offline (no Google/SMTP; registration auto-verifies) - false — force online features
 * (email verify + Google when configured) Arduino RFID and CCTV always stay on LAN /
 * localhost streams.
 *
 * Dual online/offline behavior for campus LAN demos. APP_OFFLINE:.
 */
class OfflineMode
{
    private static ?bool $enabled = null;

    /**
     * Class: App\Support\OfflineMode.
     *
     * mode — Mode.
     *
     * Used by: _check_dual_mode.php.
     */
    public static function mode(): string
    {
        $raw = strtolower(trim((string) env('APP_OFFLINE', 'auto')));

        return match ($raw) {
            '1', 'true', 'yes', 'on', 'offline' => 'true',
            '0', 'false', 'no', 'off', 'online' => 'false',
            default => 'auto',
        };
    }

    /**
     * Class: App\Support\OfflineMode.
     *
     * enabled — Enabled.
     */
    public static function enabled(): bool
    {
        if (self::$enabled !== null) {
            return self::$enabled;
        }

        self::$enabled = match (self::mode()) {
            'true' => true,
            'false' => false,
            default => MongoDsn::resolvedSource() === 'local',
        };

        return self::$enabled;
    }

    /**
     * Class: App\Support\OfflineMode.
     *
     * autoVerifyEmail — Email verification cannot reach Brevo when WAN is down.
     * when WAN is down.
     *
     */
    public static function autoVerifyEmail(): bool
    {
        if (! filter_var(env('APP_OFFLINE_AUTO_VERIFY_EMAIL', true), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }

        return self::enabled();
    }

    /**
     * Class: App\Support\OfflineMode.
     *
     * disableCloudAuth — Disable Cloud Auth.
     */
    public static function disableCloudAuth(): bool
    {
        return self::enabled();
    }

    /**
     * Class: App\Support\OfflineMode.
     *
     * applyRuntimeConfig — Apply runtime mailer override so SMTP does not hang while offline.
     * does not hang while offline.
     *
     */
    public static function applyRuntimeConfig(): void
    {
        if (! self::enabled()) {
            return;
        }

        $mailer = strtolower(trim((string) config('mail.default', 'smtp')));
        if (in_array($mailer, ['smtp', 'ses', 'mailgun', 'postmark', 'resend', 'sendmail'], true)) {
            config(['mail.default' => 'log']);
        }
    }

    /**
     * Class: App\Support\OfflineMode.
     *
     * label — Label.
     */
    public static function label(): string
    {
        return self::enabled() ? 'offline' : 'online';
    }
}
