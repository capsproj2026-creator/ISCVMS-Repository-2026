<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Services/ViolationEnforcementService.php
| Class    : App\Services\ViolationEnforcementService
| Other project classes used by this file:
|   App\Models\Notification  →  app/Models/Notification.php
|   App\Models\SanctionEndorsement  →  app/Models/SanctionEndorsement.php
|   App\Models\User  →  app/Models/User.php
|   App\Models\UserSuspension  →  app/Models/UserSuspension.php
|   App\Models\ViolationLog  →  app/Models/ViolationLog.php
|   App\Notifications\AccountLockedNotification  →  app/Notifications/AccountLockedNotification.php
|   App\Notifications\ParkingPermitSuspendedNotification  →  app/Notifications/ParkingPermitSuspendedNotification.php
|   App\Services\NavigationService  →  app/Services/NavigationService.php
|   App\Services\RegistrationAlertService  →  app/Services/RegistrationAlertService.php
| Other files that mention this class (10 of 10):
|   app/Http/Controllers/Admin/EndorsementController.php
|   app/Http/Controllers/Auth/GoogleAuthController.php
|   app/Http/Controllers/Auth/LoginController.php
|   app/Http/Controllers/Guard/ViolationController.php
|   app/Http/Controllers/Vpaf/EndorsementController.php
|   app/Services/AiParkingViolationService.php
|   app/Services/ExpandMultiTypeViolationLogs.php
|   app/Services/ViolationPlateLinkService.php
|   app/Support/ViolationSanctionPresenter.php
|   tests/Feature/ParkingPolicyWorkflowTest.php
| Public methods on this class: reconcileFromViolationHistory, syncOpenEndorsements, syncStrikesFromLogs, endorsementsEnabled, gsuDecideSecondOffense, gsuDecideThirdOffense, vpafDecideThirdOffense
|
|
| How to follow this file
| Class: App\Services\ViolationEnforcementService.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Services;

use App\Models\Notification;
use App\Models\SanctionEndorsement;
use App\Models\User;
use App\Models\UserSuspension;
use App\Models\ViolationLog;
use App\Notifications\AccountLockedNotification;
use App\Notifications\ParkingPermitSuspendedNotification;
use App\Services\NavigationService;
use App\Services\RegistrationAlertService;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * offense — warning ticket only.
 *
 * CSPC Ref. No. 2026-021 offense ladder: 1st . 2nd offense — Security endorses to the GSU;
 * once the GSU approves, the parking permit is suspended for six months. 3rd offense — the
 * GSU verifies and endorses to the VPAF; once the VPAF approves, parking privileges are
 * revoked.
 */
class ViolationEnforcementService
{
    public const MAX_STRIKES = 3;

    public const SUSPENSION_MONTHS = 6;

    /**
     * Class: App\Services\ViolationEnforcementService.
     *
     * reconcileFromViolationHistory — Sync strike_count from violation logs (fixes records
     * strike_count from violation logs (fixes records logged before enforcement was wired).
     *
     * logged before enforcement was wired).
     *
     * Used by: GoogleAuthController.php, LoginController.php.
     */
    public function reconcileFromViolationHistory(User $user): void
    {
        $logCount = ViolationLog::query()->where('user_id', $user->id)->count();
        // Always sync — including downward when citations were removed.
        $this->applyStrikes($user, $logCount, null, null, false);
    }

    /**
     * Class: App\Services\ViolationEnforcementService.
     *
     * syncOpenEndorsements — Open GSU cases for people who already have 2 or 3 citations.
     * people who already have 2 or 3 citations.
     *
     * The old 3-strike lock skipped this, so those accounts never reached the queue.
     *
     * Used by: EndorsementController.php.
     */
    public function syncOpenEndorsements(): void
    {
        if (! $this->endorsementsEnabled()) {
            return;
        }

        $counts = ViolationLog::query()
            ->whereNotNull('user_id')
            ->get(['user_id'])
            ->groupBy(fn (ViolationLog $log) => (int) $log->user_id)
            ->map(fn ($rows) => $rows->count());

        $userIds = $counts->filter(fn (int $count) => $count >= 2)->keys()->map(fn ($id) => (int) $id)->all();
        if ($userIds === []) {
            return;
        }

        User::query()->whereIn('id', $userIds)->get()->each(function (User $user) use ($counts) {
            $this->applyStrikes($user, (int) $counts[(int) $user->id], null, null, false);
        });
    }

