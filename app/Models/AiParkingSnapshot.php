<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/AiParkingSnapshot.php
| Class    : App\Models\AiParkingSnapshot
| Other files that mention this class (2 of 2):
|   app/Services/AiParkingOccupancyService.php
|   tests/Feature/AiParkingOccupancyTest.php
|
|
| How to follow this file
| Class: App\Models\AiParkingSnapshot.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

/**
 * One live occupancy snapshot per , shared through MongoDB.
 * The campus PC writes it. The public site reads it.
 */
class AiParkingSnapshot extends MongoModel
{
    protected $collection = 'ai_parking_snapshots';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'camera_id',
        'payload',
    ];
}
