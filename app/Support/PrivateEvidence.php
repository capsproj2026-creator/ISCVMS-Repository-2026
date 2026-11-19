<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Support/PrivateEvidence.php
| Class    : App\Support\PrivateEvidence
| Other files that mention this class (4 of 4):
|   app/Http/Controllers/Admin/ViolationController.php
|   app/Http/Controllers/Guard/ViolationController.php
|   app/Http/Controllers/User/ViolationController.php
|   tests/Unit/PrivateEvidenceTest.php
|
|
| How to follow this file
| Class: App\Support\PrivateEvidence.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Support;

use Symfony\Component\HttpFoundation\Response;

/**
 * Serve violation evidence from the private disk (legacy public copies still readable).
 */
class PrivateEvidence
{
    /**
     * Class: App\Support\PrivateEvidence.
     *
     * isSafePath — Answers whether this is a safe path.
     *
     * Used by: PrivateEvidenceTest.php.
     */
    public static function isSafePath(?string $path): bool
    {
        $path = str_replace('\\', '/', trim((string) $path));
        if ($path === '' || str_contains($path, '..')) {
            return false;
        }

        $path = ltrim($path, '/');
        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        return str_starts_with($path, 'violation-evidence/');
    }

    /**
     * Class: App\Support\PrivateEvidence.
     *
     * response — Response.
     */
    public static function response(?string $path): Response
    {
        $path = ViolationEvidence::normalizePath((string) $path);

        if (! self::isSafePath($path)) {
            abort(404);
        }

        $absolute = ViolationEvidence::absolutePath($path);
        if ($absolute === null || ! is_file($absolute)) {
            abort(404);
        }

        $mime = @mime_content_type($absolute) ?: 'application/octet-stream';
        if (! str_starts_with((string) $mime, 'image/')) {
            $mime = 'application/octet-stream';
        }

        return response()->file($absolute, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