    /**
     * Class: App\Services\ViolationEnforcementService.
     *
     * syncStrikesFromLogs — Set strike_count from the number of violation logs and open any
     * from the number of violation logs and open any endorsement the new count calls for.
     *
     * endorsement the new count calls for.
     *
     * ExpandMultiTypeViolationLogs.php and 2 more.
     *
     * Used by: ViolationController.php, AiParkingViolationService.php,
     * ExpandMultiTypeViolationLogs.php, and 2 more.
     */
    public function syncStrikesFromLogs(User $user, ?ViolationLog $latest = null, ?string $endorsedBy = null, bool $guardEndorsesSecond = false): int
    {
        $strikes = ViolationLog::query()->where('user_id', $user->id)->count();

        $this->applyStrikes($user, $strikes, $latest, $endorsedBy, $guardEndorsesSecond);

        return $strikes;
    }

    /**
     * A guard sends a 2nd-offense suspension to the GSU. Logging a citation, an AI
     * camera, or opening the admin page does not do this.
     */
    public function guardEndorseSecondOffense(User $owner, User $guard): SanctionEndorsement
    {
        if ((int) $guard->user_role_id !== NavigationService::ROLE_GUARD) {
            throw new InvalidArgumentException('Only a guard can endorse a 2nd-offense suspension to the GSU.');
        }
        if (! $this->endorsementsEnabled()) {
            throw new InvalidArgumentException('Endorsements are turned off.');
        }

        $strikes = $this->citationCount($owner);
        if ($strikes < 2) {
            throw new InvalidArgumentException('A 2nd offense needs at least two citations before it can be endorsed.');
        }
        if ($owner->activeParkingSanction()?->isRevocation()) {
            throw new InvalidArgumentException('Parking privileges are already revoked.');
        }

        $open = $this->openEndorsement($owner, 2);
        if ($open) {
            throw new InvalidArgumentException('This suspension is already with the GSU.');
        }

        $latest = ViolationLog::query()->where('user_id', $owner->id)->orderByDesc('created_at')->first();
        $this->ensureEndorsement($owner, 2, $latest, (string) $guard->id, true);

        $created = $this->openEndorsement($owner, 2);
        if (! $created) {
            throw new InvalidArgumentException('The suspension could not be endorsed.');
        }

        return $created;
    }

    public function citationCount(User $user): int
    {
        $id = $user->id;
        $query = ViolationLog::query()->where('user_id', $id);
        if (is_numeric($id)) {
            $query->orWhere('user_id', (int) $id)->orWhere('user_id', (string) (int) $id);
        }

        return $query->count();
    }

    /**
     * Class: App\Services\ViolationEnforcementService.
     *
     * endorsementsEnabled — Endorsements Enabled.
     * enabled.
     *
     * Used by: EndorsementController.php, ViolationController.php,
     * ViolationSanctionPresenter.php.
     */
    public function endorsementsEnabled(): bool
    {
        return app(SystemSettingService::class)->bool('auto_lock_on_3rd_violation', true);
    }

