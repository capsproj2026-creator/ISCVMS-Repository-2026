<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Support/MongoDsn.php
| Class    : App\Support\MongoDsn
| Other files that mention this class (3 of 3):
|   app/Support/OfflineMode.php
|   config/database.php
|   scripts/_check_dual_mode.php
|
|
| How to follow this file
| Class: App\Support\MongoDsn.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Support;

/**
 * Resolve MongoDB DSN for Laravel from .env (Atlas or local).
 */
class MongoDsn
{
    /**
     * Class: App\Support\MongoDsn.
     *
     * resolve — Finds the this.
     *
     */
    public static function resolve(): string
    {
        $mode = strtolower(trim((string) env('MONGODB_MODE', 'local')));
        $direct = trim((string) env('MONGODB_URI', ''));

        if ($direct !== '' && ! self::isPlaceholderUri($direct)) {
            return $direct;
        }

        if ($mode === 'atlas' || self::hasAtlasCredentials()) {
            $built = self::buildAtlasUri();
            if ($built !== null) {
                return $built;
            }
        }

        return 'mongodb://127.0.0.1:27017';
    }

    /**
     * Class: App\Support\MongoDsn.
     *
     * hasAtlasCredentials — Answers whether this has atlas
     * credentials.
     *
     */
    public static function hasAtlasCredentials(): bool
    {
        return trim((string) env('MONGODB_ATLAS_USER', '')) !== ''
            && trim((string) env('MONGODB_ATLAS_PASSWORD', '')) !== ''
            && trim((string) env('MONGODB_ATLAS_HOST', '')) !== '';
    }

    /**
     * Class: App\Support\MongoDsn.
     *
     * buildAtlasUri — Builds the atlas uri.
     *
     */
    public static function buildAtlasUri(): ?string
    {
        $user = trim((string) env('MONGODB_ATLAS_USER', ''));
        $pass = trim((string) env('MONGODB_ATLAS_PASSWORD', ''));
        $host = trim((string) env('MONGODB_ATLAS_HOST', ''));
        $appName = trim((string) env('MONGODB_ATLAS_APP_NAME', 'CapstoneDatabase'));

        if ($user === '' || $pass === '' || $host === '') {
            return null;
        }

        $host = preg_replace('#^mongodb(\+srv)?://#i', '', $host) ?? $host;
        $host = rtrim($host, '/');

        return sprintf(
            'mongodb+srv://%s:%s@%s/?retryWrites=true&w=majority&appName=%s',
            rawurlencode($user),
            rawurlencode($pass),
            $host,
            rawurlencode($appName)
        );
    }

    /**
     * Class: App\Support\MongoDsn.
     *
     * isPlaceholderUri — Answers whether this is a placeholder uri.
     *
     */
    public static function isPlaceholderUri(string $uri): bool
    {
        $lower = strtolower($uri);

        return str_contains($lower, 'username:password')
            || str_contains($lower, 'user:pass@')
            || str_contains($lower, '@cluster.mongodb.net')
            || str_contains($lower, 'your_cluster');
    }

    /**
     * Class: App\Support\MongoDsn.
     *
     * resolvedSource — Which endpoint resolve() is effectively using (for offline/online.
     * (for offline/online.
     *
     * UI).
     *
     * Used by: OfflineMode.php, _check_dual_mode.php.
     */
    public static function resolvedSource(): string
    {
        $dsn = self::resolve();

        if (str_starts_with($dsn, 'mongodb+srv://') || str_contains($dsn, 'mongodb.net')) {
            return 'atlas';
        }

        if (str_contains($dsn, '127.0.0.1') || str_contains($dsn, 'localhost')) {
            return 'local';
        }

        return 'custom';
    }

    /**
     * Class: App\Support\MongoDsn.
     *
     * withTlsParams — With Tls Params.
     *
     * Used by: database.php.
     */
    public static function withTlsParams(string $dsn): string
    {
        if (! str_starts_with($dsn, 'mongodb+srv://')) {
            return $dsn;
        }

        if (! filter_var(env('MONGODB_TLS_ALLOW_INVALID', false), FILTER_VALIDATE_BOOLEAN)) {
            return $dsn;
        }

        $tlsParams = 'tlsAllowInvalidCertificates=true&tlsAllowInvalidHostnames=true';

        return str_contains($dsn, '?') ? "{$dsn}&{$tlsParams}" : "{$dsn}?{$tlsParams}";
    }
}
