<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : scripts/simulate_plate_scan.php
| Type: script outside the website (run in a terminal, not in the browser).
| The web app lives in app/ and routes/. Camera and RFID hardware live in hardware/.
|
|
| How to follow this file
| Class: anonymous class in scripts/simulate_plate_scan.php.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\AiCameraRegistry;
use App\Services\AiParkingOccupancyService;

$plate = strtoupper(trim($argv[1] ?? 'RGB123'));
$cameraId = app(AiCameraRegistry::class)->primaryCameraId();
$service = app(AiParkingOccupancyService::class);

$snap = $service->applyOccupancy(
    (int) env('AI_PARKING_AREA_ID', 19),
    1,
    $cameraId,
    [[
        'class' => 'car',
        'confidence' => 0.91,
        'plate' => $plate,
        'plate_status' => 'ok',
        'ocr_confidence' => 0.88,
        'track_id' => 1,
    ]]
);

$det = $snap['detections'][0] ?? [];
$scans = $service->plateScansFromAllCameras();

fwrite(STDOUT, "Plate: {$plate}\n");
fwrite(STDOUT, 'Registered: '.json_encode($det['registered'] ?? null)."\n");
fwrite(STDOUT, 'Owner: '.($det['owner_name'] ?? '—')."\n");
fwrite(STDOUT, 'Role: '.($det['owner_role'] ?? '—')."\n");
fwrite(STDOUT, 'ID: '.($det['owner_id_number'] ?? '—')."\n");
fwrite(STDOUT, 'Plate scans cached: '.count($scans)."\n");
