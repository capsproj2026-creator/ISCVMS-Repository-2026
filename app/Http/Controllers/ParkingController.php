<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/ParkingController.php
| Class    : App\Http\Controllers\ParkingController
| URLs that call this class (open the route file and find the path):
|   GET /admin/parking → index() | name: admin.parking | role: Admin | routes/web.php
|   GET /admin/parking/zone-access → zoneAccess() | name: admin.parking.zone-access | role: Admin | routes/web.php
|   GET /admin/parking/layout → layout() | name: admin.parking.layout | role: Admin | routes/web.php
|   POST /admin/parking/areas → updateAreas() | name: admin.parking.areas.update | role: Admin | routes/web.php
|   POST /admin/parking/areas/store → storeArea() | name: admin.parking.areas.store | role: Admin | routes/web.php
|   POST /admin/parking/areas/{id}/delete → destroyArea() | name: admin.parking.areas.destroy | role: Admin | routes/web.php
|   POST /admin/parking/slots/status → updateSlotStatus() | name: admin.parking.slots.update | role: Admin | routes/web.php
|   POST /admin/parking/slots/store → storeSlots() | name: admin.parking.slots.store | role: Admin | routes/web.php
|   POST /admin/parking/slots/{id}/delete → destroySlot() | name: admin.parking.slots.destroy | role: Admin | routes/web.php
|   GET /guard/parking → index() | name: guard.parking | role: Guard | routes/web.php
| Views or Blade templates this class opens or includes:
|   admin.parking-zone-access  →  resources/views/admin/parking-zone-access.blade.php
|   admin.parking-layout  →  resources/views/admin/parking-layout.blade.php
| Other project classes used by this file:
|   App\Models\ParkingArea  →  app/Models/ParkingArea.php
|   App\Models\ParkingSlot  →  app/Models/ParkingSlot.php
|   App\Services\AiCameraRegistry  →  app/Services/AiCameraRegistry.php
|   App\Services\AiParkingOccupancyService  →  app/Services/AiParkingOccupancyService.php
|   App\Services\ParkingLayoutService  →  app/Services/ParkingLayoutService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\ParkingController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers;

use App\Models\ParkingArea;
use App\Models\ParkingSlot;
use App\Services\AiCameraRegistry;
use App\Services\AiParkingOccupancyService;
use App\Services\ParkingLayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Class: App\Http\Controllers\ParkingController.
 *
 * Parking grids for Admin and Guard, plus zone access and the layout editor.
 * The status on this page is the saved parking record. Cameras update occupancy
 * through AiParkingOccupancyService. This page does not open the camera stream.
 * A zone_id in the address filters the grid. Protected lots may be blocked from delete.
 */
class ParkingController extends Controller
{
    /**
     * Class: App\Http\Controllers\ParkingController.
     *
     * index — Shows the parking grid: Available, Occupied, Reserved, or Maintenance.
     * Lists slots for one zone, or for every zone. A monitored lot also shows the AI snapshot.
     * ?zone_id=3 filters to that parking area. Guard and Admin open different views.
     * The status link polls LiveCameraController. A manual status change does not stop
     * the next camera update from overwriting occupancy.
     *
     * Route: GET /admin/parking (admin.parking), Admin only.
     *
     * Route: GET /guard/parking (guard.parking), Guard only.
     */
    public function index(Request $request, AiParkingOccupancyService $ai): View
    {
        $zoneFilter = $request->query('zone_id', 'All');
        $selectedZone = null;

        $slotsQuery = ParkingSlot::query()
            ->with(['area', 'parkedUser'])
            ->orderBy('area_id')
            ->orderBy('slot_number');

        if ($zoneFilter !== 'All') {
            $zoneId = is_numeric($zoneFilter) ? (int) $zoneFilter : 0;

            if ($zoneId > 0 && ($selectedZone = ParkingArea::query()->find($zoneId))) {
                $slotsQuery->where('area_id', $zoneId);
            } else {
                $zoneFilter = 'All';
            }
        }

        $slots = ParkingSlot::sortNaturally($slotsQuery->get());

        $stats = (object) [
            'total' => $slots->count(),
            'avail' => $slots->where('status', 'Available')->count(),
            'occ' => $slots->where('status', 'Occupied')->count(),
            'res' => $slots->where('status', 'Reserved')->count(),
            'maint' => $slots->where('status', 'Maintenance')->count(),
        ];

        $occupancyRate = $stats->total > 0 ? round(($stats->occ / $stats->total) * 100) : 0;

        $view = str_contains($request->route()->getName(), 'guard.') ? 'guard.parking' : 'admin.parking';
        $statusRoute = str_contains($request->route()->getName(), 'guard.')
            ? 'guard.parking.status'
            : 'admin.parking.status';

        $registry = app(AiCameraRegistry::class);
        $aiAreaIds = $registry->monitoredAreaIds();
        $selectedAreaId = $selectedZone ? (int) $selectedZone->id : 0;

        return view($view, [
            'stats' => $stats,
            'occupancyRate' => $occupancyRate,
            'zones' => ParkingArea::inDisplayOrder(),
            'zoneFilter' => $zoneFilter,
            'selectedZone' => $selectedZone,
            'slots' => $slots,
            'aiSnapshot' => $selectedAreaId > 0 ? $ai->snapshotForArea($selectedAreaId) : null,
            'aiAreaId' => $selectedAreaId > 0 ? $selectedAreaId : $ai->monitoredAreaId(),
            'aiAreaIds' => $aiAreaIds,
            'statusUrl' => route($statusRoute, ['zone_id' => $zoneFilter === 'All' ? null : $zoneFilter]),
        ]);
    }

