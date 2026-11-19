<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/VisitorPreRegistrationController.php
| Class    : App\Http\Controllers\VisitorPreRegistrationController
| URLs that call this class (open the route file and find the path):
|   GET /visitor/pre-register → show() | name: visitor.pre-register | routes/web.php
|   POST /visitor/pre-register → store() | name: visitor.pre-register.store | routes/web.php
|   GET /visitor/pre-register/success → success() | name: visitor.pre-register.success | routes/web.php
|   GET /visitor/pre-register/qr → qr() | name: visitor.pre-register.qr | role: Admin,Guard | routes/web.php
| Views or Blade templates this class opens or includes:
|   visitors.pre-register  →  resources/views/visitors/pre-register.blade.php
|   visitors.pre-register-success  →  resources/views/visitors/pre-register-success.blade.php
| Other project classes used by this file:
|   App\Models\Vehicle  →  app/Models/Vehicle.php
|   App\Services\VisitorService  →  app/Services/VisitorService.php
|   App\Support\VisitorPreRegister  →  app/Support/VisitorPreRegister.php
|   App\Support\VisitorPreRegisterQr  →  app/Support/VisitorPreRegisterQr.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\VisitorPreRegistrationController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Services\VisitorService;
use App\Support\VisitorPreRegister;
use App\Support\VisitorPreRegisterQr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class VisitorPreRegistrationController extends Controller
{
    /**
     * Class: App\Http\Controllers\VisitorPreRegistrationController.
     *
     * show — Opens the visitor pre register page.
     *
     * Route: GET /visitor/pre-register (visitor.pre-register).
     */
    public function show(): View|RedirectResponse
    {
        // Prefer the configured Google Form when present (QR + this route).
        // After submit, Apps Script hits the webhook and emails the signed
        // success page (name + reference code) for the guard to verify.
        if (VisitorPreRegister::usesGoogleForm()) {
            return redirect()->away(VisitorPreRegister::googleFormUrl());
        }

        return view('visitors.pre-register', [
            'vehicles' => Vehicle::query()->orderBy('id')->get(),
        ]);
    }

    /**
     * Class: App\Http\Controllers\VisitorPreRegistrationController.
     *
     * store — Saves what was submitted on the form. submitted on the form.
     *
     * Route: POST /visitor/pre-register (visitor.pre-register.store).
     */
    public function store(Request $request, VisitorService $visitors): RedirectResponse
    {
        if (filled($request->input('website'))) {
            abort(422, 'Invalid submission.');
        }

        $rules = VisitorPreRegister::validationRules();
        $rules['email'] = ['required', 'email', 'max:120'];
        $validated = $request->validate($rules);
        $payload = VisitorPreRegister::payloadForService($validated);

        $visitor = $visitors->preRegister($payload);

        return redirect()
            ->route('visitor.pre-register.success')
            ->with('pre_register_visitor_id', $visitor->id)
            ->with('pre_register_code', $visitor->confirmation_code);
    }

    /**
     * Class: App\Http\Controllers\VisitorPreRegistrationController.
     *
     * success — Loads the visitor pre register success data.
     *
     * Route: GET /visitor/pre-register/success (visitor.pre-register.success).
     */
    public function success(Request $request): View|RedirectResponse
    {
        $visitor = VisitorPreRegister::visitorFromSignedRequest($request);

        if (! $visitor) {
            $code = session('pre_register_code');
            $visitorId = session('pre_register_visitor_id');

            if (! is_string($code) || $code === '' || ! is_numeric($visitorId)) {
                return redirect()->route('visitor.pre-register');
            }

            $visitor = \App\Models\Visitor::query()
                ->with('vehicleType')
                ->find((int) $visitorId);

            if (! $visitor || (string) $visitor->confirmation_code !== $code) {
                return redirect()->route('visitor.pre-register');
            }
        } else {
            $visitor->loadMissing('vehicleType');
        }

        return view('visitors.pre-register-success', [
            'visitor' => $visitor,
            'confirmationCode' => $visitor->confirmation_code,
        ]);
    }

    /**
     * Class: App\Http\Controllers\VisitorPreRegistrationController.
     *
     * qr — Loads the visitor pre register qr data.
     *
     * Used by: web.php.
     *
     * Route: GET /visitor/pre-register/qr (visitor.pre-register.qr), Admin,Guard only.
     */
    public function qr(Request $request): Response
    {
        $url = VisitorPreRegisterQr::preRegisterUrl();
        $svg = VisitorPreRegisterQr::svg($url, 320);

        $disposition = $request->boolean('download')
            ? 'attachment; filename="visitor-pre-register-qr.svg"'
            : 'inline';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => $disposition,
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
