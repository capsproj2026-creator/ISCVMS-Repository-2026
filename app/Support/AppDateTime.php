<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Support/AppDateTime.php
| Class    : App\Support\AppDateTime
| Other files that mention this class (2 of 2):
|   app/Providers/AppServiceProvider.php
|   app/Support/helpers.php
|
|
| How to follow this file
| Class: App\Support\AppDateTime.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Throwable;

class AppDateTime
{
    public const DEFAULT_TIMEZONE = 'Asia/Manila';

    /**
     * Class: App\Support\AppDateTime.
     *
     * timezone — Timezone.
     *
     * Used by: VehicleViolationMail.php, AppServiceProvider.php, GateScanPresenter.php.
     */
    public static function timezone(): string
    {
        $tz = (string) config('app.timezone', self::DEFAULT_TIMEZONE);

        if ($tz === '') {
            return self::DEFAULT_TIMEZONE;
        }

        try {
            new \DateTimeZone($tz);

            return $tz;
        } catch (Throwable) {
            return self::DEFAULT_TIMEZONE;
        }
    }

    /**
     * Class: App\Support\AppDateTime.
     *
     * now — Now.
     *
     * Used by: AiParkingRealtime.php, helpers.php.
     */
    public static function now(): CarbonInterface
    {
        return Carbon::now(self::timezone());
    }

    /**
     * Class: App\Support\AppDateTime.
     *
     * parse — Reads the this.
     *
     */
    public static function parse(mixed $value): ?CarbonInterface
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return $value->copy()->timezone(self::timezone());
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->timezone(self::timezone());
        }

        try {
            return Carbon::parse($value)->timezone(self::timezone());
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Class: App\Support\AppDateTime.
     *
     * format — Formats the this.
     *
     * 21 more.
     *
     * Used by: AccessLogController.php, ReportController.php, AiParkingController.php.
     */
    public static function format(mixed $value, string $format = 'M d, Y g:i A'): string
    {
        $date = self::parse($value);

        return $date?->format($format) ?? '—';
    }
}
