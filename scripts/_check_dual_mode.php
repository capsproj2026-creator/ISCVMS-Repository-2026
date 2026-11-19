<?php
/*
|
|
| How to follow this file
| Class: anonymous class in scripts/_check_dual_mode.php.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo 'dsn_source='.App\Support\MongoDsn::resolvedSource().PHP_EOL;
echo 'offline='.(App\Support\OfflineMode::enabled() ? 'yes' : 'no').PHP_EOL;
echo 'app_offline_mode='.App\Support\OfflineMode::mode().PHP_EOL;
echo 'mailer='.config('mail.default').PHP_EOL;

try {
    App\Support\MongoConnection::ping();
    echo "ping=ok\n";
} catch (Throwable $e) {
    echo 'ping=fail: '.$e->getMessage()."\n";
}