    /**
     * Class: App\Http\Controllers\ParkingController.
     *
     * zoneAccess — Admin: which roles may use each visible parking
     *
     * zone. Saves via updateAreas(); visible zones need ≥1 allowed role.
     *
     * Route: GET /admin/parking/zone-access.
     */
    public function zoneAccess(): View
    {
        return view('admin.parking-zone-access', [
            'zones' => ParkingArea::inDisplayOrder(),
        ]);
    }

    /**
     * Class: App\Http\Controllers\ParkingController.
     *
     * layout — Admin layout add/remove areas and slots. Deleting areas goes through
     *
     * ParkingLayoutService (respects protected IDs).
     *
     * Route: GET /admin/parking/layout (admin.parking.layout).
     *
     * Used by: web.php, routes/web.php.
     */
    public function layout(Request $request, ParkingLayoutService $layout): View
    {
        $zones = ParkingArea::inDisplayOrder();
        $zoneId = is_numeric($request->query('zone_id')) ? (int) $request->query('zone_id') : 0;
        $selectedZone = $zoneId > 0
            ? $zones->first(fn (ParkingArea $zone) => (int) $zone->id === $zoneId)
            : $zones->first();

        $slots = $selectedZone
            ? ParkingSlot::sortNaturally(
                ParkingSlot::query()
                    ->where('area_id', $selectedZone->id)
                    ->get()
            )
            : collect();

        $occupiedByArea = ParkingSlot::query()
            ->where('status', 'Occupied')
            ->get(['area_id'])
            ->groupBy(fn (ParkingSlot $slot) => (int) $slot->area_id)
            ->map(fn ($group) => $group->count());

        return view('admin.parking-layout', [
            'zones' => $zones,
            'selectedZone' => $selectedZone,
            'slots' => $slots,
            'occupiedByArea' => $occupiedByArea,
            'protectedAreaIds' => $layout->protectedAreaIds(),
            'layoutService' => $layout,
        ]);
    }

    /**
     * Class: App\Http\Controllers\ParkingController.
     *
     * updateAreas — Persist zone visibility + allowed_roles from
     *
     * zone-access form. Rejects visible zones with zero roles (validation errors keyed
     * zone_{id}).
     *
     * Route: POST /admin/parking/areas.
     *
     * Used by: web.php, routes/web.php.
     */
    public function updateAreas(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'visible' => ['nullable', 'array'],
            'visible.*' => ['nullable', 'boolean'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['nullable', 'array'],
            'roles.*.*' => ['in:Student,Staff,Visitor'],
        ]);

        $visible = $validated['visible'] ?? [];
        $roles = $validated['roles'] ?? [];
        $errors = [];

        foreach (ParkingArea::inDisplayOrder() as $area) {
            if (array_key_exists($area->id, $visible) && empty($roles[$area->id] ?? [])) {
                $errors["zone_{$area->id}"] = "Select at least one role for \"{$area->area_name}\" when it is visible.";
            }
        }

        if ($errors !== []) {
            return back()->withInput()->withErrors($errors);
        }

        foreach (ParkingArea::inDisplayOrder() as $area) {
            $areaRoles = array_values(array_unique($roles[$area->id] ?? []));

            $area->update([
                'is_visible' => array_key_exists($area->id, $visible),
                'allowed_roles' => $areaRoles,
            ]);
        }

