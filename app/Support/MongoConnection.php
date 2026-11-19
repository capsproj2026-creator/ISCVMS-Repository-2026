<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Support/MongoConnection.php
| Class    : App\Support\MongoConnection
| Other files that mention this class (4 of 4):
|   app/Console/Commands/CheckMongoConnection.php
|   app/Providers/AppServiceProvider.php
|   scripts/_check_dual_mode.php
|   scripts/mongo_ping.php
|
|
| How to follow this file
| Class: App\Support\MongoConnection.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Throwable;

class MongoConnection
{
    /**
     * Class: App\Support\MongoConnection.
     *
     * ping — Ping.
     *
     * Used by: AppServiceProvider.php, _check_dual_mode.php, mongo_ping.php.
     */
    public static function ping(): void
    {
        $database = (string) config('database.connections.mongodb.database', 'capstone');

        DB::connection('mongodb')
            ->getMongoClient()
            ->selectDatabase($database)
            ->command(['ping' => 1]);
    }

    /**
     * Class: App\Support\MongoConnection.
     *
     * usesAtlas — Uses Atlas.
     */
    public static function usesAtlas(): bool
    {
        $uri = (string) config('database.connections.mongodb.dsn', '');

        return str_starts_with($uri, 'mongodb+srv://');
    }

    /**
     * Class: App\Support\MongoConnection.
     *
     * status — @return array{connected: bool, database: string, cloud: bool, message:.
     * string, cloud: bool, message:.
     *
     * String, error?: string}.
     */
    public static function status(): array
    {
        $database = (string) config('database.connections.mongodb.database', 'capstone');
        $cloud = self::usesAtlas();

        try {
            self::ping();

            return [
                'connected' => true,
                'database' => $database,
                'cloud' => $cloud,
                'message' => $cloud
                    ? 'Connected to MongoDB Atlas. The same data is available from any device using this MONGODB_URI.'
                    : 'Connected to local MongoDB. Other devices cannot reach this database unless they use the same network/host.',
            ];
        } catch (Throwable $e) {
            return [
                'connected' => false,
                'database' => $database,
                'cloud' => $cloud,
                'message' => 'MongoDB connection failed.',
                'error' => $e->getMessage(),
            ];
        }
    }
}
