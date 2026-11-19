<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/Concerns/HasSyncMetadata.php
| Class    : App\Models\Concerns\HasSyncMetadata (trait)
| Other files that mention this class (14 of 245):
|   app/Console/Commands/CheckMongoConnection.php
|   app/Console/Commands/EnsureMongoIndexes.php
|   app/Console/Commands/ImportMysqlToMongo.php
|   app/Console/Commands/RebuildRegisteredPlatesCommand.php
|   app/Console/Commands/RetryPendingVerificationEmailsCommand.php
|   app/Console/Commands/TestMailCommand.php
|   app/Events/AiParkingRealtime.php
|   app/Http/Controllers/AccessLogController.php
|   app/Http/Controllers/Admin/EndorsementController.php
|   app/Http/Controllers/Admin/OvernightPermitController.php
|   app/Http/Controllers/Admin/RegistrationController.php
|   app/Http/Controllers/Admin/ReportController.php
|   app/Http/Controllers/Admin/RfidController.php
|   app/Http/Controllers/Admin/SystemHealthController.php
|   … +231 more files (search the project for this class name)
|
|
| How to follow this file
| Class: App\Models\Concerns\HasSyncMetadata.
| Also part of: GateLog, User, ViolationLog, Visitor, VisitorRfidCard.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models\Concerns;

/**
 * Trait: App\Models\Concerns\HasSyncMetadata.
 *
 * Optional laptop-to-cloud sync stamps. Used by GateLog, User, ViolationLog, Visitor,
 * and VisitorRfidCard when that model is listed in config('sync.collections').
 * When SYNC_ENABLED is off, this trait does nothing.
 * Fields: sync_status, source_device_id, sync_version, synced_at.
 */
trait HasSyncMetadata
{
    /** @var bool Set true only while AtlasSyncService is applying a pulled document. */
    public static bool $applyingRemoteSync = false;

    /**
     * Class: App\Models\Concerns\HasSyncMetadata.
     *
     * bootHasSyncMetadata — Laravel runs this when a model that uses this trait is saved.
     *
     * On create, if sync is on, it sets sync_status to pending, records this laptop, and sets
     * sync_version to 1. On a later edit it marks the row pending again and adds 1 to
     * sync_version. It skips all of that when sync is off, or when a copy from another machine
     * is being saved.
     */
    public static function bootHasSyncMetadata(): void
    {
        static::creating(function ($model) {
            if (! (bool) config('sync.enabled', false) || static::$applyingRemoteSync) {
                return;
            }

            if ($model->getAttribute('sync_status') === null) {
                $model->setAttribute('sync_status', 'pending');
            }
            if ($model->getAttribute('source_device_id') === null) {
                $model->setAttribute('source_device_id', (string) config('sync.device_id', ''));
            }
            if ($model->getAttribute('sync_version') === null) {
                $model->setAttribute('sync_version', 1);
            }
        });

        static::updating(function ($model) {
            if (! (bool) config('sync.enabled', false) || static::$applyingRemoteSync) {
                return;
            }

            // A genuine local edit means this row needs to go out again,
            // even if it was previously synced.
            $model->setAttribute('sync_status', 'pending');
            $model->setAttribute('sync_version', (int) ($model->getAttribute('sync_version') ?? 1) + 1);
        });
    }

    /**
     * Class: App\Models\Concerns\HasSyncMetadata.
     *
     * withoutSyncStamping — Runs a save while remote-sync mode is on, then turns that mode off.
     *
     * Use this when copying a document from another machine so it is not marked pending again.
     *
     * Used by: RetryPendingVerificationEmailsCommand.php, RegisterController.php.
     */
    public static function withoutSyncStamping(callable $callback): mixed
    {
        $previous = static::$applyingRemoteSync;
        static::$applyingRemoteSync = true;

        try {
            return $callback();
        } finally {
            static::$applyingRemoteSync = $previous;
        }
    }
}
