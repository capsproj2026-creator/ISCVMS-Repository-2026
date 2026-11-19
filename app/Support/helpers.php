<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Support/helpers.php
| Other project classes used by this file:
|   App\Support\AppDateTime  →  app/Support/AppDateTime.php
|
|
| How to follow this file
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

use App\Support\AppDateTime;
use Carbon\CarbonInterface;

if (! function_exists('app_timezone')) {
    /**
     * app_timezone — Returns the campus timezone.
     *
     * Plain function in this file.
     */
    function app_timezone(): string
    {
        return AppDateTime::timezone();
    }
}

if (! function_exists('ph_now')) {
    /**
     * ph_now — Returns the current date and time in the campus timezone.
     *
     * Plain function in this file.
     *
     * Used by: OvernightParkingService.php, live.blade.php, ai-parking-monitor.blade.php.
     */
    function ph_now(): CarbonInterface
    {
        return AppDateTime::now();
    }
}

if (! function_exists('ph_datetime')) {
    /**
     * ph_datetime — Formats a date and time in the campus timezone.
     *
     * Plain function in this file . GateScanPresenter.php and 19 more.
     *
     * Used by: AccessLogController.php, StalledVehicleController.php, GateScanPresenter.php, and
     * 19 more.
     */
    function ph_datetime(mixed $value, string $format = 'M d, Y g:i A'): string
    {
        return AppDateTime::format($value, $format);
    }
}

if (! function_exists('ph_date')) {
    /**
     * ph_date — Formats a date in the campus timezone.
     *
     * Plain function in this file . ParkingPermitSuspendedNotification.php and 8 more.
     *
     * Used by: OvernightParkingRequest.php, User.php, ParkingPermitSuspendedNotification.php,
     * and 8 more.
     */
    function ph_date(mixed $value, string $format = 'M d, Y'): string
    {
        return AppDateTime::format($value, $format);
    }
}

if (! function_exists('ph_time')) {
    /**
     * ph_time — Formats a time in the campus timezone.
     *
     * Plain function in this file.
     *
     * Used by: registrations.blade.php, dashboard.blade.php, entry-exit.blade.php.
     */
    function ph_time(mixed $value, string $format = 'g:i A'): string
    {
        return AppDateTime::format($value, $format);
    }
}
