<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Services/OvernightParkingService.php
| Class    : App\Services\OvernightParkingService
| Other project classes used by this file:
|   App\Models\GateLog  →  app/Models/GateLog.php
|   App\Models\OvernightParkingRequest  →  app/Models/OvernightParkingRequest.php
|   App\Models\User  →  app/Models/User.php
| Other files that mention this class (3 of 3):
|   app/Http/Controllers/OvernightParkingController.php
|   app/Http/Controllers/User/OvernightParkingController.php
|   tests/Feature/ParkingPolicyWorkflowTest.php
| Public methods on this class: currentNight, isOvernightWindow, hasApprovalFor, approvedFor, vehiclesInsideCampus, overnightCheck, approvalBoard
|
|
| How to follow this file
| Class: App\Services\OvernightParkingService.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Services;

use App\Models\GateLog;
use App\Models\OvernightParkingRequest;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Overnight parking (10:00 p.m. – 5:00 a.m.) is prohibited unless the GSU approves an employee's request.
 */
class OvernightParkingService
{
    public const STARTS_AT_HOUR = 22;

    public const ENDS_AT_HOUR = 5;

    /** Gate history scanned when deciding who is still inside campus. */
    private const LOOKBACK_DAYS = 14;

    /**
     * Class: App\Services\OvernightParkingService.
     *
     * currentNight — Y-m-d of the night in progress (or tonight, during the day).
     * (or tonight, during the day).
     *
     * Night D. runs D 10:00 p.m. → D+1 5:00 a.m.
     *
     * Used by: OvernightParkingController.php, ParkingPolicyWorkflowTest.php.
     */
    public function currentNight(?CarbonInterface $now = null): string
    {
        $now ??= ph_now();

        return $now->hour < self::ENDS_AT_HOUR
            ? $now->copy()->subDay()->toDateString()
            : $now->toDateString();
    }

    /**
     * Class: App\Services\OvernightParkingService.
     *
     * isOvernightWindow — Answers whether this is a overnight window.
     * overnight window.
     *
     * Used by: ParkingPolicyWorkflowTest.php.
     */
    public function isOvernightWindow(?CarbonInterface $now = null): bool
    {
        $now ??= ph_now();

        return $now->hour >= self::STARTS_AT_HOUR || $now->hour < self::ENDS_AT_HOUR;
    }

    /**
     * Class: App\Services\OvernightParkingService.
     *
     * hasApprovalFor — Answers whether this has
     * approval for.
     *
     */
    public function hasApprovalFor(User $user, string $night): bool
    {
        return $this->approvedFor($night)->has((int) $user->id);
    }

    /**
     * Class: App\Services\OvernightParkingService.
     *
     * approvedFor — @return Collection<int, OvernightParkingRequest> keyed by user id.
     * OvernightParkingRequest> keyed by user id.
     *
     */
    public function approvedFor(string $night): Collection
    {
        return OvernightParkingRequest::query()
            ->where('status', OvernightParkingRequest::STATUS_APPROVED)
            ->where('first_night', '<=', $night)
            ->where('last_night', '>=', $night)
            ->get()
            ->keyBy(fn (OvernightParkingRequest $r) => (int) $r->user_id);
    }

    /**
     * Class: App\Services\OvernightParkingService.
     *
     * vehiclesInsideCampus — Registered vehicles whose latest granted gate event is an.
     * whose latest granted gate event is an.
     *
     * Entry. @return Collection<int, array{user: User, entered_at: CarbonInterface|null, gate:
     * string}>.
     */
    public function vehiclesInsideCampus(): Collection
    {
        $latestByUser = GateLog::query()
            ->whereNotNull('user_id')
            ->whereIn('action', ['Entry', 'Exit'])
            ->where('timestamp', '>=', now()->subDays(self::LOOKBACK_DAYS))
            ->where(function ($query) {
                $query->whereNull('result')
                    ->orWhere('result', '')
                    ->orWhere('result', RfidAccessService::STATUS_GRANTED)
                    ->orWhere('result', 'Granted');
            })
            ->orderByDesc('timestamp')
            ->get(['user_id', 'action', 'timestamp', 'gate_id'])
            ->unique(fn (GateLog $log) => (int) $log->user_id)
            ->filter(fn (GateLog $log) => $log->action === 'Entry');

        if ($latestByUser->isEmpty()) {
            return collect();
        }

        $users = User::query()
            ->whereIn('id', $latestByUser->pluck('user_id')->map(fn ($id) => (int) $id)->all())
            ->get()
            ->keyBy(fn (User $u) => (int) $u->id);

        return $latestByUser
            ->map(fn (GateLog $log) => [
                'user' => $users->get((int) $log->user_id),
                'entered_at' => $log->timestamp,
                'gate' => $log->displayGate(),
            ])
            ->filter(fn (array $row) => $row['user'] !== null)
            ->values();
    }

