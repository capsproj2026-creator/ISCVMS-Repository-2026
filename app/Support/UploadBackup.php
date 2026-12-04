<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Second copy of uploaded files, kept outside the live upload folder.
 *
 * Profile photos, OR/CR and other documents, violation evidence, and
 * incident clips are copied here as soon as they are saved.
 */
class UploadBackup
{
    public static function root(): string
    {
        $raw = trim((string) config('filesystems.uploads_backup', ''));
        if ($raw === '') {
            return rtrim(UploadsRoot::path(), DIRECTORY_SEPARATOR).'-backup';
        }

        $normalized = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $raw);

        if (preg_match('#^[A-Za-z]:\\\\#', $normalized)
            || str_starts_with($normalized, DIRECTORY_SEPARATOR)
            || str_starts_with($normalized, '\\\\')) {
            return rtrim($normalized, DIRECTORY_SEPARATOR);
        }

        return rtrim(base_path($normalized), DIRECTORY_SEPARATOR);
    }

    public static function ensureDirectories(): void
    {
        $root = self::root();
        if (! is_dir($root)) {
            mkdir($root, 0700, true);
        }

        foreach (['public', 'private'] as $area) {
            $dir = $root.DIRECTORY_SEPARATOR.$area;
            if (! is_dir($dir)) {
                mkdir($dir, 0750, true);
            }
        }
    }

    /**
     * Copy a saved upload into the matching public or private backup folder.
     */
    public static function copyInto(string $area, string $relative, string $source): void
    {
        if (! in_array($area, ['public', 'private'], true)) {
            return;
        }

        $relative = self::safeRelative($relative);
        if ($relative === null || ! is_file($source)) {
            return;
        }

        $destination = self::root().DIRECTORY_SEPARATOR.$area.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
        self::copyFile($source, $destination);
    }

    /**
     * Copy files already on disk so the backup folder is not empty after setup.
     */
    public static function mirrorExisting(): int
    {
        self::ensureDirectories();
        $copied = 0;

        $trees = [
            'public' => UploadsRoot::publicPath(),
            'private' => UploadsRoot::privatePath(),
        ];

        foreach ($trees as $area => $sourceRoot) {
            if (! is_dir($sourceRoot)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($sourceRoot, RecursiveDirectoryIterator::SKIP_DOTS)
            );

            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                if (! $file->isFile() || $file->getFilename() === '.gitignore') {
                    continue;
                }

                $full = $file->getPathname();
                $relative = ltrim(str_replace('\\', '/', substr($full, strlen(rtrim($sourceRoot, '/\\')))), '/');
                self::copyInto($area, $relative, $full);
                if (is_file(self::destination($area, $relative))) {
                    $copied++;
                }
            }
        }

        $clipDir = storage_path('app/private/incident-clips');
        if (is_dir($clipDir) && rtrim($clipDir, '/\\') !== rtrim(UploadsRoot::privatePath().DIRECTORY_SEPARATOR.'incident-clips', '/\\')) {
            foreach (scandir($clipDir) ?: [] as $name) {
                if ($name === '.' || $name === '..') {
                    continue;
                }
                $full = $clipDir.DIRECTORY_SEPARATOR.$name;
                if (! is_file($full)) {
                    continue;
                }
                self::copyInto('private', 'incident-clips/'.$name, $full);
                $copied++;
            }
        }

        return $copied;
    }

    private static function destination(string $area, string $relative): string
    {
        return self::root().DIRECTORY_SEPARATOR.$area.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
    }

    private static function safeRelative(string $relative): ?string
    {
        $relative = str_replace('\\', '/', trim($relative));
        $relative = ltrim($relative, '/');
        if ($relative === '' || str_contains($relative, '..') || str_contains($relative, "\0")) {
            return null;
        }

        return $relative;
    }

    private static function copyFile(string $source, string $destination): void
    {
        $backupRoot = self::root();
        $sourceReal = realpath($source);
        $backupReal = realpath($backupRoot);
        if ($sourceReal === false) {
            return;
        }
        if ($backupReal !== false && str_starts_with($sourceReal, $backupReal.DIRECTORY_SEPARATOR)) {
            return;
        }

        $dir = dirname($destination);
        if (! is_dir($dir) && ! mkdir($dir, 0750, true) && ! is_dir($dir)) {
            Log::warning('Upload backup folder could not be created.', ['directory' => $dir]);

            return;
        }

        if (is_file($destination) && filesize($destination) === filesize($source)) {
            @chmod($destination, 0444);

            return;
        }

        if (is_file($destination)) {
            @chmod($destination, 0644);
        }

        if (! copy($source, $destination)) {
            Log::warning('Upload backup copy failed.', ['source' => $source]);

            return;
        }

        @chmod($destination, 0444);
    }

    /**
     * Mark every upload folder append-only on Linux so a normal delete fails.
     * Root can still undo it with chattr -a. New files can still be added.
     *
     * @return array{directories: int, locked: int, files: int}
     */
    public static function protect(): array
    {
        UploadsRoot::ensureDirectories();
        self::ensureDirectories();
        self::mirrorExisting();

        $directories = 0;
        $locked = 0;
        $files = 0;

        foreach ([UploadsRoot::privatePath(), UploadsRoot::publicPath(), self::root()] as $root) {
            if (! is_dir($root)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );

            $directories++;
            if (self::lockDirectory($root)) {
                $locked++;
            }

            /** @var SplFileInfo $item */
            foreach ($iterator as $item) {
                if ($item->isDir()) {
                    $directories++;
                    if (self::lockDirectory($item->getPathname())) {
                        $locked++;
                    }

                    continue;
                }

                if (! $item->isFile() || $item->getFilename() === '.gitignore') {
                    continue;
                }

                if (str_starts_with($item->getPathname(), self::root().DIRECTORY_SEPARATOR)) {
                    @chmod($item->getPathname(), 0444);
                }
                $files++;
            }
        }

        return [
            'directories' => $directories,
            'locked' => $locked,
            'files' => $files,
        ];
    }

    private static function lockDirectory(string $dir): bool
    {
        if (PHP_OS_FAMILY !== 'Linux' || ! is_dir($dir)) {
            return false;
        }

        exec('chattr +a '.escapeshellarg($dir).' 2>/dev/null', $output, $code);

        return $code === 0;
    }
}