    /**
     * Class: App\Services\ViolationEnforcementService.
     *
     * applyStrikes — Applies the strikes.
     *
     */
    private function applyStrikes(User $user, int $strikes, ?ViolationLog $latest, ?string $endorsedBy, bool $guardEndorsesSecond = false): void
    {
        $user->update(['strike_count' => $strikes]);

        if ($strikes < self::MAX_STRIKES) {
            $this->closeLevel($user, 3);

            // Accounts locked by the old automatic 3-strike rule reopen when their citations drop below three.
            if ($user->status === User::STATUS_LOCKED) {
                $user->update([
                    'status' => User::STATUS_GRANTED,
                    'Gate_access' => User::GATE_ACCESS_GRANTED,
                ]);
            }
        }

        if ($strikes < 2) {
            $this->closeLevel($user, 2);
        }

        if (! $this->endorsementsEnabled()) {
            return;
        }

        if ($strikes >= 2) {
            $this->releaseLegacyAutomaticSanction($user);
            // Revocation supersedes a timed suspension — do not reopen 2nd-offense GSU work.
            if ($user->activeParkingSanction()?->isRevocation()) {
                $this->withdrawOpenEndorsements($user, 2);
            } elseif ($guardEndorsesSecond) {
                $this->ensureEndorsement($user, 2, $latest, $endorsedBy, true);
            }
        }

        if ($strikes >= self::MAX_STRIKES) {
            // The GSU endorses a 3rd offense to the VPAF. The guard does not.
            $this->ensureEndorsement($user, 3, $latest, null, false);
        }
    }

    /**
     * Class: App\Services\ViolationEnforcementService.
     *
     * ensureEndorsement — Makes sure the
     * endorsement.
     *
     */
    private function openEndorsement(User $user, int $level): ?SanctionEndorsement
    {
        $userId = (int) $user->id;

        return SanctionEndorsement::query()
            ->where(function ($query) use ($userId) {
                $query->where('user_id', $userId)
                    ->orWhere('user_id', (string) $userId);
            })
            ->where(function ($query) use ($level) {
                $query->where('offense_level', $level)
                    ->orWhere('offense_level', (string) $level);
            })
            ->whereIn('status', [
                SanctionEndorsement::STATUS_PENDING_GSU,
                SanctionEndorsement::STATUS_PENDING_VPAF,
                SanctionEndorsement::STATUS_APPROVED,
            ])
            ->first();
    }

    private function clearedEndorsement(User $user, int $level): bool
    {
        $userId = (int) $user->id;

        return SanctionEndorsement::query()
            ->where(function ($query) use ($userId) {
                $query->where('user_id', $userId)
                    ->orWhere('user_id', (string) $userId);
            })
            ->where(function ($query) use ($level) {
                $query->where('offense_level', $level)
                    ->orWhere('offense_level', (string) $level);
            })
            ->where('status', SanctionEndorsement::STATUS_CLEARED)
            ->exists();
    }

    private function ensureEndorsement(User $user, int $level, ?ViolationLog $latest, ?string $endorsedBy, bool $notifyGsu = false): void
    {
        $userId = (int) $user->id;
        if ($this->openEndorsement($user, $level) || $this->clearedEndorsement($user, $level)) {
            return;
        }

        SanctionEndorsement::query()->create([
            'user_id' => $userId,
            'offense_level' => $level,
            'violation_log_id' => $latest ? (string) $latest->getKey() : null,
            'plate_number' => $latest?->plate_number ?? $user->plate_number,
            'status' => SanctionEndorsement::STATUS_PENDING_GSU,
            'endorsed_by' => $endorsedBy,
            'created_at' => now(),
        ]);

        if ($notifyGsu && $level === 2) {
            $guard = is_numeric($endorsedBy) ? User::query()->find((int) $endorsedBy) : null;
            if ($guard) {
                $plate = $latest?->plate_number ?? $user->plate_number ?? 'a vehicle';
                app(RegistrationAlertService::class)->notifyAdmins(
                    $guard,
                    '2nd offense suspension needs approval',
                    $guard->displayName().' endorsed '.$user->displayName().' ('.$plate.') for a six-month parking suspension. Approve or decline it under Endorsements.'
                );
            }
        }
    }

