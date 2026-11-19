<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Support/VisitorPreRegister.php
| Class    : App\Support\VisitorPreRegister
| Other project classes used by this file:
|   App\Models\Vehicle  →  app/Models/Vehicle.php
|   App\Models\Visitor  →  app/Models/Visitor.php
| Other files that mention this class (6 of 6):
|   app/Http/Controllers/Api/VisitorGoogleFormWebhookController.php
|   app/Http/Controllers/VisitorController.php
|   app/Http/Controllers/VisitorPreRegistrationController.php
|   app/Http/Middleware/VerifyVisitorPreRegisterWebhookToken.php
|   app/Support/VisitorPreRegisterQr.php
|   tests/Feature/VisitorGoogleFormWebhookTest.php
|
|
| How to follow this file
| Class: App\Support\VisitorPreRegister.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Support;

use App\Models\Vehicle;
use App\Models\Visitor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class VisitorPreRegister
{
    /**
     * Class: App\Support\VisitorPreRegister.
     *
     * usesGoogleForm — Uses Google Form.
     *
     * Used by: VisitorController.php, VisitorPreRegistrationController.php.
     */
    public static function usesGoogleForm(): bool
    {
        return filled(self::googleFormUrl());
    }

    /**
     * Class: App\Support\VisitorPreRegister.
     *
     * googleFormUrl — Google Form Url.
     *
     * Used by: VisitorPreRegistrationController.php.
     */
    public static function googleFormUrl(): ?string
    {
        $url = trim((string) config('services.visitor_pre_register.google_form_url', ''));

        return $url !== '' ? $url : null;
    }

    /**
     * Class: App\Support\VisitorPreRegister.
     *
     * preRegisterUrl — Public entry URL for QR codes andvisitor/pre-register.
     * andvisitor/pre-register.
     *
     * When. VISITOR_PRE_REGISTER_GOOGLE_FORM_URL is set, that Google Form is used. Otherwise the
     * built-in Laravel form is used.
     */
    public static function preRegisterUrl(): string
    {
        return self::googleFormUrl() ?? route('visitor.pre-register');
    }

    /**
     * Class: App\Support\VisitorPreRegister.
     *
     * webhookToken — Webhook Token.
     *
     * Used by: VerifyVisitorPreRegisterWebhookToken.php.
     */
    public static function webhookToken(): string
    {
        return trim((string) config('services.visitor_pre_register.webhook_token', ''));
    }

    /**
     * Class: App\Support\VisitorPreRegister.
     *
     * validationRules — VisitorPreRegistrationController.php.
     *
     * Used by: VisitorGoogleFormWebhookController.php, VisitorPreRegistrationController.php.
     */
    public static function validationRules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'contact_number' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'purpose' => ['required', 'string', 'max:255'],
            'office_to_visit' => ['required', 'string', 'max:255'],
            'expected_exit_at' => ['required', 'date', 'after:now'],
            'plate_number' => ['required', 'string', 'max:20'],
            'vehicle_id' => ['nullable', 'integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value === null || $value === '') {
                    return;
                }

                $exists = Vehicle::query()->where('id', (int) $value)->exists();
                if (! $exists) {
                    $fail('The selected vehicle type is invalid.');
                }
            }],
            'vehicle_name' => ['nullable', 'string', 'max:80'],
            'vehicle_color' => ['required', 'string', 'max:40'],
        ];
    }

    /**
     * Class: App\Support\VisitorPreRegister.
     *
     * resolveVehicleId — Finds the vehicle id.
     *
     */
    public static function resolveVehicleId(array $validated): int
    {
        if (filled($validated['vehicle_id'] ?? null)) {
            return (int) $validated['vehicle_id'];
        }

        $name = trim((string) ($validated['vehicle_name'] ?? ''));
        if ($name === '') {
            throw ValidationException::withMessages([
                'vehicle_id' => 'Provide vehicle_id or vehicle_name.',
            ]);
        }

        $vehicle = Vehicle::query()
            ->where('vehicle_name', $name)
            ->first();

        if (! $vehicle) {
            throw ValidationException::withMessages([
                'vehicle_name' => 'Unknown vehicle type: '.$name,
            ]);
        }

        return (int) $vehicle->id;
    }

    /**
     * Class: App\Support\VisitorPreRegister.
     *
     * payloadForService — VisitorPreRegistrationController.php.
     *
     * Used by: VisitorGoogleFormWebhookController.php, VisitorPreRegistrationController.php.
     */
    public static function payloadForService(array $validated): array
    {
        $payload = $validated;
        $payload['vehicle_id'] = self::resolveVehicleId($validated);
        unset($payload['vehicle_name']);

        return $payload;
    }

    /**
     * Class: App\Support\VisitorPreRegister.
     *
     * signedSuccessUrl — Signed Success Url.
     *
     * Used by: VisitorGoogleFormWebhookController.php.
     */
    public static function signedSuccessUrl(int $visitorId): string
    {
        return URL::temporarySignedRoute(
            'visitor.pre-register.success',
            now()->addHours(48),
            ['visitor' => $visitorId]
        );
    }

    /**
     * Class: App\Support\VisitorPreRegister.
     *
     * confirmationCodeFromSignedRequest — Handles
     * confirmation code from signed request.
     */
    public static function confirmationCodeFromSignedRequest(Request $request): ?string
    {
        return self::visitorFromSignedRequest($request)?->confirmation_code;
    }

    /**
     * Class: App\Support\VisitorPreRegister.
     *
     * visitorFromSignedRequest — Visitor From Signed Request.
     * signed request.
     *
     * Used by: VisitorPreRegistrationController.php.
     */
    public static function visitorFromSignedRequest(Request $request): ?Visitor
    {
        if (! $request->hasValidSignature()) {
            return null;
        }

        $visitorId = $request->integer('visitor');
        if ($visitorId <= 0) {
            return null;
        }

        $visitor = Visitor::query()->with('vehicleType')->find($visitorId);
        $code = $visitor?->confirmation_code;

        if (! is_string($code) || $code === '') {
            return null;
        }

        return $visitor;
    }
}
