<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/CameraClip.php
| Class    : App\Models\CameraClip
| Other files that mention this class (3 of 3):
|   app/Http/Controllers/CameraClipController.php
|   app/Services/IncidentClipService.php
|   tests/Unit/IncidentClipServiceTest.php
|
|
| How to follow this file
| Class: App\Models\CameraClip.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

class CameraClip extends MongoModel
{
    protected $collection = 'camera_clips';

    public $timestamps = false;

    protected $fillable = [
        'camera_id',
        'violation_log_id',
        'file_path',
        'frame_count',
        'source',
        'saved_by',
        'created_at',
    ];

    /**
     * Class: App\Models\CameraClip.
     *
     * casts — Tells Laravel how to read these saved fields.
     */
    protected function casts(): array
    {
        return [
            'frame_count' => 'integer',
            'saved_by' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
