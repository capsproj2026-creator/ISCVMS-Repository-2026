<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Support/DatabaseUnavailable.php
| Class    : App\Support\DatabaseUnavailable
| Other files that mention this class (3 of 3):
|   bootstrap/app.php
|   resources/views/errors/database-unavailable.blade.php
|   tests/Unit/DatabaseUnavailableTest.php
|
|
| How to follow this file
| Class: App\Support\DatabaseUnavailable.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Support;

use Throwable;

/**
 * Detect MongoDB / primary-database outages so the app can show a friendly
 * 503 instead of a raw exception page.
 */
class DatabaseUnavailable
{
    public const MESSAGE = 'Database is temporarily unavailable. Please try again in a moment.';

    public const RFID_MESSAGE = 'Database temporarily unavailable. Gate access cannot be verified right now.';

    /**
     * @var list<string>
     */
    private const CLASS_HINTS = [
        'MongoDB\\Driver\\Exception\\ConnectionTimeoutException',
        'MongoDB\\Driver\\Exception\\ConnectionException',
        'MongoDB\\Driver\\Exception\\RuntimeException',
        'MongoDB\\Laravel\\Exceptions\\ConnectionException',
    ];

    /**
     * @var list<string>
     */
    private const MESSAGE_HINTS = [
        'no suitable servers',
        'server selection timeout',
        'serverselectiontimeout',
        'failed to connect',
        'connection refused',
        'connection timed out',
        'timed out after',
        'socket timeout',
        'network is unreachable',
        'mongodb connection',
        'could not connect to server',
        'topology is closed',
        'not master and slaveok=false',
    ];

    /**
     * Class: App\Support\DatabaseUnavailable.
     *
     * matches — Matches.
     *
     * Used by: app.php, DatabaseUnavailableTest.php.
     */
    public static function matches(Throwable $e): bool
    {
        for ($current = $e; $current !== null; $current = $current->getPrevious()) {
            if (self::matchesOne($current)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Class: App\Support\DatabaseUnavailable.
     *
     * matchesOne — Matches One.
     */
    private static function matchesOne(Throwable $e): bool
    {
        $class = $e::class;

        foreach (self::CLASS_HINTS as $hint) {
            if ($class === $hint || is_a($e, $hint)) {
                // RuntimeException from the driver is broad — require a connection-ish message.
                if ($hint === 'MongoDB\\Driver\\Exception\\RuntimeException') {
                    return self::messageLooksLikeOutage($e->getMessage());
                }

                return true;
            }
        }

        return self::messageLooksLikeOutage($e->getMessage());
    }

    /**
     * Class: App\Support\DatabaseUnavailable.
     *
     * messageLooksLikeOutage — Message Looks Like Outage.
     * outage.
     */
    private static function messageLooksLikeOutage(string $message): bool
    {
        $haystack = strtolower($message);

        foreach (self::MESSAGE_HINTS as $hint) {
            if (str_contains($haystack, $hint)) {
                return true;
            }
        }

        return false;
    }
}
