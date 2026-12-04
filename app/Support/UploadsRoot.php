<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Support/UploadsRoot.php
| Class    : App\Support\UploadsRoot
| Other files that mention this class (2 of 2):
|   app/Console/Commands/EnsureUploadsCommand.php
|   config/filesystems.php
|
|
| How to follow this file
| Class: App\Support\UploadsRoot.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Support;

/**
 * Resolve the on-disk root for user uploads (images/PDFs).
 *
 * When ISCVMS_UPLOADS_ROOT is set (absolute or relative to the project),
 * uploads live outside storage/app so the app tree stays lean while Laravel
 * still reads/writes via the local/private/public disks.
 */
class UploadsRoot
{
    /**
     * Class: App\Support\UploadsRoot.
     *
     * path — Absolute path that contains private/ and public/
     * upload trees.
     *
     * Used by: EnsureUploadsCommand.php, CameraClipController.php, User.php, and 2 more.
     */
    public static function path(): string
    {
        $raw = trim((string) env('ISCVMS_UPLOADS_ROOT', ''));
        if ($raw === '') {
            return storage_path('app');
        }

        $normalized = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $raw);

        if (preg_match('#^[A-Za-z]:\\\\#', $normalized)
            || str_starts_with($normalized, DIRECTORY_SEPARATOR)
            || str_starts_with($normalized, '\\\\')) {
            return rtrim($normalized, DIRECTORY_SEPARATOR);
        }

        return rtrim(base_path($normalized), DIRECTORY_SEPARATOR);
    }

    /**
     * Class: App\Support\UploadsRoot.
     *
     * privatePath — Private Path.
     *
     * Used by: EnsureUploadsCommand.php, filesystems.php.
     */
    public static function privatePath(): string
    {
        return self::path().DIRECTORY_SEPARATOR.'private';
    }

    /**
     * Class: App\Support\UploadsRoot.
     *
     * publicPath — Public Path.
     *
     * Used by: EnsureUploadsCommand.php, filesystems.php.
     */
    public static function publicPath(): string
    {
        return self::path().DIRECTORY_SEPARATOR.'public';
    }

    /**
     * Class: App\Support\UploadsRoot.
     *
     * isExternal — Answers whether this is a external.
     *
     * Used by: EnsureUploadsCommand.php.
     */
    public static function isExternal(): bool
    {
        return trim((string) env('ISCVMS_UPLOADS_ROOT', '')) !== '';
    }

    /**
     * Class: App\Support\UploadsRoot.
     *
     * ensureDirectories — Create private/public trees (and common subfolders) if missing.
     * subfolders) if missing.
     *
     * Used by: EnsureUploadsCommand.php.
     */
    public static function ensureDirectories(): void
    {
        $dirs = [
            self::privatePath(),
            self::publicPath(),
            self::privatePath().DIRECTORY_SEPARATOR.'uploads'.DIRECTORY_SEPARATOR.'documents'.DIRECTORY_SEPARATOR.'license',
            self::privatePath().DIRECTORY_SEPARATOR.'uploads'.DIRECTORY_SEPARATOR.'documents'.DIRECTORY_SEPARATOR.'orcr',
            self::privatePath().DIRECTORY_SEPARATOR.'uploads'.DIRECTORY_SEPARATOR.'documents'.DIRECTORY_SEPARATOR.'cr',
            self::privatePath().DIRECTORY_SEPARATOR.'uploads'.DIRECTORY_SEPARATOR.'documents'.DIRECTORY_SEPARATOR.'id',
            self::privatePath().DIRECTORY_SEPARATOR.'violation-evidence',
            self::privatePath().DIRECTORY_SEPARATOR.'overnight-proofs',
            self::privatePath().DIRECTORY_SEPARATOR.'overnight-proof',
            self::privatePath().DIRECTORY_SEPARATOR.'incident-clips',
            self::publicPath().DIRECTORY_SEPARATOR.'uploads'.DIRECTORY_SEPARATOR.'profile',
        ];

        foreach ($dirs as $dir) {
            if (! is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
        }
    }
}