    /**
     * Class: App\Services\OvernightParkingService.
     *
     * overnightCheck — Vehicles still inside campus for the current night, split by whether the
     * for the current night, split by whether the GSU approved them.
     *
     * GSU approved them.
     *
     * Used by: OvernightParkingController.php, ParkingPolicyWorkflowTest.php.
     */
    public function overnightCheck(): array
    {
        $night = $this->currentNight();
        $inWindow = $this->isOvernightWindow();

        // Daytime entries are not overnight stays. The check starts at 10:00 p.m.
        if (! $inWindow) {
            return [
                'night' => $night,
                'in_window' => false,
                'approved' => collect(),
                'unapproved' => collect(),
            ];
        }

        $approved = $this->approvedFor($night);

        $rows = $this->vehiclesInsideCampus()->map(function (array $row) use ($approved) {
            $row['request'] = $approved->get((int) $row['user']->id);

            return $row;
        });

        return [
            'night' => $night,
            'in_window' => true,
            'approved' => $rows->filter(fn (array $row) => $row['request'] !== null)->values(),
            'unapproved' => $rows->filter(fn (array $row) => $row['request'] === null)->values(),
        ];
    }

    /**
     * Class: App\Services\OvernightParkingService.
     *
     * approvalBoard — Approved requests that still cover tonight or a later night, plus a plate
     * cover tonight or a later night, plus a plate lookup.
     *
     * lookup.
     *
     * }.
     *
     * Used by: OvernightParkingController.php.
     */
    public function approvalBoard(?string $plate): array
    {
        $night = $this->currentNight();
        $active = OvernightParkingRequest::query()
            ->with('user')
            ->where('status', OvernightParkingRequest::STATUS_APPROVED)
            ->where('last_night', '>=', $night)
            ->orderBy('first_night')
            ->get()
            ->values();

        $query = strtoupper(trim((string) $plate));
        $needle = $this->compactPlate($query);
        $result = null;
        if ($needle !== '') {
            $matches = OvernightParkingRequest::query()
                ->with('user')
                ->where('status', OvernightParkingRequest::STATUS_APPROVED)
                ->orderByDesc('last_night')
                ->get()
                ->filter(fn (OvernightParkingRequest $request) => str_contains($this->compactPlate((string) $request->plate_number), $needle))
                ->values();

            $tonight = $matches->filter(fn (OvernightParkingRequest $request) => $request->coversNight($night))->values();
            $upcoming = $matches->filter(fn (OvernightParkingRequest $request) => (string) $request->first_night > $night)->values();
            if ($tonight->isNotEmpty()) {
                $result = ['state' => 'approved', 'requests' => $tonight];
            } elseif ($upcoming->isNotEmpty()) {
                $result = ['state' => 'upcoming', 'requests' => $upcoming];
            } elseif ($matches->isNotEmpty()) {
                $result = ['state' => 'ended', 'requests' => $matches->take(1)];
            } else {
                $result = ['state' => 'none', 'requests' => collect()];
            }
        }

        return [
            'active' => $active,
            'plate' => $query,
            'result' => $result,
        ];
    }

    /**
     * Class: App\Services\OvernightParkingService.
     *
     * compactPlate — Compact Plate.
     */
    private function compactPlate(string $plate): string
    {
        return strtoupper((string) preg_replace('/[^A-Z0-9]/', '', $plate));
    }
}
