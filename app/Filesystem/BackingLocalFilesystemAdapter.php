<?php

namespace App\Filesystem;

use App\Support\UploadBackup;
use Illuminate\Filesystem\LocalFilesystemAdapter;

/**
 * Local disk that copies each successful write into the upload backup folder.
 */
class BackingLocalFilesystemAdapter extends LocalFilesystemAdapter
{
    public function put($path, $contents, $options = [])
    {
        $written = parent::put($path, $contents, $options);

        if ($written === false || ! is_string($path) || $path === '') {
            return $written;
        }

        if (! in_array($this->disk, ['local', 'private', 'public'], true)) {
            return $written;
        }

        $area = $this->disk === 'public' ? 'public' : 'private';
        UploadBackup::copyInto($area, $path, $this->path($path));

        return $written;
    }
}
