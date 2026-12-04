<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Guard/ViolationController.php
| Class    : App\Http\Controllers\Guard\ViolationController
| URLs that call this class (open the route file and find the path):
|   GET /guard/violations → index() | name: guard.violations | role: Guard | routes/web.php
|   GET /guard/violations/{id}/evidence/{index?} → evidence() | name: guard.violations.evidence | role: Guard | routes/web.php
|   POST /guard/violations → store() | name: guard.violations.store | role: Guard | routes/web.php
| Views or Blade templates this class opens or includes:
|   guard.violations  →  resources/views/guard/violations.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Mail\VehicleViolationMail  →  app/Mail/VehicleViolationMail.php
|   App\Models\Notification  →  app/Models/Notification.php
|   App\Models\User  →  app/Models/User.php
|   App\Models\ViolationLog  →  app/Models/ViolationLog.php
|   App\Models\ViolationType  →  app/Models/ViolationType.php
|   App\Services\ViolationEnforcementService  →  app/Services/ViolationEnforcementService.php
|   App\Support\PlateLookup  →  app/Support/PlateLookup.php
|   App\Support\TrafficViolations  →  app/Support/TrafficViolations.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Guard\ViolationController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Guard;

use App\Http\Controllers\Controller;
use App\Mail\VehicleViolationMail;
use App\Models\Notification;
use App\Models\SanctionEndorsement;
use App\Models\User;
use App\Models\ViolationLog;
use App\Models\ViolationType;
use App\Services\ViolationEnforcementService;
use App\Support\PlateLookup;
use App\Support\TrafficViolations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class ViolationController extends Controller
{
    /**
     * Class: App\Http\Controllers\Guard\ViolationController.
     *
     * index — Opens the violations page.
     *
     * Route: GET /guard/violations (guard.violations), Guard only.
     */
    public function index(Request $request): View
    {
        TrafficViolations::syncToDatabase();

        $registeredPlates = User::query()
            ->whereNotNull('plate_number')
            ->whereNotIn('plate_number', ['N/A', 'n/a', ''])
            ->orderBy('plate_number')
            ->get(['id', 'plate_number', 'fullname']);

        $readyToEndorse = collect();
        if (app(ViolationEnforcementService::class)->endorsementsEnabled()) {
            $counts = ViolationLog::query()
                ->whereNotNull('user_id')
                ->get(['user_id'])
                ->groupBy(fn (ViolationLog $log) => (string) (int) $log->user_id)
                ->map(fn ($rows) => $rows->count())
                ->filter(fn (int $count) => $count >= 2);

            $openSecond = SanctionEndorsement::query()
                ->where(function ($query) {
                    $query->where('offense_level', 2)->orWhere('offense_level', '2');
                })
                ->whereIn('status', [
                    SanctionEndorsement::STATUS_PENDING_GSU,
                    SanctionEndorsement::STATUS_PENDING_VPAF,
                    SanctionEndorsement::STATUS_APPROVED,
                ])
                ->get()
                ->keyBy(fn (SanctionEndorsement $row) => (int) $row->user_id);

            $readyToEndorse = collect();
            foreach ($counts as $userId => $count) {
                $owner = $this->findOwner((int) $userId);
                if (! $owner || $owner->activeParkingSanction()?->isRevocation()) {
                    continue;
                }
                $open = $openSecond->get((int) $owner->id);
                $readyToEndorse->push([
                    'owner' => $owner,
                    'citations' => $count,
                    'waiting' => $open && $open->status === SanctionEndorsement::STATUS_PENDING_GSU,
                    'approved' => $open && in_array($open->status, [
                        SanctionEndorsement::STATUS_APPROVED,
                        SanctionEndorsement::STATUS_PENDING_VPAF,
                    ], true),
                ]);
            }
            $readyToEndorse = $readyToEndorse->sortBy(fn (array $row) => $row['owner']->displayName())->values();
        }

        return view('guard.violations', [
            'logs' => ViolationLog::query()->orderByDesc('created_at')->paginate(10),
            'violationTypes' => ViolationType::query()
                ->where('status', 'Active')
                ->orderBy('id')
                ->get(['violation_name', 'description']),
            'registeredPlates' => $registeredPlates,
            'readyToEndorse' => $readyToEndorse,
            'success' => $request->boolean('success'),
            'error' => $request->query('error'),
        ]);
    }

    /**
     * Class: App\Http\Controllers\Guard\ViolationController.
     *
     * store — Saves what was submitted on the form.
     *
     * Route: POST /guard/violations (guard.violations.store), Guard only.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        TrafficViolations::syncToDatabase();

        $activeTypes = array_values(array_unique(array_merge(
            TrafficViolations::names(),
            ViolationType::query()
                ->where('status', 'Active')
                ->orderBy('id')
                ->pluck('violation_name')
                ->all()
        )));

        $validated = $request->validate([
            'plate_number' => ['required', 'string', 'max:32'],
            'violation_types' => ['required', 'array', 'min:1', 'max:4'],
            'violation_types.*' => ['required', 'string', 'max:255', Rule::in($activeTypes)],
            'description' => ['required', 'string', 'max:1000'],
            'evidence_photo' => ['nullable', 'image', 'max:5120'],
            'evidence_photos' => ['required', 'array', 'min:1', 'max:5'],
            'evidence_photos.*' => ['image', 'max:5120'],
        ]);

        // Exact selected types only — no extras, no duplicates, preserve selection order.
        $types = [];
        foreach ($validated['violation_types'] as $rawType) {
            $name = trim((string) $rawType);
            if ($name === '' || ! in_array($name, $activeTypes, true)) {
                continue;
            }
            if (! in_array($name, $types, true)) {
                $types[] = $name;
            }
        }

        if ($types === []) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Select at least one valid violation type.'], 422);
            }

            return redirect()->route('guard.violations', ['error' => 'invalid_types']);
        }

        $typeLabel = TrafficViolations::displayLabel($types);
        $citationCount = count($types);

        $displayPlate = strtoupper(trim($validated['plate_number']));
        $plateKey = PlateLookup::normalize($displayPlate);

        if ($plateKey === '' || strlen($plateKey) < 2) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Enter a valid plate number.'], 422);
            }

            return redirect()->route('guard.violations', ['error' => 'invalid_plate']);
        }

        $user = PlateLookup::findUser($displayPlate);

        $guardId = auth()->id();
        $title = $citationCount === 1
            ? 'Violation Recorded: '.$typeLabel
            : "{$citationCount} Violations Recorded: ".$typeLabel;

        $evidencePaths = [];
        if ($request->hasFile('evidence_photos')) {
            foreach ($request->file('evidence_photos') as $file) {
                if ($file) {
                    $evidencePaths[] = $file->store('violation-evidence', 'private');
                }
            }
        }
        if ($evidencePaths === [] && $request->hasFile('evidence_photo')) {
            $evidencePaths[] = $request->file('evidence_photo')->store('violation-evidence', 'private');
        }

        $isRegistered = (bool) $user;
        $occurredAt = now();
        $skipped = [];

        // One ViolationLog per selected type so strike / citation counts match selections.
        $logs = [];
        foreach ($types as $singleType) {
            $existing = ViolationLog::query()
                ->where('violation_type', $singleType)
                ->where('created_at', '>=', now()->startOfDay())
                ->where(function ($q) use ($user, $plateKey, $displayPlate) {
                    if ($user) {
                        $q->where('user_id', $user->id);
                    }
                    $q->orWhere('plate_key', $plateKey)
                        ->orWhere('plate_number', $displayPlate);
                })
                ->first();

            if ($existing) {
                $skipped[] = $singleType;

                continue;
            }

            $logs[] = ViolationLog::query()->create([
                'user_id' => $user?->id,
                'violator_name' => $user?->fullname ?: 'Unregistered Vehicle',
                'id_number' => $user?->id_number,
                'user_type' => $user
                    ? (in_array((int) $user->user_role_id, [3, 4], true) ? ($user->roleName() ?: 'Other') : 'Other')
                    : 'Unregistered',
                'plate_number' => $displayPlate,
                'plate_key' => $plateKey,
                'violation_type' => $singleType,
                'violation_types' => [$singleType],
                'description' => $validated['description'] ?? null,
                'evidence_photo' => $evidencePaths[0] ?? null,
                'evidence_photos' => $evidencePaths !== [] ? $evidencePaths : null,
                'guard_id' => (string) $guardId,
                'status' => 'Active',
                'owner_notified_at' => null,
                'created_at' => $occurredAt,
            ]);
        }

        if ($logs === []) {
            $message = 'This plate already has the same citation today: '.implode(', ', $skipped).'. No additional strike was added.';
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $message,
                    'existing' => true,
                ], 409);
            }

            return redirect()->route('guard.violations', ['error' => 'already_cited']);
        }

        $primaryLog = $logs[0];
        $citationCount = count($logs);
        $typeLabel = TrafficViolations::displayLabel(array_map(
            static fn (ViolationLog $log) => (string) $log->violation_type,
            $logs
        ));
        $title = $citationCount === 1
            ? 'Violation Recorded: '.$typeLabel
            : "{$citationCount} Violations Recorded: ".$typeLabel;

        $newStrikes = 0;
        $settings = app(\App\Services\SystemSettingService::class);
        $sendNotifications = $settings->bool('send_violation_notifications', true);

        if ($user) {
            $newStrikes = app(ViolationEnforcementService::class)->syncStrikesFromLogs(
                $user,
                $logs[count($logs) - 1],
                (string) $guardId,
                false
            );
            $user->refresh();

            $message = $citationCount === 1
                ? "Your vehicle ({$displayPlate}) has been cited for {$typeLabel}. Total strikes: {$newStrikes}/".User::MAX_STRIKES.'.'
                : "Your vehicle ({$displayPlate}) has been cited for {$citationCount} violations ({$typeLabel}). Total strikes: {$newStrikes}/".User::MAX_STRIKES.'.';

            $message .= ' '.\App\Support\ViolationSanctionPresenter::citationNotice($newStrikes);

            if ($sendNotifications) {
                Notification::query()->create([
                    'user_id' => $user->id,
                    'sender_id' => $guardId,
                    'title' => $title,
                    'message' => $message,
                    'type' => 'Violation',
                    'violation_log_id' => (string) $primaryLog->getKey(),
                    'is_read' => false,
                    'created_at' => now(),
                ]);

                try {
                    $this->sendViolationMail($user, $primaryLog, $typeLabel, $validated['description'] ?? null);
                    foreach ($logs as $createdLog) {
                        $createdLog->update(['owner_notified_at' => now()]);
                    }
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        $loggedWord = $citationCount === 1 ? 'violation' : 'violations';
        $skippedNote = $skipped === [] ? '' : ' Already cited today and not counted again: '.implode(', ', $skipped).'.';
        $ladderNote = '';
        if ($isRegistered && $newStrikes >= 2 && app(ViolationEnforcementService::class)->endorsementsEnabled()) {
            $ladderNote = $newStrikes >= 3
                ? ' This is a 3rd offense. The GSU endorses it to the VPAF.'
                : ' This is a 2nd offense. Use Endorse to GSU on this page to send the suspension.';
        }
        $successMessage = $isRegistered
            ? ("{$citationCount} {$loggedWord} logged successfully.".$ladderNote.$skippedNote)
            : "{$citationCount} {$loggedWord} logged for unregistered plate {$displayPlate}. The owner will be emailed automatically when this plate is registered in the system.{$skippedNote}";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $successMessage,
                'locked' => false,
                'endorsed_level' => null,
                'unregistered' => ! $isRegistered,
                'count' => $citationCount,
                'log_id' => (string) $primaryLog->getKey(),
                'log_ids' => array_map(static fn (ViolationLog $log) => (string) $log->getKey(), $logs),
            ]);
        }

        return redirect()->route('guard.violations', [
            'success' => 1,
            'count' => $citationCount,
            'endorsed' => 0,
            'unregistered' => $isRegistered ? 0 : 1,
        ]);
    }

    /**
     * Guard endorses a 2nd-offense suspension to the GSU. A 3rd offense is not endorsed here.
     */
    public function endorseSuspension(Request $request, int $owner): RedirectResponse
    {
        $ownerUser = $this->findOwner($owner);
        if (! $ownerUser) {
            return redirect()
                ->route('guard.violations')
                ->with('error', 'That account could not be found.');
        }

        try {
            app(ViolationEnforcementService::class)->guardEndorseSecondOffense($ownerUser, $request->user());
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('guard.violations')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('guard.violations')
            ->with('success', 'Endorsed '.$ownerUser->displayName().' to the GSU for a six-month suspension.');
    }

    /**
     * Some accounts keep a numeric id field while Mongo's _id is different.
     * A plain find() only checks _id, which is why Endorse returned 404.
     */
    private function findOwner(int $ownerId): ?User
    {
        $owner = User::query()->where('_id', $ownerId)->first();
        if ($owner) {
            return $owner;
        }

        $raw = User::query()->getConnection()->getCollection((new User)->getTable())->findOne(['id' => $ownerId]);
        if (! $raw || ! isset($raw['_id'])) {
            return null;
        }

        return User::query()->where('_id', $raw['_id'])->first();
    }

    /**
     * Class: App\Http\Controllers\Guard\ViolationController.
     *
     * sendViolationMail — Sends the violation mail.
     * violation mail.
     *
     */
    private function sendViolationMail(
        User $user,
        ViolationLog $log,
        string $violationType,
        ?string $description = null
    ): void {
        $email = trim((string) ($user->email ?? ''));
        if ($email === '' || str_ends_with(strtolower($email), '.invalid')) {
            return;
        }

        $guardName = auth()->user()?->fullname;

        Mail::to($email)->send(new VehicleViolationMail(
            plateNumber: (string) $log->plate_number,
            violationType: $violationType,
            description: filled($description) ? trim($description) : null,
            occurredAt: $log->created_at,
            location: 'Campus',
            reportedBy: $guardName ?: 'Campus Security',
            evidencePaths: $log->evidencePaths(),
            remarks: filled($description) ? trim((string) $description) : null,
            strikeCount: (int) ($user->strike_count ?? 0),
        ));
    }

    /**
     * Class: App\Http\Controllers\Guard\ViolationController.
     *
     * evidence — Loads the violations evidence data.
     *
     * Route: GET /guard/violations/{id}/evidence/{index?} (guard.violations.evidence), Guard only.
     */
    public function evidence(string $id, int $index = 0): \Symfony\Component\HttpFoundation\Response
    {
        $log = \App\Support\ViolationEvidence::findAuthorized($id);

        return \App\Support\PrivateEvidence::response(\App\Support\ViolationEvidence::pathAt($log, $index));
    }
}
