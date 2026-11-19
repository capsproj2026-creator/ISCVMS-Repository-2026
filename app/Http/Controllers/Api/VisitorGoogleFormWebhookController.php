<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Api/VisitorGoogleFormWebhookController.php
| Class    : App\Http\Controllers\Api\VisitorGoogleFormWebhookController
| URLs that call this class (open the route file and find the path):
|   POST /api/visitor/pre-register/google → store() | name: api.visitor.pre-register.google | routes/api.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Services\VisitorService  →  app/Services/VisitorService.php
|   App\Support\VisitorPreRegister  →  app/Support/VisitorPreRegister.php
| Other files that mention this class (2 of 2):
|   routes/api.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Api\VisitorGoogleFormWebhookController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\VisitorService;
use App\Support\VisitorPreRegister;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class VisitorGoogleFormWebhookController extends Controller
{
    /**
     * Class: App\Http\Controllers\Api\VisitorGoogleFormWebhookController.
     *
     * store — Saves what was submitted on the form. submitted on the form.
     *
     * Route: POST /api/visitor/pre-register/google (api.visitor.pre-register.google).
     */
    public function store(Request $request, VisitorService $visitors): JsonResponse
    {
        $validator = Validator::make($request->all(), VisitorPreRegister::validationRules());

        $validator->after(function ($validator) use ($request): void {
            $vehicleId = $request->input('vehicle_id');
            $vehicleName = trim((string) $request->input('vehicle_name', ''));

            if (! filled($vehicleId) && $vehicleName === '') {
                $validator->errors()->add('vehicle_id', 'Provide vehicle_id or vehicle_name.');
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $validated = $validator->validated();
        $payload = VisitorPreRegister::payloadForService($validated);

        $visitor = $visitors->preRegister($payload);

        return response()->json([
            'ok' => true,
            'visitor_id' => $visitor->id,
            'confirmation_code' => $visitor->confirmation_code,
            'success_url' => VisitorPreRegister::signedSuccessUrl((int) $visitor->id),
        ]);
    }
}
