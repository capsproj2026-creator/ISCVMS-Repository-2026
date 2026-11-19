<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/User/ParkingController.php
| Class    : App\Http\Controllers\User\ParkingController
| URLs that call this class (open the route file and find the path):
|   GET /user/parking → index() | name: user.parking | role: Student,Staff | routes/web.php
|   GET /user/parking/status → status() | name: user.parking.status | role: Student,Staff | routes/web.php
| Views or Blade templates this class opens or includes:
|   user.parking  →  resources/views/user/parking.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\ParkingArea  →  app/Models/ParkingArea.php
|   App\Models\ParkingSlot  →  app/Models/ParkingSlot.php
|   App\Services\AiCameraRegistry  →  app/Services/AiCameraRegistry.php
|   App\Services\AiParkingOccupancyService  →  app/Services/AiParkingOccupancyService.php
|   App\Services\DashboardStatsService  →  app/Services/DashboardStatsService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\User\ParkingController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ParkingArea;
use App\Models\ParkingSlot;
use App\Services\AiCameraRegistry;
use App\Services\AiParkingOccupancyService;
use App\Services\DashboardStatsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ParkingController extends Controller
{
    /**
     * Class: App\Http\Controllers\User\ParkingController.
     *
     * index — Opens the parking page.
     *
     * Route: GET /user/parking (user.parking), Student,Staff only.
     */
    public function index(DashboardStatsService $stats, AiParkingOccupancyService $ai): View
    {
        $user = Auth::user();
        $userStats = $stats->userStats($user);
        $roleName = $user->roleName();

        $zoneStats = ParkingArea::inDisplayOrder()
            ->filter(fn (ParkingArea $area) => in_array($roleName, $area->getAllowedRoles(), true))
            ->map(function (ParkingArea $area) use ($ai) {
                $hidden = ! $area->isVisibleToUsers();
                $slots = ParkingSlot::sortNaturally(
                    ParkingSlot::query()
                        ->where('area_id', $area->id)
                        ->get(['id', 'area_id', 'slot_number', 'status'])
                )->map(function (ParkingSlot $slot) use ($hidden) {
                        if ($hidden) {
                            $slot->status = 'Maintenance';
                        }

                        return $slot;
                    });

                return [
                    'area' => $area,
                    'hidden' => $hidden,
                    'total' => $slots->count(),
                    'available' => $hidden ? 0 : $slots->where('status', 'Available')->count(),
                    'occupied' => $hidden ? 0 : $slots->where('status', 'Occupied')->count(),
                    'reserved' => $hidden ? 0 : $slots->where('status', 'Reserved')->count(),
                    'maintenance' => $hidden ? $slots->count() : $slots->where('status', 'Maintenance')->count(),
                    'ai_monitored' => in_array((int) $area->id, app(AiCameraRegistry::class)->monitoredAreaIds(), true)
                        || $area->id === $ai->monitoredAreaId(),
                    'slots' => $slots,
                ];
            })
            ->values();

        $roleLabel = match ($roleName) {
            'Student' => 'Student',
            'Staff' => \App\Models\User::STAFF_DISPLAY_LABEL,
            default => $roleName,
        };

        return view('user.parking', array_merge($userStats, [
            'user' => $user,
            'zoneStats' => $zoneStats,
            'roleLabel' => $roleLabel,
            'aiSnapshot' => $ai->latestSnapshot(),
            'statusUrl' => route('user.parking.status'),
        ]));
    }

    /**
     * Class: App\Http\Controllers\User\ParkingController.
     *
     * status — Loads the parking status data.
     *
     * Route: GET /user/parking/status (user.parking.status), Student,Staff only.
     */
    public function status(AiParkingOccupancyService $ai): JsonResponse
    {
        $user = Auth::user();
        $roleName = $user->roleName();
        $payload = $ai->statusPayload();

        $payload['zones'] = collect($payload['zones'])
            ->map(function (array $zone) use ($roleName) {
                $area = ParkingArea::query()->find($zone['id']);
                if (! $area || ! in_array($roleName, $area->getAllowedRoles(), true)) {
                    return null;
                }

                if (! $area->isVisibleToUsers()) {
                    $slots = collect($zone['slots'] ?? [])->map(function (array $slot) {
                        $slot['status'] = 'Maintenance';

                        return $slot;
                    })->values()->all();

                    return array_merge($zone, [
                        'hidden' => true,
                        'available' => 0,
                        'occupied' => 0,
                        'reserved' => 0,
                        'maintenance' => count($slots),
                        'slots' => $slots,
                    ]);
                }

                $zone['hidden'] = false;

                return $zone;
            })
            ->filter()
            ->values()
            ->all();

        return response()->json($payload);
    }
}