    /**
     * Class: App\Services\ViolationEnforcementService.
     *
     * closeLevel — Withdraw a level's endorsements and lift its sanction (used when citations
     * endorsements and lift its sanction (used when citations are removed).
     *
     * are removed).
     */
    private function closeLevel(User $user, int $level): void
    {
        $endorsements = SanctionEndorsement::query()
            ->where('user_id', $user->id)
            ->where('offense_level', $level)
            ->whereIn('status', [
                SanctionEndorsement::STATUS_PENDING_GSU,
                SanctionEndorsement::STATUS_PENDING_VPAF,
                SanctionEndorsement::STATUS_APPROVED,
            ])
            ->get();

        foreach ($endorsements as $endorsement) {
            $endorsement->update([
                'status' => SanctionEndorsement::STATUS_WITHDRAWN,
                'closed_at' => now(),
            ]);
        }

        $kind = $level >= 3 ? UserSuspension::KIND_REVOCATION : UserSuspension::KIND_SUSPENSION;

        UserSuspension::query()
            ->where('user_id', $user->id)
            ->get()
            ->filter(fn (UserSuspension $row) => ($row->kind ?? ($row->suspended_until === null ? UserSuspension::KIND_REVOCATION : UserSuspension::KIND_SUSPENSION)) === $kind)
            ->each(fn (UserSuspension $row) => $row->delete());
        $user->forgetParkingSanction();
    }

