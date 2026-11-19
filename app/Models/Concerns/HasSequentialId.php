<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/Concerns/HasSequentialId.php
| Class    : App\Models\Concerns\HasSequentialId (trait)
| Other project classes used by this file:
|   App\Services\SequenceService  →  app/Services/SequenceService.php
| Other files that mention this class (4 of 4):
|   app/Models/MongoModel.php
|   app/Models/User.php
|   app/Services/SequenceService.php
|   app/Services/Sync/AtlasSyncService.php
|
|
| How to follow this file
| Class: App\Models\Concerns\HasSequentialId.
| Also part of: MongoModel, User.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models\Concerns;

use App\Services\SequenceService;

trait HasSequentialId
{
    /**
     * Class: App\Models\Concerns\HasSequentialId.
     *
     * bootHasSequentialId — Boot Has Sequential Id.
     * sequential id.
     */
    public static function bootHasSequentialId(): void
    {
        static::creating(function ($model) {
            $keyName = $model->getKeyName();
            // If the caller already provided a numeric id, do not override it.
            if ($model->getAttribute($keyName) === null) {
                $model->setAttribute(
                    $model->getKeyName(),
                    SequenceService::next($model->getTable())
                );
            }
        });
    }
}
