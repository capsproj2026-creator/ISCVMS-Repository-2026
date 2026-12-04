<?php

namespace Tests\Unit;

use App\Support\UploadBackup;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadBackupTest extends TestCase
{
    public function test_a_new_upload_is_copied_into_the_backup_folder(): void
    {
        $live = sys_get_temp_dir().DIRECTORY_SEPARATOR.'iscvms-live-'.uniqid();
        $backup = sys_get_temp_dir().DIRECTORY_SEPARATOR.'iscvms-backup-'.uniqid();
        mkdir($live, 0700, true);

        Config::set('filesystems.disks.private.root', $live);
        Config::set('filesystems.uploads_backup', $backup);
        Storage::purge('private');

        $saved = Storage::disk('private')->put('violation-evidence/sample.jpg', 'evidence-bytes');

        $this->assertTrue($saved);
        $copy = $backup.DIRECTORY_SEPARATOR.'private'.DIRECTORY_SEPARATOR.'violation-evidence'.DIRECTORY_SEPARATOR.'sample.jpg';
        $this->assertFileExists($copy);
        $this->assertSame('evidence-bytes', file_get_contents($copy));

        Storage::disk('private')->delete('violation-evidence/sample.jpg');

        $this->assertFileDoesNotExist($live.DIRECTORY_SEPARATOR.'violation-evidence'.DIRECTORY_SEPARATOR.'sample.jpg');
        $this->assertFileExists($copy);
        $this->assertSame('evidence-bytes', file_get_contents($copy));

        $this->removeTree($live);
        $this->removeTree($backup);
    }

    public function test_backup_refuses_to_follow_a_parent_path(): void
    {
        $source = sys_get_temp_dir().DIRECTORY_SEPARATOR.'iscvms-src-'.uniqid().'.txt';
        $backup = sys_get_temp_dir().DIRECTORY_SEPARATOR.'iscvms-backup-'.uniqid();
        file_put_contents($source, 'secret');
        Config::set('filesystems.uploads_backup', $backup);

        UploadBackup::copyInto('private', '../outside.txt', $source);

        $this->assertDirectoryDoesNotExist($backup);
        @unlink($source);
    }

    private function removeTree(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $items = scandir($dir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir.DIRECTORY_SEPARATOR.$item;
            if (is_dir($path)) {
                $this->removeTree($path);
            } else {
                @chmod($path, 0666);
                @unlink($path);
            }
        }
        rmdir($dir);
    }
}
