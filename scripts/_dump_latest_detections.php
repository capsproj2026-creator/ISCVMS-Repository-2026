<?php
/*
|
|
| How to follow this file
| Class: anonymous class in scripts/_dump_latest_detections.php.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$svc = app(App\Services\AiParkingOccupancyService::class);

foreach (['CAM-1', 'CAM-2', null] as $id) {
    $label = $id ?? 'PRIMARY';
    $snap = $svc->latestSnapshot($id);
    echo "==== {$label} ====\n";
    if (! is_array($snap)) {
        echo "NO SNAP\n";
        continue;
    }
    echo 'updated='.($snap['updated_at_label'] ?? '?').' iso='.($snap['updated_at'] ?? '?')."\n";
    echo 'camera='.($snap['camera_id'] ?? '?')
        .' vehicles='.($snap['vehicle_count'] ?? '?')
        .' parked='.($snap['parked_count'] ?? '?')
        .' occupied='.($snap['occupied'] ?? '?')."\n";
    $dets = $snap['detections'] ?? [];
    echo 'det_count='.count($dets)."\n";
    foreach ($dets as $i => $d) {
        if (! is_array($d)) {
            echo "  #$i non-array\n";
            continue;
        }
        echo json_encode([
            'i' => $i,
            'track' => $d['track_id'] ?? null,
            'class' => $d['class'] ?? null,
            'plate' => $d['plate'] ?? null,
            'plate_status' => $d['plate_status'] ?? null,
            'slot' => $d['slot_id'] ?? null,
            'motion' => $d['motion_state'] ?? null,
            'session' => $d['recognition_session_id'] ?? ($d['parking_session_id'] ?? null),
            'conf' => $d['confidence'] ?? null,
            'seen' => $d['last_seen'] ?? ($d['updated_at'] ?? null),
            'ocr_attempts' => $d['ocr_attempts'] ?? null,
            'violation' => $d['violation_status'] ?? null,
        ], JSON_UNESCAPED_SLASHES)."\n";
    }
}