        return back()->with('success', 'Zone access settings saved.');
    }

    /**
     * Class: App\Http\Controllers\ParkingController.
     *
     * updateSlotStatus — Manual slot status change (grid or AJAX).
     *
     * Clearing to Available/Maintenance/Reserved nulls parked_user_id parked_visitor_id.
     * Occupied is set by gate/AI flows use with care.
     *
     * Route: POST /admin/parking/slots/status.
     *
     * Used by: web.php, routes/web.php.
     */
    public function updateSlotStatus(Request $request): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'slot_id' => ['required', 'integer'],
            'status' => ['required', 'in:Available,Occupied,Reserved,Maintenance'],
        ]);

        $slot = ParkingSlot::query()->findOrFail((int) $validated['slot_id']);
        $status = $validated['status'];

        $payload = ['status' => $status];
        if (in_array($status, ['Available', 'Maintenance', 'Reserved'], true)) {
            $payload['parked_user_id'] = null;
            $payload['parked_visitor_id'] = null;
        }

        $slot->update($payload);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'slot' => [
                    'id' => $slot->id,
                    'slot_number' => $slot->slot_number,
                    'status' => $slot->status,
                ],
            ]);
        }

        return back()->with('success', "Slot {$slot->slot_number} set to {$status}.");
    }

    /**
     * Class: App\Http\Controllers\ParkingController.
     *
     * storeArea — Create ParkingArea + N slots via
     *
     * ParkingLayoutService.
     *
     * Route: POST /admin/parking/areas/store.
     *
     * Used by: web.php, routes/web.php.
     */
    public function storeArea(Request $request, ParkingLayoutService $layout): RedirectResponse
    {
        $validated = $request->validate([
            'area_name' => ['required', 'string', 'max:120'],
            'slot_prefix' => ['required', 'string', 'max:8'],
            'slot_count' => ['required', 'integer', 'min:1', 'max:200'],
            'designation_notes' => ['nullable', 'string', 'max:255'],
            'is_visible' => ['nullable', 'boolean'],
            'allowed_roles' => ['nullable', 'array'],
            'allowed_roles.*' => ['in:Student,Staff,Visitor'],
        ]);

        $area = $layout->createArea([
            'area_name' => $validated['area_name'],
            'slot_prefix' => $validated['slot_prefix'],
            'slot_count' => (int) $validated['slot_count'],
            'designation_notes' => $validated['designation_notes'] ?? null,
            'is_visible' => $request->boolean('is_visible', true),
            'allowed_roles' => $validated['allowed_roles'] ?? ['Student', 'Staff'],
        ]);

        return redirect()
            ->route('admin.parking.layout', ['zone_id' => $area->id])
            ->with('success', "Parking area \"{$area->area_name}\" added with {$area->capacity} space(s).");
    }

    /**
     * Class: App\Http\Controllers\ParkingController.
     *
     * destroyArea — Delete a parking area. Layout service may
     *
     * refuse protected campus catch/flash carefully.
     *
     * Route: POST /admin/parking/areas/{id}/delete.
     *
     * Used by: web.php, routes/web.php.
     */
    public function destroyArea(int $id, ParkingLayoutService $layout): RedirectResponse
    {
        $area = ParkingArea::query()->findOrFail($id);
        $name = $area->area_name;
        $layout->deleteArea($area);

        return redirect()
            ->route('admin.parking.layout')
            ->with('success', "Parking area \"{$name}\" removed.");
    }

    /**
     * Class: App\Http\Controllers\ParkingController.
     *
     * storeSlots — Append slot_count new slots to an existing area.
     *
     * Route: POST /admin/parking/slots/store.
     *
     * Used by: web.php, routes/web.php.
     */
    public function storeSlots(Request $request, ParkingLayoutService $layout): RedirectResponse
    {
        $validated = $request->validate([
            'area_id' => ['required', 'integer'],
            'slot_count' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $area = ParkingArea::query()->findOrFail((int) $validated['area_id']);
        $added = $layout->addSlots($area, (int) $validated['slot_count']);

        return redirect()
            ->route('admin.parking.layout', ['zone_id' => $area->id])
            ->with('success', "Added {$added} parking space(s) to {$area->area_name}.");
    }

    /**
     * Class: App\Http\Controllers\ParkingController.
     *
     * destroySlot — Remove one ParkingSlot; redirects back to
     *
     * that area's layout.
     *
     * Route: POST /admin/parking/slots/{id}/delete.
     *
     * Used by: web.php, routes/web.php.
     */
    public function destroySlot(int $id, ParkingLayoutService $layout): RedirectResponse
    {
        $slot = ParkingSlot::query()->findOrFail($id);
        $label = $slot->slot_number;
        $areaId = $slot->area_id;
        $layout->deleteSlot($slot);

        return redirect()
            ->route('admin.parking.layout', ['zone_id' => $areaId])
            ->with('success', "Parking space {$label} removed.");
    }
}
