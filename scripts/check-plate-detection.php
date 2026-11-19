<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : scripts/check-plate-detection.php
| Type: script outside the website (run in a terminal, not in the browser).
| The web app lives in app/ and routes/. Camera and RFID hardware live in hardware/.
|
|
| How to follow this file
| Class: anonymous class in scripts/check-plate-detection.php.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$service = app(App\Services\AiParkingOccupancyService::class);

foreach (['CAM-1', 'CAM-2'] as $cameraId) {
    $snap = $service->latestSnapshot($cameraId);
    echo "=== {$cameraId} ===\n";
    if (! is_array($snap)) {
        echo "  No snapshot\n\n";
        continue;
    }
    echo '  vehicles: '.($snap['vehicle_count'] ?? 0)."\n";
    echo '  updated: '.($snap['updated_at_label'] ?? 'never')."\n";
    $detections = $snap['detections'] ?? [];
    $withPlate = 0;
    foreach ($detections as $det) {
        if (! empty($det['plate'])) {
            $withPlate++;
        }
    }
    echo "  detections: ".count($detections)." (with plate: {$withPlate})\n";
    foreach (array_slice($detections, 0, 5) as $i => $det) {
        echo '  #'.($i + 1).' '.($det['class'] ?? '?')
            .' plate='.($det['plate'] ?? '-')
            .' status='.($det['plate_status'] ?? '?')
            .' ocr='.($det['ocr_confidence'] ?? '-')
            ."\n";
    }
    echo "\n";
}
