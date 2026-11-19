<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : scripts/test-python-from-php.php
| Type: script outside the website (run in a terminal, not in the browser).
| The web app lives in app/ and routes/. Camera and RFID hardware live in hardware/.
|
|
| How to follow this file
| Class: anonymous class in scripts/test-python-from-php.php.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Process;
use App\Services\CampusId\CampusIdPythonResolver;

$binary = CampusIdPythonResolver::binary();
echo "binary: {$binary}\n";

$result = Process::timeout(30)->run(array_merge(
    CampusIdPythonResolver::commandPrefix($binary),
    ['-c', 'import cv2, easyocr; print("imports ok")']
));

echo 'exit: '.$result->exitCode()."\n";
echo 'out: '.trim($result->output())."\n";
echo 'err: '.trim($result->errorOutput())."\n";
