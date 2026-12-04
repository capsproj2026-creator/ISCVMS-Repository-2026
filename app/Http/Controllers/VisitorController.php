<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/VisitorController.php
| Class    : App\Http\Controllers\VisitorController
| URLs that call this class (open the route file and find the path):
|   GET /admin/visitors → active() | name: admin.visitors.active | role: Admin | routes/web.php
|   GET /admin/visitors/live → live() | name: admin.visitors.live | role: Admin | routes/web.php
|   GET /admin/visitors/history → history() | name: admin.visitors.history | role: Admin | routes/web.php
|   GET /guard/visitors/register → register() | name: guard.visitors.register | role: Guard | routes/web.php
|   GET /guard/visitors/latest-unregistered → latestUnregistered() | name: guard.visitors.latest-unregistered | role: Guard | routes/web.php
|   POST /guard/visitors → store() | name: guard.visitors.store | role: Guard | routes/web.php
|   POST /guard/visitors/delivery-return → checkInDelivery() | name: guard.visitors.delivery-return | role: Guard | routes/web.php
|   GET /guard/visitors → active() | name: guard.visitors.active | role: Guard | routes/web.php
|   GET /guard/visitors/live → live() | name: guard.visitors.live | role: Guard | routes/web.php
|   GET /guard/visitors/history → history() | name: guard.visitors.history | role: Guard | routes/web.php
|   PATCH /guard/visitors/{id} → update() | name: guard.visitors.update | role: Guard | routes/web.php
|   POST /guard/visitors/{id}/assign-rfid → assignRfid() | name: guard.visitors.assign-rfid | role: Guard | routes/web.php
|   POST /guard/visitors/{id}/return-rfid → returnRfid() | name: guard.visitors.return-rfid | role: Guard | routes/web.php
|   POST /guard/visitors/{id}/mark-exited → markExited() | name: guard.visitors.mark-exited | role: Guard | routes/web.php
| Views or Blade templates this class opens or includes:
|   visitors.register  →  resources/views/visitors/register.blade.php
|   visitors.active  →  resources/views/visitors/active.blade.php
|   visitors.history  →  resources/views/visitors/history.blade.php
| Other project classes used by this file:
|   App\Models\Vehicle  →  app/Models/Vehicle.php
|   App\Models\Visitor  →  app/Models/Visitor.php
|   App\Services\RfidAccessService  →  app/Services/RfidAccessService.php
|   App\Services\VisitorService  →  app/Services/VisitorService.php
|   App\Support\VisitorPreRegister  →  app/Support/VisitorPreRegister.php
|   App\Support\VisitorPreRegisterQr  →  app/Support/VisitorPreRegisterQr.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\VisitorController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\Visitor;
use App\Services\RfidAccessService;
use App\Services\VisitorService;
use App\Support\VisitorPreRegister;
use App\Support\VisitorPreRegisterQr;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class VisitorController extends Controller
{
    /**
     * Class: App\Http\Controllers\VisitorController.
     *
     * register — Loads the visitors register data.
     *
     * Route: GET /guard/visitors/register (guard.visitors.register), Guard only.
     */
    public function register(Request $request): View
    {
        $preRegisterUrl = VisitorPreRegisterQr::preRegisterUrl();
        $deliveryUrl = route('delivery.show');

        return view('visitors.register', [
            'vehicles' => Vehicle::query()->orderBy('id')->get(),
            'routePrefix' => $this->routePrefix($request),
            'preRegisterUrl' => $preRegisterUrl,
            'preRegisterUsesGoogleForm' => VisitorPreRegister::usesGoogleForm(),
            'preRegisterQrUrl' => route('visitor.pre-register.qr'),
            'preRegisterQrSvg' => VisitorPreRegisterQr::svg($preRegisterUrl, 320),
            'deliveryUrl' => $deliveryUrl,
            'deliveryQrSvg' => VisitorPreRegisterQr::svg($deliveryUrl, 320),
            'latestUnregisteredUrl' => route($this->routePrefix($request).'.visitors.latest-unregistered'),
        ]);
    }

    /**
     * Class: App\Http\Controllers\VisitorController.
     *
     * latestUnregistered — Latest Unregistered. unregistered.
     *
     * Route: GET /guard/visitors/latest-unregistered (guard.visitors.latest-unregistered), Guard
     * only.
     */
    public function latestUnregistered(Request $request, RfidAccessService $rfid): JsonResponse
    {
        return response()->json($rfid->latestEnrollmentTap($request));
    }

    /**
     * Class: App\Http\Controllers\VisitorController.
     *
     * store — Saves what was submitted on the form.
     *
     * Route: POST /guard/visitors (guard.visitors.store), Guard only.
     */
    public function store(Request $request, VisitorService $visitors): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'contact_number' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:120'],
            'purpose' => ['required', 'string', 'max:255'],
            'office_to_visit' => ['required', 'string', 'max:255'],
            'expected_exit_at' => ['required', 'date', 'after:now'],
            'plate_number' => ['required', 'string', 'max:20'],
            'vehicle_id' => ['required', 'integer'],
            'vehicle_color' => ['required', 'string', 'max:40'],
            'rfid_uid' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'email.required' => 'Email is required for visitor registration.',
            'email.email' => 'Please enter a valid email address.',
        ]);

        $visitor = $visitors->register($validated, $request->user());

        return redirect()
            ->route($this->routePrefix($request).'.visitors.active')
            ->with('success', "Visitor {$visitor->displayName()} registered".($visitor->rfid_uid ? ' with temporary RFID.' : '.'));
    }

    /**
     * Class: App\Http\Controllers\VisitorController.
     *
     * active — Loads the visitors data.
     *
     * Used by: web.php.
     *
     * Route: GET /admin/visitors (admin.visitors.active), Admin only.
     *
     * Route: GET /guard/visitors (guard.visitors.active), Guard only.
     */
    public function active(Request $request, VisitorService $visitors): View
    {
        $visitors->expireOverdue();
        $status = $request->query('status');
        $search = $request->query('search');
        $view = (string) $request->query('view', 'all');
        if (! in_array($view, ['all', 'qr', 'delivery', 'campus', 'overdue'], true)) {
            $view = 'all';
        }
        $routePrefix = $this->routePrefix($request);
        $canManage = $routePrefix === 'guard';

        $list = $this->visibleVisitors($visitors, $search, is_string($status) ? $status : null, $view);
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 10;
        $items = $list->slice(($page - 1) * $perPage, $perPage)->values();
        $paginator = new LengthAwarePaginator(
            $items,
            $list->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('visitors.active', [
            'visitors' => $paginator,
            'statusFilter' => is_string($status) ? $status : 'All',
            'search' => is_string($search) ? $search : '',
            'viewFilter' => $view,
            'routePrefix' => $routePrefix,
            'canManage' => $canManage,
            'pageTitle' => 'Visitors',
            'pageSubtitle' => 'QR signups waiting at the gate, visitors on campus, and overdue visits',
        ]);
    }

    /**
     * Class: App\Http\Controllers\VisitorController.
     *
     * live — Loads the visitors live data.
     *
     * Used by: web.php.
     *
     * Route: GET /admin/visitors/live (admin.visitors.live), Admin only.
     *
     * Route: GET /guard/visitors/live (guard.visitors.live), Guard only.
     */
    public function live(Request $request, VisitorService $visitors): JsonResponse
    {
        $visitors->expireOverdue();
        $status = $request->query('status');
        $search = $request->query('search');
        $view = (string) $request->query('view', 'all');
        if (! in_array($view, ['all', 'qr', 'delivery', 'campus', 'overdue'], true)) {
            $view = 'all';
        }

        $list = $this->visibleVisitors($visitors, $search, is_string($status) ? $status : null, $view);
        $signature = $list->map(function (Visitor $visitor): string {
            return implode('|', [
                $visitor->id,
                $visitor->status,
                $visitor->rfid_uid,
                $visitor->confirmation_code,
                $visitor->displayName(),
                $visitor->updated_at?->getTimestamp(),
            ]);
        })->implode(';');

        return response()->json([
            'signature' => sha1($signature),
            'count' => $list->count(),
        ]);
    }

    /**
     * Class: App\Http\Controllers\VisitorController.
     *
     * visibleVisitors — Visible Visitors.
     */
    private function visibleVisitors(VisitorService $visitors, mixed $search, ?string $status, string $view): Collection
    {
        return $visitors->activeVisitors(is_string($search) ? $search : null, $status)
            ->filter(function (Visitor $visitor) use ($view): bool {
                return match ($view) {
                    'qr' => $visitor->isSelfPreRegistered(),
                    'delivery' => $visitor->isDelivery(),
                    'campus' => in_array((string) $visitor->status, [Visitor::STATUS_INSIDE, Visitor::STATUS_OUTSIDE], true),
                    'overdue' => (string) $visitor->status === Visitor::STATUS_EXPIRED,
                    default => true,
                };
            })
            ->sortBy(function (Visitor $visitor): string {
                $statusRank = match ((string) $visitor->status) {
                    Visitor::STATUS_WAITING => 0,
                    Visitor::STATUS_INSIDE => 1,
                    Visitor::STATUS_OUTSIDE => 2,
                    Visitor::STATUS_EXPIRED => 3,
                    default => 4,
                };
                $sourceRank = $visitor->isSelfPreRegistered() ? 0 : 1;

                return sprintf('%d-%d-%010d', $statusRank, $sourceRank, 9999999999 - (int) $visitor->id);
            })
            ->values();
    }

    /**
     * Class: App\Http\Controllers\VisitorController.
     *
     * history — Loads the visitors history data.
     *
     * Used by: web.php.
     *
     * Route: GET /admin/visitors/history (admin.visitors.history), Admin only.
     *
     * Route: GET /guard/visitors/history (guard.visitors.history), Guard only.
     */
    public function history(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $from = trim((string) $request->query('from', ''));
        $to = trim((string) $request->query('to', ''));

        $query = Visitor::query()
            ->with(['vehicleType', 'rfidCard'])
            ->where('status', Visitor::STATUS_COMPLETED)
            ->orderByDesc('time_out')
            ->orderByDesc('id');

        $all = $query->get();

        if ($from !== '' || $to !== '') {
            $all = $all->filter(function (Visitor $visitor) use ($from, $to) {
                $day = optional($visitor->time_out ?? $visitor->time_in)->toDateString();
                if ($day === null) {
                    return false;
                }
                if ($from !== '' && $day < $from) {
                    return false;
                }
                if ($to !== '' && $day > $to) {
                    return false;
                }

                return true;
            })->values();
        }

        if ($search !== '') {
            $q = strtolower($search);
            $all = $all->filter(function (Visitor $v) use ($q) {
                $blob = strtolower(implode(' ', array_filter([
                    $v->displayName(),
                    $v->first_name ?? null,
                    $v->last_name ?? null,
                    $v->middle_name ?? null,
                    $v->plate_number,
                    $v->rfid_uid,
                    $v->purpose,
                    $v->office_to_visit,
                    $v->contact_number ?? null,
                    $v->confirmation_code ?? null,
                ])));

                return str_contains($blob, $q);
            })->values();
        }

        $page = max(1, (int) $request->query('page', 1));
        $perPage = 10;
        $total = $all->count();
        $items = $all->slice(($page - 1) * $perPage, $perPage)->values();
        $today = now()->toDateString();
        $todayCount = $all->filter(
            fn (Visitor $visitor) => optional($visitor->time_out ?? $visitor->time_in)->toDateString() === $today
        )->count();
        $deliveryCount = $all->filter(fn (Visitor $visitor) => $visitor->isDelivery())->count();
        $qrCount = $all->filter(fn (Visitor $visitor) => $visitor->isSelfPreRegistered())->count();

        return view('visitors.history', [
            'visitors' => $items,
            'search' => $search,
            'from' => $from,
            'to' => $to,
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'todayCount' => $todayCount,
            'deliveryCount' => $deliveryCount,
            'qrCount' => $qrCount,
            'lastPage' => max(1, (int) ceil($total / $perPage)),
            'routePrefix' => $this->routePrefix($request),
            'hasFilters' => $search !== '' || $from !== '' || $to !== '',
        ]);
    }

    /**
     * Class: App\Http\Controllers\VisitorController.
     *
     * update — Saves edits from the form.
     *
     * Route: PATCH /guard/visitors/{id} (guard.visitors.update), Guard only.
     */
    public function update(Request $request, int $id, VisitorService $visitors): RedirectResponse
    {
        $visitor = Visitor::query()->findOrFail($id);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'contact_number' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'purpose' => ['required', 'string', 'max:255'],
            'office_to_visit' => ['required', 'string', 'max:255'],
            'expected_exit_at' => ['required', 'date'],
            'plate_number' => ['required', 'string', 'max:20'],
            'vehicle_id' => ['required', 'integer'],
            'vehicle_color' => ['required', 'string', 'max:40'],
        ]);

        $visitors->update($visitor, $validated);

        return back()->with('success', 'Visitor details updated.');
    }

    /**
     * Class: App\Http\Controllers\VisitorController.
     *
     * assignRfid — Assigns the rfid.
     *
     * Route: POST /guard/visitors/{id}/assign-rfid (guard.visitors.assign-rfid), Guard only.
     */
    public function assignRfid(Request $request, int $id, VisitorService $visitors): RedirectResponse
    {
        $visitor = Visitor::query()->findOrFail($id);

        $validated = $request->validate([
            'rfid_uid' => ['required', 'string', 'max:64'],
        ]);

        $visitors->assignRfid($visitor, $validated['rfid_uid'], $request->user());

        return back()->with('success', 'Temporary RFID assigned.');
    }

    /**
     * Class: App\Http\Controllers\VisitorController.
     *
     * returnRfid — Saves the visitors return rfid form.
     *
     * Route: POST /guard/visitors/{id}/return-rfid (guard.visitors.return-rfid), Guard only.
     */
    public function returnRfid(Request $request, int $id, VisitorService $visitors): RedirectResponse
    {
        $visitor = Visitor::query()->findOrFail($id);
        $visitors->returnRfid($visitor, markCompleted: $visitor->status !== Visitor::STATUS_COMPLETED);

        return back()->with('success', 'Temporary RFID returned.');
    }

    /**
     * Class: App\Http\Controllers\VisitorController.
     *
     * checkInDelivery — Saves the visitors delivery return form.
     *
     * Used by: web.php.
     *
     * Route: POST /guard/visitors/delivery-return (guard.visitors.delivery-return), Guard only.
     */
    public function checkInDelivery(Request $request, VisitorService $visitors): RedirectResponse
    {
        $validated = $request->validate([
            'plate_number' => ['required', 'string', 'max:20'],
        ]);

        $visitor = $visitors->checkInReturningDelivery($validated['plate_number']);

        return redirect()
            ->route($this->routePrefix($request).'.visitors.active', ['view' => 'delivery'])
            ->with('success', "{$visitor->displayName()} is waiting at the gate. Plate {$visitor->plate_number}.");
    }

    /**
     * Class: App\Http\Controllers\VisitorController.
     *
     * markExited — Marks the exited.
     *
     * Used by: web.php.
     *
     * Route: POST /guard/visitors/{id}/mark-exited (guard.visitors.mark-exited), Guard only.
     */
    public function markExited(Request $request, int $id, VisitorService $visitors): RedirectResponse
    {
        $visitor = Visitor::query()->findOrFail($id);

        if ($visitor->status === Visitor::STATUS_COMPLETED) {
            return back()->with('error', 'This visitor has already been marked as exited.');
        }

        $visitors->completeOnExit($visitor);

        return back()->with('success', "Visitor {$visitor->displayName()} marked as exited. Visit moved to history.");
    }

    /**
     * Class: App\Http\Controllers\VisitorController.
     *
     * routePrefix — Route Prefix.
     */
    private function routePrefix(Request $request): string
    {
        $name = (string) $request->route()?->getName();

        return str_starts_with($name, 'guard.') ? 'guard' : 'admin';
    }
}