    /**
     * Class: App\Services\ViolationEnforcementService.
     *
     * gsuDecideSecondOffense — GSU decision on a 2nd-offense endorsement (approve =.
     * 2nd-offense endorsement (approve =.
     *
     * Six-month suspension).
     *
     * Used by: EndorsementController.php, ParkingPolicyWorkflowTest.php.
     */
    public function gsuDecideSecondOffense(SanctionEndorsement $endorsement, bool $approve, int $reviewerId, ?string $remarks): void
    {
        $this->assertStatus($endorsement, 2, SanctionEndorsement::STATUS_PENDING_GSU);

        $user = $endorsement->user;
        if ($approve && $user?->activeParkingSanction()?->isRevocation()) {
            throw new InvalidArgumentException(
                'This person already has parking privileges revoked. The 6-month suspension case was withdrawn.'
            );
        }

        $from = now();
        $until = $from->copy()->addMonthsNoOverflow(self::SUSPENSION_MONTHS);

        $endorsement->update([
            'status' => $approve ? SanctionEndorsement::STATUS_APPROVED : SanctionEndorsement::STATUS_REJECTED,
            'gsu_reviewed_by' => $reviewerId,
            'gsu_reviewed_at' => now(),
            'gsu_remarks' => $remarks,
            'effective_from' => $approve ? $from : null,
            'effective_until' => $approve ? $until : null,
            'closed_at' => now(),
        ]);

        if (! $user) {
            return;
        }

        if (! $approve) {
            $this->notify($user, '2nd Offense: Suspension Not Approved',
                'The GSU reviewed your 2nd offense and did not approve a parking permit suspension.'
                .($remarks ? ' Remarks: '.$remarks : ''));

            return;
        }

        UserSuspension::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'strike_count' => (int) ($user->strike_count ?? 0),
                'is_suspended' => true,
                'kind' => UserSuspension::KIND_SUSPENSION,
                'starts_at' => $from,
                'suspended_until' => $until,
                'endorsement_id' => (int) $endorsement->id,
            ]
        );
        $user->forgetParkingSanction();

        $this->notify($user, '2nd Offense: Parking Permit Suspended',
            'The GSU approved a six-month suspension of your parking permit. You cannot enter campus with your vehicle until '
            .ph_date($until, 'M j, Y').'.'.($remarks ? ' Remarks: '.$remarks : ''));
        $this->mail($user, new ParkingPermitSuspendedNotification($until));
    }

    /**
     * Class: App\Services\ViolationEnforcementService.
     *
     * gsuDecideThirdOffense — GSU decision on a 3rd-offense endorsement (approve = forward to
     * 3rd-offense endorsement (approve = forward to the VPAF).
     *
     * the VPAF).
     *
     * Used by: EndorsementController.php, ParkingPolicyWorkflowTest.php.
     */
    public function gsuDecideThirdOffense(SanctionEndorsement $endorsement, bool $endorseToVpaf, int $reviewerId, ?string $remarks): void
    {
        $this->assertStatus($endorsement, 3, SanctionEndorsement::STATUS_PENDING_GSU);

        $endorsement->update([
            'status' => $endorseToVpaf ? SanctionEndorsement::STATUS_PENDING_VPAF : SanctionEndorsement::STATUS_REJECTED,
            'gsu_reviewed_by' => $reviewerId,
            'gsu_reviewed_at' => now(),
            'gsu_remarks' => $remarks,
            'closed_at' => $endorseToVpaf ? null : now(),
        ]);

        if ($endorseToVpaf) {
            $plate = $endorsement->plate_number ?: 'a vehicle';
            app(RegistrationAlertService::class)->notifyRole(
                NavigationService::ROLE_VPAF,
                $reviewerId,
                '3rd offense needs your approval',
                'The GSU endorsed '.$plate.' for revocation of parking privileges. Open Endorsements to approve or reject it.'
            );
        }

        if ($endorsement->user && ! $endorseToVpaf) {
            $this->notify($endorsement->user, '3rd Offense: Not Endorsed',
                'The GSU reviewed your 3rd offense and did not endorse it to the VPAF.'
                .($remarks ? ' Remarks: '.$remarks : ''));
        }
    }

    /**
     * Class: App\Services\ViolationEnforcementService.
     *
     * vpafDecideThirdOffense — VPAF decision recorded on a 3rd-offense endorsement.
     * recorded on a 3rd-offense endorsement.
     *
     * (approve = revoke parking privileges).
     *
     * Used by: EndorsementController.php, ParkingPolicyWorkflowTest.php.
     */
    public function vpafDecideThirdOffense(SanctionEndorsement $endorsement, bool $approve, int $reviewerId, ?string $remarks): void
    {
        $this->assertStatus($endorsement, 3, SanctionEndorsement::STATUS_PENDING_VPAF);

        $endorsement->update([
            'status' => $approve ? SanctionEndorsement::STATUS_APPROVED : SanctionEndorsement::STATUS_REJECTED,
            'vpaf_reviewed_by' => $reviewerId,
            'vpaf_reviewed_at' => now(),
            'vpaf_remarks' => $remarks,
            'effective_from' => $approve ? now() : null,
            'closed_at' => now(),
        ]);

        $user = $endorsement->user;
        if (! $user) {
            return;
        }

        if (! $approve) {
            $this->notify($user, '3rd Offense: Revocation Not Approved',
                'The VPAF did not approve revoking your parking privileges.'.($remarks ? ' Remarks: '.$remarks : ''));

            return;
        }

        UserSuspension::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'strike_count' => (int) ($user->strike_count ?? 0),
                'is_suspended' => true,
                'kind' => UserSuspension::KIND_REVOCATION,
                'starts_at' => now(),
                'suspended_until' => null,
                'endorsement_id' => (int) $endorsement->id,
            ]
        );
        $user->forgetParkingSanction();

        // Revocation supersedes a timed suspension — clear any unfinished 2nd-offense cases.
        $this->withdrawOpenEndorsements($user, 2);

        $this->notify($user, '3rd Offense: Parking Privileges Revoked',
            'The VPAF approved the revocation of your campus parking privileges. You can no longer enter campus with your vehicle.'
            .($remarks ? ' Remarks: '.$remarks : ''));
        $this->mail($user, new AccountLockedNotification((int) ($user->strike_count ?? 0)));
    }

    /**
     * Withdraw open 2nd-offense endorsements for anyone who is already revoked.
     * Safe to call from the Admin endorsements page to heal older stuck rows.
     */
    public function withdrawSupersededSuspensionEndorsements(): void
    {
        $revokedUserIds = UserSuspension::query()
            ->where('is_suspended', true)
            ->get()
            ->filter(fn (UserSuspension $row) => $row->isRevocation() && $row->isActive())
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($revokedUserIds === []) {
            return;
        }

        User::query()->whereIn('id', $revokedUserIds)->get()->each(function (User $user) {
            $this->withdrawOpenEndorsements($user, 2);
        });
    }

    /**
     * Withdraw open endorsements at a level (pending GSU / VPAF only).
     * Leaves already-approved or rejected history intact.
     */
    private function withdrawOpenEndorsements(User $user, int $level): void
    {
        $userId = (int) $user->id;
        $open = SanctionEndorsement::query()
            ->where(function ($query) use ($userId) {
                $query->where('user_id', $userId)
                    ->orWhere('user_id', (string) $userId);
            })
            ->where(function ($query) use ($level) {
                $query->where('offense_level', $level)
                    ->orWhere('offense_level', (string) $level);
            })
            ->whereIn('status', [
                SanctionEndorsement::STATUS_PENDING_GSU,
                SanctionEndorsement::STATUS_PENDING_VPAF,
            ])
            ->get();

        foreach ($open as $row) {
            $row->update([
                'status' => SanctionEndorsement::STATUS_WITHDRAWN,
                'closed_at' => now(),
                'gsu_remarks' => filled($row->gsu_remarks)
                    ? $row->gsu_remarks
                    : 'Withdrawn because parking privileges were revoked by the VPAF.',
            ]);
        }
    }

    /**
     * Reopen a decided 3rd-offense VPAF case so it can be reviewed again.
     * Lifts an approval-linked revocation when present.
     */
    public function vpafReopenThirdOffense(SanctionEndorsement $endorsement, int $reviewerId, ?string $remarks = null): void
    {
        if ((int) $endorsement->offense_level < 3
            || ! in_array($endorsement->status, [
                SanctionEndorsement::STATUS_APPROVED,
                SanctionEndorsement::STATUS_REJECTED,
            ], true)
            || $endorsement->vpaf_reviewed_at === null) {
            throw new InvalidArgumentException('Only VPAF-decided 3rd-offense cases can be reopened.');
        }

        $wasApproved = $endorsement->status === SanctionEndorsement::STATUS_APPROVED;
        $note = filled($remarks) ? trim($remarks) : null;

        $endorsement->update([
            'status' => SanctionEndorsement::STATUS_PENDING_VPAF,
            'vpaf_reviewed_by' => null,
            'vpaf_reviewed_at' => null,
            'vpaf_remarks' => $note ? ('Reopened: '.$note) : null,
            'effective_from' => null,
            'effective_until' => null,
            'closed_at' => null,
        ]);

        $user = $endorsement->user;
        if (! $user) {
            return;
        }

        if ($wasApproved) {
            $removed = UserSuspension::query()
                ->where('user_id', $user->id)
                ->where('kind', UserSuspension::KIND_REVOCATION)
                ->where('endorsement_id', (int) $endorsement->id)
                ->delete();

            if ($removed === 0) {
                UserSuspension::query()
                    ->where('user_id', $user->id)
                    ->where('kind', UserSuspension::KIND_REVOCATION)
                    ->whereNull('suspended_until')
                    ->delete();
            }

            $user->forgetParkingSanction();
            $this->restoreActiveSuspensionIfAny($user);

            $this->notify(
                $user,
                '3rd Offense: Case Reopened',
                'The VPAF reopened your 3rd-offense case for another review. Any revocation from the previous decision has been lifted for now.'
                .($note ? ' Note: '.$note : '')
            );
        }
    }

    /**
     * After lifting a revocation, restore a still-valid approved 6-month suspension if one exists.
     */
    private function restoreActiveSuspensionIfAny(User $user): void
    {
        $user->forgetParkingSanction();
        if ($user->activeParkingSanction()) {
            return;
        }

        $userId = (int) $user->id;
        $suspensionCase = SanctionEndorsement::query()
            ->where(function ($query) use ($userId) {
                $query->where('user_id', $userId)
                    ->orWhere('user_id', (string) $userId);
            })
            ->where('offense_level', 2)
            ->where('status', SanctionEndorsement::STATUS_APPROVED)
            ->whereNotNull('effective_until')
            ->orderByDesc('closed_at')
            ->first();

        if (! $suspensionCase || ! $suspensionCase->effective_until || $suspensionCase->effective_until->isPast()) {
            return;
        }

        UserSuspension::query()->updateOrCreate(
            ['user_id' => $userId],
            [
                'strike_count' => (int) ($user->strike_count ?? 0),
                'is_suspended' => true,
                'kind' => UserSuspension::KIND_SUSPENSION,
                'starts_at' => $suspensionCase->effective_from ?? now(),
                'suspended_until' => $suspensionCase->effective_until,
                'endorsement_id' => (int) $suspensionCase->id,
            ]
        );
        $user->forgetParkingSanction();
    }

    /**
     * Class: App\Services\ViolationEnforcementService.
     *
     * assertStatus — Checks the status.
     *
     * GateMonitorRealtimeTest.php and 3 more.
     *
     * Used by: CampusIdScanTest.php, DatabaseUnavailableHandlerTest.php,
     * GateMonitorRealtimeTest.php, and 3 more.
     */
    private function assertStatus(SanctionEndorsement $endorsement, int $level, string $status): void
    {
        if ((int) $endorsement->offense_level !== $level || $endorsement->status !== $status) {
            throw new InvalidArgumentException('This endorsement has already been decided.');
        }
    }

    /**
     * Class: App\Services\ViolationEnforcementService.
     *
     * notify — Notifies the this.
     *
     * Used by: SanctionEndorsementService.php.
     */
    private function notify(User $user, string $title, string $message): void
    {
        if (! app(SystemSettingService::class)->bool('send_violation_notifications', true)) {
            return;
        }

        Notification::query()->create([
            'user_id' => $user->id,
            'sender_id' => auth()->id(),
            'title' => $title,
            'message' => $message,
            'type' => 'Violation',
            'is_read' => false,
            'created_at' => now(),
        ]);

        Cache::forget('layout.unread_notifications.'.$user->id.'.'.(int) $user->user_role_id);
    }

    /**
     * Class: App\Services\ViolationEnforcementService.
     *
     * releaseLegacyAutomaticSanction — The previous rule locked the account at 3.
     * previous rule locked the account at 3.
     *
     * Citations. That lock is not a VPAF decision, so it is lifted and the case is left for GSU
     * review.
     */
    private function releaseLegacyAutomaticSanction(User $user): void
    {
        $vpafApproved = SanctionEndorsement::query()
            ->where('user_id', $user->id)
            ->where('offense_level', '>=', 3)
            ->where('status', SanctionEndorsement::STATUS_APPROVED)
            ->exists();

        if ($vpafApproved) {
            return;
        }

        $legacy = UserSuspension::query()
            ->where('user_id', $user->id)
            ->get()
            ->filter(function (UserSuspension $row) {
                return empty($row->endorsement_id)
                    && $row->suspended_until === null
                    && trim((string) ($row->kind ?? '')) === '';
            });

        if ($legacy->isEmpty() && $user->status !== User::STATUS_LOCKED) {
            return;
        }

        $legacy->each(fn (UserSuspension $row) => $row->delete());
        $user->forgetParkingSanction();

        if ($user->status === User::STATUS_LOCKED) {
            $user->update([
                'status' => User::STATUS_GRANTED,
                'Gate_access' => User::GATE_ACCESS_GRANTED,
            ]);
            $user->status = User::STATUS_GRANTED;
            $user->Gate_access = User::GATE_ACCESS_GRANTED;
        }
    }

    /**
     * Class: App\Services\ViolationEnforcementService.
     *
     * mail — Mail.
     */
    private function mail(User $user, \Illuminate\Notifications\Notification $notification): void
    {
        $email = strtolower(trim((string) ($user->email ?? '')));
        if ($email === '' || str_ends_with($email, '.invalid')) {
            return;
        }

        try {
            $user->notify($notification);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
