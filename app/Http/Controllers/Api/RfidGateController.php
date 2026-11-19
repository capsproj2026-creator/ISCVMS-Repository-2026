<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Api/RfidGateController.php
| Class    : App\Http\Controllers\Api\RfidGateController
| URLs that call this class (open the route file and find the path):
|   POST /api/rfid/scan → scan() | name: api.rfid.scan | routes/api.php
|   POST /api/rfid/heartbeat → heartbeat() | name: api.rfid.heartbeat | routes/api.php
|   POST /api/rfid/enroll → enroll() | name: api.rfid.enroll | routes/api.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Services\GateHardwareService  →  app/Services/GateHardwareService.php
|   App\Services\RfidAccessService  →  app/Services/RfidAccessService.php
| Other files that mention this class (2 of 2):
|   routes/api.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Api\RfidGateController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GateHardwareService;
use App\Services\RfidAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RfidGateController extends Controller
{
    /**
     * Class: App\Http\Controllers\Api\RfidGateController.
     *
     * scan — ESP32.
     *
     * RFID gate endpoint. Body: { "uid": "...", "gate_id": "GATE-IN-1", "direction":
     * "Entry"|"Exit" } Header: X-RFID-TOKEN: <RFID_API_TOKEN>.
     *
     * Route: POST /api/rfid/scan (api.rfid.scan).
     */
    public function scan(Request $request, RfidAccessService $rfid): JsonResponse
    {
        $validated = $request->validate([
            'uid' => ['required', 'string', 'min:4', 'max:64'],
            'gate_id' => ['required', 'string', 'max:64'],
            'direction' => ['required', 'string', 'in:Entry,Exit,entry,exit,ENTRY,EXIT'],
        ]);

        $result = $rfid->process(
            $validated['uid'],
            $validated['gate_id'],
            $validated['direction']
        );

        $httpStatus = $result['granted'] ? 200 : 403;

        if ($result['code'] === 'card_not_registered') {
            $httpStatus = 404;
        }

        if (in_array($result['code'], ['already_inside', 'already_outside'], true)) {
            $httpStatus = 409;
        }

        return response()->json($result, $httpStatus);
    }

    /**
     * Class: App\Http\Controllers\Api\RfidGateController.
     *
     * enroll — Desk UID reader. Saves the card number for RFID assignment only. Does not open a
     *
     * gate, write an access log, or update the live gate monitor. Body: { "uid": "A1B2C3D4" }
     * Header: X-RFID-TOKEN: <RFID_API_TOKEN>.
     *
     * Route: POST /api/rfid/enroll (api.rfid.enroll).
     *
     * Used by: api.php.
     */
    public function enroll(Request $request, RfidAccessService $rfid): JsonResponse
    {
        $validated = $request->validate([
            'uid' => ['required', 'string', 'min:4', 'max:64'],
        ]);

        $result = $rfid->rememberEnrollmentTap($validated['uid']);
        $status = ($result['ok'] ?? false) ? 200 : 422;

        return response()->json($result, $status);
    }

    /**
     * Class: App\Http\Controllers\Api\RfidGateController.
     *
     * heartbeat — ESP32 keepalive + consume a pending emergency-open command. Body: { "gate_id":
     *
     * "GATE-IN-1" }.
     *
     * Route: POST /api/rfid/heartbeat (api.rfid.heartbeat).
     */
    public function heartbeat(Request $request, GateHardwareService $hardware): JsonResponse
    {
        $validated = $request->validate([
            'gate_id' => ['required', 'string', 'max:64'],
        ]);

        $result = $hardware->heartbeat($validated['gate_id']);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }
}
