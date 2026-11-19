<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : routes/api.php
| Hardware API routes are listed here. Laravel adds the /api prefix (wired in bootstrap/app.php).
|   POST /api/rfid/scan|heartbeat|enroll  → app/Http/Controllers/Api/RfidGateController.php
|   POST /api/ai-parking/occupancy|events|plate-lookup  → app/Http/Controllers/Api/AiParkingController.php
|   POST /api/visitor/pre-register/google  → VisitorGoogleFormWebhookController
| Called by the ESP32 firmware (hardware/arduino, hardware/esp32_rfid_*) and by hardware/ai_parking/*.py. Controller classes: RfidGateController, AiParkingController, VisitorGoogleFormWebhookController.
|
|
| How to follow this file
| Class: anonymous class in routes/api.php.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

use App\Http\Controllers\Api\AiParkingController;
use App\Http\Controllers\Api\RfidGateController;
use App\Http\Controllers\Api\VisitorGoogleFormWebhookController;
use App\Http\Middleware\VerifyAiParkingApiToken;
use App\Http\Middleware\VerifyRfidApiToken;
use App\Http\Middleware\VerifyVisitorPreRegisterWebhookToken;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Hardware APIs (ESP32 RFID + YOLO AI Parking)
|--------------------------------------------------------------------------
*/

Route::middleware([VerifyRfidApiToken::class, 'throttle:30,1'])->group(function () {
    Route::post('/rfid/scan', [RfidGateController::class, 'scan'])->name('api.rfid.scan');
});

Route::middleware([VerifyRfidApiToken::class, 'throttle:120,1'])->group(function () {
    Route::post('/rfid/heartbeat', [RfidGateController::class, 'heartbeat'])->name('api.rfid.heartbeat');
});

Route::middleware([VerifyRfidApiToken::class, 'throttle:60,1'])->group(function () {
    Route::post('/rfid/enroll', [RfidGateController::class, 'enroll'])->name('api.rfid.enroll');
});

Route::middleware([VerifyAiParkingApiToken::class, 'throttle:180,1'])->group(function () {
    Route::post('/ai-parking/occupancy', [AiParkingController::class, 'occupancy'])->name('api.ai-parking.occupancy');
    Route::post('/ai-parking/events', [AiParkingController::class, 'events'])->name('api.ai-parking.events');
});

Route::middleware([VerifyAiParkingApiToken::class, 'throttle:20,1'])->group(function () {
    Route::post('/ai-parking/plate-lookup', [AiParkingController::class, 'plateLookup'])->name('api.ai-parking.plate-lookup');
});

Route::middleware([
    VerifyVisitorPreRegisterWebhookToken::class,
    'throttle:visitor-pre-register-webhook',
])->group(function () {
    Route::post('/visitor/pre-register/google', [VisitorGoogleFormWebhookController::class, 'store'])
        ->name('api.visitor.pre-register.google');
});
