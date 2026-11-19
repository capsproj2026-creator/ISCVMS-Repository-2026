<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Support/ViolationEvidence.php
| Class    : App\Support\ViolationEvidence
| Other project classes used by this file:
|   App\Models\ViolationLog  →  app/Models/ViolationLog.php
| Other files that mention this class (9 of 9):
|   app/Http/Controllers/Admin/ViolationController.php
|   app/Http/Controllers/Guard/ViolationController.php
|   app/Http/Controllers/User/ViolationController.php
|   app/Mail/VehicleViolationMail.php
|   app/Models/ViolationLog.php
|   app/Support/PrivateEvidence.php
|   resources/views/admin/violations.blade.php
|   resources/views/components/violation/evidence-panel.blade.php
|   tests/Feature/ViolationEvidenceTest.php
|
|
| How to follow this file
| Class: App\Support\ViolationEvidence.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Support;

use App\Models\ViolationLog;
use Illuminate\Support\Facades\Storage;

/**
 * Resolve violation evidence paths and authenticated image URLs.
 */
class ViolationEvidence
{
    public const DISK = 'private';

    public const DIRECTORY = 'violation-evidence';

    /**
     * Class: App\Support\ViolationEvidence.
     *
     * pathsFor — Paths For.
     *
     * Used by: ViolationLog.php, ViolationEvidenceTest.php.
     */
    public static function pathsFor(ViolationLog $log): array
    {
        $photos = $log->evidence_photos ?? null;

        if (is_string($photos)) {
            $decoded = json_decode($photos, true);
            $photos = is_array($decoded) ? $decoded : null;
        }

        if (is_array($photos)) {
            $paths = array_values(array_filter(
                $photos,
                fn ($path) => is_string($path) && trim($path) !== ''
            ));

            if ($paths !== []) {
                return array_map(fn ($path) => self::normalizePath($path), $paths);
            }
        }

        $single = trim((string) ($log->evidence_photo ?? ''));

        return $single !== '' ? [self::normalizePath($single)] : [];
    }

    /**
     * Class: App\Support\ViolationEvidence.
     *
     * findAuthorized — Load a violation log for authenticated evidence streaming.
     * authenticated evidence streaming.
     *
     * Callers. MUST enforce role/ownership (Admin/Guard: any log; User: own user_id only).
     *
     * Used by: ViolationController.php.
     */
    public static function findAuthorized(string|int $id): ViolationLog
    {
        $log = ViolationLog::query()->find((int) $id)
            ?? ViolationLog::query()->find($id);

        if (! $log) {
            abort(404);
        }

        return $log;
    }

    /**
     * Class: App\Support\ViolationEvidence.
     *
     * hasEvidence — Answers whether this has evidence.
     *
     */
    public static function hasEvidence(ViolationLog $log): bool
    {
        return self::pathsFor($log) !== [];
    }

    /**
     * Class: App\Support\ViolationEvidence.
     *
     * urlsFor — Always use authenticated evidence routes — never publicstorage URLs.
     * never publicstorage URLs.
     *
     * @return list<string>.
     *
     * Used by: violations.blade.php, evidence-panel.blade.php, ViolationEvidenceTest.php.
     */
    public static function urlsFor(ViolationLog $log, string $routeName): array
    {
        $id = (string) $log->getKey();
        $urls = [];

        foreach (self::pathsFor($log) as $index => $path) {
            $urls[] = route($routeName, ['id' => $id, 'index' => $index]);
        }

        return $urls;
    }

    /**
     * Class: App\Support\ViolationEvidence.
     *
     * pathAt — Path At.
     *
     * Used by: ViolationController.php.
     */
    public static function pathAt(ViolationLog $log, int $index = 0): ?string
    {
        return self::pathsFor($log)[$index] ?? null;
    }

    /**
     * Class: App\Support\ViolationEvidence.
     *
     * absolutePath — Absolute filesystem path for mail attachments, if the file exists.
     * attachments, if the file exists.
     *
     * Used by: VehicleViolationMail.php, PrivateEvidence.php.
     */
    public static function absolutePath(string $path): ?string
    {
        $path = self::normalizePath($path);

        if (Storage::disk(self::DISK)->exists($path)) {
            return Storage::disk(self::DISK)->path($path);
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->path($path);
        }

        foreach ([
            storage_path('app/private/'.$path),
            storage_path('app/public/'.$path),
        ] as $legacy) {
            if (is_file($legacy)) {
                return $legacy;
            }
        }

        return null;
    }

    /**
     * Class: App\Support\ViolationEvidence.
     *
     * normalizePath — Cleans the path.
     *
     * Used by: PrivateEvidence.php.
     */
    public static function normalizePath(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));
        $path = ltrim($path, '/');

        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        return $path;
    }
}
