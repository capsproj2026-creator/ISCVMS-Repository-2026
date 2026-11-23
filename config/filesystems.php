<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : config/filesystems.php
| Type: Laravel config. This file has no class. It is not a page or a controller.
| Read in PHP as config('filesystems....') .
| Feature classes live in app/. Routes live in routes/web.php and routes/api.php. Screens live in resources/views. Hardware lives in hardware/.
|
|
| How to follow this file
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | External uploads root (optional)
    |--------------------------------------------------------------------------
    |
    | When ISCVMS_UPLOADS_ROOT is set, private documents and public profile
    | photos are stored under that folder (outside the Laravel tree). Leave
    | empty to keep using storage/app (default).
    |
    | Examples:
    |   ISCVMS_UPLOADS_ROOT=C:\ISCVMS-Uploads
    |   ISCVMS_UPLOADS_ROOT=../iscvms-uploads
    |
    */

    'uploads_root' => \App\Support\UploadsRoot::path(),

    /*
    | A second copy of every upload, outside the live folder.
    | Leave empty to use {uploads root}-backup, for example ../iscvms-uploads-backup.
    */
    'uploads_backup' => env('ISCVMS_UPLOADS_BACKUP', ''),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    */

    'disks' => [

        'local' => [
            'driver' => 'backing-local',
            'name' => 'local',
            'root' => \App\Support\UploadsRoot::privatePath(),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        // Alias used by violation evidence uploads (non-public).
        'private' => [
            'driver' => 'backing-local',
            'name' => 'private',
            'root' => \App\Support\UploadsRoot::privatePath(),
            'visibility' => 'private',
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'backing-local',
            'name' => 'public',
            'root' => \App\Support\UploadsRoot::publicPath(),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | public/storage → external (or storage/app) public uploads so profile
    | photos remain reachable via /storage/...
    |
    */

    'links' => [
        public_path('storage') => \App\Support\UploadsRoot::publicPath(),
    ],

];
