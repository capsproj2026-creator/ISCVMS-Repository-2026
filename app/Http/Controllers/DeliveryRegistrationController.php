<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/DeliveryRegistrationController.php
| Class    : App\Http\Controllers\DeliveryRegistrationController
| URLs that call this class (open the route file and find the path):
|   GET /delivery → show() | name: delivery.show | routes/web.php
|   POST /delivery → store() | name: delivery.store | routes/web.php
|   POST /delivery/return → returning() | name: delivery.returning | routes/web.php
|   POST /delivery/lookup → lookup() | name: delivery.lookup | routes/web.php
|   GET /delivery/success → success() | name: delivery.success | routes/web.php
| Views or Blade templates this class opens or includes:
|   visitors.delivery  →  resources/views/visitors/delivery.blade.php
|   visitors.delivery-success  →  resources/views/visitors/delivery-success.blade.php
| Other project classes used by this file:
|   App\Models\Visitor  →  app/Models/Visitor.php
|   App\Services\VisitorService  →  app/Services/VisitorService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\DeliveryRegistrationController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers;

use App\Models\Visitor;
use App\Services\VisitorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryRegistrationController extends Controller
{
    /**
     * Class: App\Http\Controllers\DeliveryRegistrationController.
     *
     * show — Opens the delivery page.
     *
     * Route: GET /delivery (delivery.show).
     */
    public function show(): View
    {
        return view('visitors.delivery', [
            'companies' => ['Grab', 'Foodpanda', 'Lalamove', 'Other'],
        ]);
    }

    /**
     * Class: App\Http\Controllers\DeliveryRegistrationController.
     *
     * store — Saves what was submitted on the form. submitted on the form.
     *
     * Route: POST /delivery (delivery.store).
     */
    public function store(Request $request, VisitorService $visitors): RedirectResponse
    {
        if (filled($request->input('website'))) {
            abort(422, 'Invalid submission.');
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'contact_number' => ['required', 'string', 'max:40'],
            'company' => ['required', 'string', 'in:Grab,Foodpanda,Lalamove,Other'],
            'company_other' => ['nullable', 'required_if:company,Other', 'string', 'max:80'],
            'plate_number' => ['required', 'string', 'max:20'],
            'recipient' => ['required', 'string', 'max:255'],
        ]);

        $company = $validated['company'] === 'Other'
            ? trim((string) $validated['company_other'])
            : $validated['company'];

        $visitor = $visitors->registerDelivery([
            'full_name' => $validated['full_name'],
            'contact_number' => $validated['contact_number'],
            'company' => $company,
            'plate_number' => $validated['plate_number'],
            'recipient' => $validated['recipient'],
        ]);

        return $this->toSuccess($visitor);
    }

    /**
     * Class: App\Http\Controllers\DeliveryRegistrationController.
     *
     * returning — Saves the delivery return form.
     *
     * Used by: web.php.
     *
     * Route: POST /delivery/return (delivery.returning).
     */
    public function returning(Request $request, VisitorService $visitors): RedirectResponse
    {
        $validated = $request->validate([
            'plate_number' => ['required', 'string', 'max:20'],
        ]);

        $visitor = $visitors->checkInReturningDelivery($validated['plate_number']);

        return $this->toSuccess($visitor);
    }

    /**
     * Class: App\Http\Controllers\DeliveryRegistrationController.
     *
     * lookup — Looks up the this.
     *
     * Route: POST /delivery/lookup (delivery.lookup).
     */
    public function lookup(Request $request, VisitorService $visitors): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:120'],
        ]);

        $profile = $visitors->previousDeliveryProfile($validated['full_name']);
        if (! $profile) {
            return response()->json([
                'ok' => false,
                'message' => 'No earlier delivery was found for that name.',
            ], 404);
        }

        return response()->json(['ok' => true] + $profile);
    }

    /**
     * Class: App\Http\Controllers\DeliveryRegistrationController.
     *
     * success — Loads the delivery success data.
     *
     * Route: GET /delivery/success (delivery.success).
     */
    public function success(Request $request): View|RedirectResponse
    {
        $visitorId = session('delivery_visitor_id');
        $code = session('delivery_code');

        if (! is_numeric($visitorId) || ! is_string($code) || $code === '') {
            return redirect()->route('delivery.show');
        }

        $visitor = Visitor::query()->find((int) $visitorId);
        if (! $visitor || (string) $visitor->confirmation_code !== $code || ! $visitor->isDelivery()) {
            return redirect()->route('delivery.show');
        }

        return view('visitors.delivery-success', [
            'visitor' => $visitor,
        ]);
    }

    /**
     * Class: App\Http\Controllers\DeliveryRegistrationController.
     *
     * toSuccess — To Success.
     */
    private function toSuccess(Visitor $visitor): RedirectResponse
    {
        return redirect()
            ->route('delivery.success')
            ->with('delivery_visitor_id', $visitor->id)
            ->with('delivery_code', $visitor->confirmation_code);
    }
}
