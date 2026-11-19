<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Services/SequenceService.php
| Class    : App\Services\SequenceService
| Other files that mention this class (11 of 11):
|   app/Console/Commands/ImportMysqlToMongo.php
|   app/Console/Commands/PurgeUserDataCommand.php
|   app/Http/Controllers/Admin/GuardRegistrationController.php
|   app/Http/Controllers/Admin/SettingsController.php
|   app/Http/Controllers/Auth/RegisterController.php
|   app/Models/Concerns/HasSequentialId.php
|   app/Services/ParkingLayoutService.php
|   app/Services/TemporaryRfidService.php
|   app/Support/TrafficViolations.php
|   config/sync.php
|   database/seeders/CapstoneSeeder.php
|
|
| How to follow this file
| Class: App\Services\SequenceService.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Services;

use Illuminate\Support\Facades\DB;
use MongoDB\Operation\FindOneAndUpdate;

class SequenceService
{
    /**
     * Class: App\Services\SequenceService.
     *
     * deviceOffset — Device Offset.
     */
    public static function deviceOffset(): int
    {
        if (! (bool) config('sync.enabled', false)) {
            return 0;
        }

        $deviceId = (string) config('sync.device_id', '');
        if ($deviceId === '') {
            return 0;
        }

        $registry = (array) config('sync.device_registry', []);
        $index = (int) ($registry[$deviceId] ?? 0);
        if ($index <= 0) {
            return 0;
        }

        return $index * (int) config('sync.device_offset_block', 10_000_000);
    }

    /**
     * Class: App\Services\SequenceService.
     *
     * next — RegisterController.php and 3 more.
     *
     * Used by: GuardRegistrationController.php, SettingsController.php, RegisterController.php,
     * and 3 more.
     */
    public static function next(string $collection): int
    {
        $counters = DB::connection('mongodb')->getCollection('counters');
        $targetCollection = DB::connection('mongodb')->getCollection($collection);
        $floor = self::deviceOffset();

        $maxDocs = $targetCollection->aggregate([
            [
                '$group' => [
                    '_id' => null,
                    'maxId' => [
                        '$max' => [
                            '$ifNull' => ['$id', '$_id'],
                        ],
                    ],
                ],
            ],
        ])->toArray();

        $maxId = (int) ($maxDocs[0]['maxId'] ?? 0);
        // Never let this device's counter drift below its reserved block,
        // even the very first time it runs against an empty local database.
        $maxId = max($maxId, $floor);

        // Step 1: Ensure the counter document exists.
        $counters->updateOne(
            ['_id' => $collection],
            ['$setOnInsert' => ['seq' => $maxId]],
            ['upsert' => true]
        );

        // Step 2: If counter is behind existing data, bump it up (separate from $inc).
        if ($maxId > 0) {
            $counters->updateOne(
                ['_id' => $collection, 'seq' => ['$lt' => $maxId]],
                ['$set' => ['seq' => $maxId]]
            );
        }

        // Step 3: Atomically increment and return the next id.
        $result = $counters->findOneAndUpdate(
            ['_id' => $collection],
            ['$inc' => ['seq' => 1]],
            ['returnDocument' => FindOneAndUpdate::RETURN_DOCUMENT_AFTER]
        );

        return (int) ($result['seq'] ?? ($maxId + 1));
    }

    /**
     * Class: App\Services\SequenceService.
     *
     * syncCountersForModels — Syncs the counters for models
     * and 1 more.
     *
     * Used by: ImportMysqlToMongo.php, PurgeUserDataCommand.php, ParkingLayoutService.php, and 1
     * more.
     */
    public static function syncCountersForModels(array $modelClasses): void
    {
        $counters = DB::connection('mongodb')->getCollection('counters');

        foreach ($modelClasses as $modelClass) {
            $collection = (new $modelClass)->getTable();
            $maxId = $modelClass::query()->max('id');

            $counters->updateOne(
                ['_id' => $collection],
                ['$set' => ['seq' => (int) ($maxId ?? 0)]],
                ['upsert' => true]
            );
        }
    }
}
