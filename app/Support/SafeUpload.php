<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Support/SafeUpload.php
| Class    : App\Support\SafeUpload
| Other files that mention this class (3 of 3):
|   app/Http/Controllers/Auth/RegisterController.php
|   app/Http/Controllers/ProfileController.php
|   app/Http/Controllers/User/RegistrationResubmitController.php
|
|
| How to follow this file
| Class: App\Support\SafeUpload.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class SafeUpload
{
    /**
     * Class: App\Support\SafeUpload.
     *
     * store — Store an upload.
     *
     * Use disk "local" for PII documents; "public" only for non-sensitive assets (avatars).
     */
    public static function store(UploadedFile $file, string $directory, string $prefix, string $disk = 'local'): string
    {
        $extension = $file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin';
        $extension = preg_replace('/[^a-z0-9]/i', '', $extension) ?: 'bin';
        $filename = time().'_'.$prefix.'_'.Str::random(16).'.'.$extension;

        $file->storeAs($directory, $filename, $disk);

        return $filename;
    }
}
