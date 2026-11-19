<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/MongoModel.php
| Class    : App\Models\MongoModel
| Other files that mention this class (14 of 27):
|   app/Models/AiParkingSnapshot.php
|   app/Models/CameraClip.php
|   app/Models/Department.php
|   app/Models/GateLog.php
|   app/Models/GeneralInformation.php
|   app/Models/Notification.php
|   app/Models/OvernightParkingRequest.php
|   app/Models/OvernightPermit.php
|   app/Models/ParkingArea.php
|   app/Models/ParkingRule.php
|   app/Models/ParkingSlot.php
|   app/Models/PasswordResetToken.php
|   app/Models/RegisteredPlate.php
|   app/Models/RolePermission.php
|   … +13 more files (search the project for this class name)
|
|
| How to follow this file
| Class: App\Models\MongoModel.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

use App\Models\Concerns\HasSequentialId;
use MongoDB\Laravel\Eloquent\Model;

abstract class MongoModel extends Model
{
    use HasSequentialId;

    protected $connection = 'mongodb';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'int';
}
