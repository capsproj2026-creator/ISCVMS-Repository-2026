<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Services/VisitorService.php
| Class    : App\Services\VisitorService
| Other project classes used by this file:
|   App\Mail\VisitorPreRegisterMail  →  app/Mail/VisitorPreRegisterMail.php
|   App\Models\GateLog  →  app/Models/GateLog.php
|   App\Models\Notification  →  app/Models/Notification.php
|   App\Models\ParkingSlot  →  app/Models/ParkingSlot.php
|   App\Models\User  →  app/Models/User.php
|   App\Models\Vehicle  →  app/Models/Vehicle.php
|   App\Models\Visitor  →  app/Models/Visitor.php
|   App\Models\VisitorRfidCard  →  app/Models/VisitorRfidCard.php
| Other files that mention this class (9 of 9):
|   app/Console/Commands/ExpireVisitorsCommand.php
|   app/Http/Controllers/Api/VisitorGoogleFormWebhookController.php
|   app/Http/Controllers/DeliveryRegistrationController.php
|   app/Http/Controllers/VisitorController.php
|   app/Http/Controllers/VisitorPreRegistrationController.php
|   app/Services/GateLogService.php
|   app/Services/RfidAccessService.php
|   tests/Feature/VisitorManagementTest.php
|   tests/Feature/VisitorPreRegistrationTest.php
| Public methods on this class: register, preRegister, postEntryHours, postEntryFormExpired, findActiveByPlate, update, assignRfid, returnRfid, markInside, registerDelivery, checkInReturningDelivery, previousDeliveryProfile, …
|
|
| How to follow this file
| Class: App\Services\VisitorService.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Services;

use App\Mail\VisitorPreRegisterMail;
use App\Models\GateLog;
use App\Models\Notification;
use App\Models\ParkingSlot;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Visitor;
use App\Models\VisitorRfidCard;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class VisitorService
{
    /**
     * Class: App\Services\VisitorService.
     *
     * __construct — Sets up a new VisitorService object with the values passed in.
     */
    public function __construct(private readonly RfidAccessService $rfid)
    {
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * register — Register.
     */
    public function register(array $data, ?User $actor = null): Visitor
    {
        // Guard registration happens at the booth when the visitor arrives —
        // record Time In immediately (RFID Entry is optional).
        $visitor = Visitor::query()->create(array_merge(
            $this->normalizedVisitorFields($data),
            [
                'status' => Visitor::STATUS_INSIDE,
                'time_in' => now(),
                'registered_by' => $actor?->id,
                'registration_source' => Visitor::SOURCE_GUARD,
                'form_completed_at' => now(),
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
            ]
        ));

        $uid = trim((string) ($data['rfid_uid'] ?? ''));
        if ($uid !== '') {
            $this->assignRfid($visitor, $uid, $actor);
            $visitor->refresh();
            if ($visitor->rfidCard) {
                $visitor->rfidCard->update(['status' => VisitorRfidCard::STATUS_ACTIVE]);
            }
        }

        $this->notifyStaff(
            'Visitor checked in',
            "{$visitor->displayName()} ({$visitor->plate_number}) registered at the gate. Purpose: {$visitor->purpose}.",
            $visitor
        );

        return $visitor->fresh(['vehicleType', 'rfidCard']) ?? $visitor;
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * preRegister — VisitorPreRegistrationController.php, VisitorPreRegistrationTest.php.
     *
     * Used by: VisitorGoogleFormWebhookController.php, VisitorPreRegistrationController.php,
     * VisitorPreRegistrationTest.php.
     */
    public function preRegister(array $data): Visitor
    {
        $fields = $this->normalizedVisitorFields($data);
        $existing = $this->findActiveByPlate((string) $fields['plate_number']);

        if ($existing) {
            if (in_array((string) $existing->status, [Visitor::STATUS_INSIDE, Visitor::STATUS_OUTSIDE], true)
                && $this->postEntryFormExpired($existing)) {
                $hours = $this->postEntryHours();
                throw ValidationException::withMessages([
                    'plate_number' => "This visit’s form window ended {$hours} hours after campus entry. Ask the guard for help.",
                ]);
            }

            $this->update($existing, $fields);
            $existing->update([
                'form_completed_at' => now(),
                'registration_source' => $existing->registration_source ?: Visitor::SOURCE_SELF,
                'confirmation_code' => $existing->confirmation_code ?: $this->generateConfirmationCode(),
            ]);

            $visitor = $existing->fresh(['vehicleType', 'rfidCard']) ?? $existing;
        } else {
            $visitor = Visitor::query()->create(array_merge(
                $fields,
                [
                    'status' => Visitor::STATUS_WAITING,
                    'registered_by' => null,
                    'registration_source' => Visitor::SOURCE_SELF,
                    'confirmation_code' => $this->generateConfirmationCode(),
                    'form_completed_at' => now(),
                    'notes' => null,
                ]
            ));
        }

        $this->sendPreRegisterConfirmation($visitor);

        return $visitor;
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * sendPreRegisterConfirmation — Sends the pre register
     * confirmation.
     *
     */
    private function sendPreRegisterConfirmation(Visitor $visitor): void
    {
        $email = trim((string) $visitor->email);
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return;
        }

        try {
            $visitor->loadMissing('vehicleType');
            Mail::to($email)->send(new VisitorPreRegisterMail($visitor));
        } catch (\Throwable $e) {
            Log::warning('Visitor pre-register confirmation email failed.', [
                'visitor_id' => $visitor->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * postEntryHours — Post Entry Hours.
     */
    public function postEntryHours(): int
    {
        return max(1, (int) config('services.visitor_pre_register.post_entry_hours', 5));
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * postEntryFormExpired — Post Entry Form Expired.
     */
    public function postEntryFormExpired(Visitor $visitor): bool
    {
        $started = $visitor->time_in;
        if (! $started) {
            return false;
        }

        return $started->copy()->addHours($this->postEntryHours())->lte(now());
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * findActiveByPlate — Finds the active by plate.
     *
     */
    public function findActiveByPlate(string $plate): ?Visitor
    {
        $plate = strtoupper(trim($plate));
        if ($plate === '') {
            return null;
        }

        return Visitor::query()
            ->where('plate_number', $plate)
            ->whereIn('status', [
                Visitor::STATUS_WAITING,
                Visitor::STATUS_INSIDE,
                Visitor::STATUS_OUTSIDE,
            ])
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * normalizedVisitorFields — Normalized Visitor Fields.
     * fields.
     */
    private function normalizedVisitorFields(array $data): array
    {
        return [
            'first_name' => trim((string) $data['first_name']),
            'last_name' => trim((string) $data['last_name']),
            'middle_name' => filled($data['middle_name'] ?? null) ? trim((string) $data['middle_name']) : null,
            'contact_number' => trim((string) $data['contact_number']),
            'email' => filled($data['email'] ?? null) ? trim((string) $data['email']) : null,
            'purpose' => trim((string) $data['purpose']),
            'office_to_visit' => trim((string) $data['office_to_visit']),
            'expected_exit_at' => Carbon::parse($data['expected_exit_at']),
            'plate_number' => strtoupper(trim((string) $data['plate_number'])),
            'vehicle_id' => (int) $data['vehicle_id'],
            'vehicle_color' => trim((string) $data['vehicle_color']),
        ];
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * generateConfirmationCode — Generate Confirmation Code.
     * confirmation code.
     */
    private function generateConfirmationCode(): string
    {
        do {
            $code = 'V-'.now()->format('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
        } while (Visitor::query()->where('confirmation_code', $code)->exists());

        return $code;
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * update — Saves edits from the form.
     *
     */
    public function update(Visitor $visitor, array $data): Visitor
    {
        if ($visitor->status === Visitor::STATUS_COMPLETED) {
            throw ValidationException::withMessages([
                'visitor' => 'Completed visits cannot be edited.',
            ]);
        }

        $visitor->update([
            'first_name' => trim((string) ($data['first_name'] ?? $visitor->first_name)),
            'last_name' => trim((string) ($data['last_name'] ?? $visitor->last_name)),
            'middle_name' => array_key_exists('middle_name', $data)
                ? (filled($data['middle_name']) ? trim((string) $data['middle_name']) : null)
                : $visitor->middle_name,
            'contact_number' => trim((string) ($data['contact_number'] ?? $visitor->contact_number)),
            'email' => array_key_exists('email', $data)
                ? (filled($data['email']) ? trim((string) $data['email']) : null)
                : $visitor->email,
            'purpose' => trim((string) ($data['purpose'] ?? $visitor->purpose)),
            'office_to_visit' => trim((string) ($data['office_to_visit'] ?? $visitor->office_to_visit)),
            'expected_exit_at' => isset($data['expected_exit_at'])
                ? Carbon::parse($data['expected_exit_at'])
                : $visitor->expected_exit_at,
            'plate_number' => strtoupper(trim((string) ($data['plate_number'] ?? $visitor->plate_number))),
            'vehicle_id' => (int) ($data['vehicle_id'] ?? $visitor->vehicle_id),
            'vehicle_color' => trim((string) ($data['vehicle_color'] ?? $visitor->vehicle_color)),
        ]);

        if ($visitor->rfidCard && $visitor->expected_exit_at) {
            $visitor->rfidCard->update(['expires_at' => $visitor->expected_exit_at]);
        }

        return $visitor->fresh(['vehicleType', 'rfidCard']) ?? $visitor;
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * assignRfid — Assigns the rfid.
     *
     */
    public function assignRfid(Visitor $visitor, string $rawUid, ?User $actor = null): VisitorRfidCard
    {
        if (in_array($visitor->status, [Visitor::STATUS_COMPLETED], true)) {
            throw ValidationException::withMessages([
                'rfid_uid' => 'Cannot assign RFID to a completed visit.',
            ]);
        }

        $uid = $this->rfid->normalizeUid($rawUid);
        if (strlen($uid) < 4) {
            throw ValidationException::withMessages([
                'rfid_uid' => 'RFID UID must contain at least 4 hex characters.',
            ]);
        }

        if (User::query()->where('rfid_uid', $uid)->exists()) {
            throw ValidationException::withMessages([
                'rfid_uid' => 'This RFID UID is already assigned to a registered user.',
            ]);
        }

        $existing = VisitorRfidCard::query()->where('rfid_uid', $uid)->first();

        if ($existing && ! in_array($existing->status, [
            VisitorRfidCard::STATUS_AVAILABLE,
            VisitorRfidCard::STATUS_RETURNED,
        ], true) && (int) $existing->visitor_id !== (int) $visitor->id) {
            throw ValidationException::withMessages([
                'rfid_uid' => 'This temporary RFID is currently assigned to another visitor.',
            ]);
        }

        if ($visitor->visitor_rfid_card_id && (int) $visitor->visitor_rfid_card_id !== (int) ($existing?->id)) {
            $this->returnRfid($visitor, markCompleted: false, notify: false);
            $visitor->refresh();
        }

        $expiresAt = $visitor->expected_exit_at;

        if ($existing) {
            $existing->update([
                'status' => VisitorRfidCard::STATUS_ASSIGNED,
                'visitor_id' => $visitor->id,
                'assigned_at' => now(),
                'expires_at' => $expiresAt,
                'returned_at' => null,
            ]);
            $card = $existing->fresh() ?? $existing;
        } else {
            $card = VisitorRfidCard::query()->create([
                'rfid_uid' => $uid,
                'status' => VisitorRfidCard::STATUS_ASSIGNED,
                'visitor_id' => $visitor->id,
                'assigned_at' => now(),
                'expires_at' => $expiresAt,
                'returned_at' => null,
                'created_by' => $actor?->id,
            ]);
        }

        $visitor->update([
            'visitor_rfid_card_id' => $card->id,
            'rfid_uid' => $uid,
        ]);

        return $card;
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * returnRfid — Return Rfid.
     */
    public function returnRfid(Visitor $visitor, bool $markCompleted = false, bool $notify = true): void
    {
        $card = $visitor->rfidCard
            ?? ($visitor->visitor_rfid_card_id
                ? VisitorRfidCard::query()->find($visitor->visitor_rfid_card_id)
                : null);

        $usedUid = $visitor->rfid_uid ?: $card?->rfid_uid;

        if ($card) {
            $card->update([
                'status' => VisitorRfidCard::STATUS_AVAILABLE,
                'visitor_id' => null,
                'returned_at' => now(),
            ]);
        }

        $updates = [
            'visitor_rfid_card_id' => null,
        ];

        // Keep denormalized UID on completed visits for history; clear only when visit stays active.
        if ($markCompleted) {
            $updates['rfid_uid'] = $usedUid;
            if ($visitor->status !== Visitor::STATUS_COMPLETED) {
                $updates['status'] = Visitor::STATUS_COMPLETED;
                // History needs time_in for Duration; RFID Entry normally sets it.
                $updates['time_in'] = $visitor->time_in
                    ?? $visitor->form_completed_at
                    ?? $visitor->created_at
                    ?? now();
                $updates['time_out'] = $visitor->time_out ?? now();
            }
        } else {
            $updates['rfid_uid'] = null;
        }

        $visitor->update($updates);

        if ($notify && $markCompleted) {
            $this->notifyStaff(
                'Visitor checked out',
                "{$visitor->displayName()} ({$visitor->plate_number}) has checked out. Temporary RFID returned.",
                $visitor
            );
        }
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * markInside — Marks the inside.
     *
     * Used by: GateLogService.php, RfidAccessService.php, VisitorPreRegistrationTest.php.
     */
    public function markInside(Visitor $visitor): void
    {
        $visitor->update([
            'status' => Visitor::STATUS_INSIDE,
            'time_in' => $visitor->time_in ?? now(),
            'time_out' => null,
        ]);

        if ($visitor->rfidCard) {
            $visitor->rfidCard->update(['status' => VisitorRfidCard::STATUS_ACTIVE]);
        }

        $this->notifyStaff(
            'Visitor checked in',
            "{$visitor->displayName()} ({$visitor->plate_number}) entered campus. Purpose: {$visitor->purpose}.",
            $visitor
        );
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * registerDelivery — Register Delivery.
     *
     * Used by: DeliveryRegistrationController.php.
     */
    public function registerDelivery(array $data): Visitor
    {
        $plate = strtoupper(trim($data['plate_number']));
        $existing = $this->findActiveByPlate($plate);
        if ($existing) {
            if ($existing->isDelivery()) {
                return $existing;
            }

            throw ValidationException::withMessages([
                'plate_number' => 'This plate already has an active campus visit.',
            ]);
        }

        $name = $this->splitDeliveryName($data['full_name']);

        return Visitor::query()->create([
            'first_name' => $name['first'],
            'last_name' => $name['last'],
            'middle_name' => null,
            'contact_number' => trim($data['contact_number']),
            'email' => null,
            'purpose' => 'Delivery',
            'office_to_visit' => trim($data['recipient']),
            'expected_exit_at' => now()->addMinutes(30),
            'plate_number' => $plate,
            'vehicle_id' => $this->motorcycleVehicleId(),
            'vehicle_color' => 'N/A',
            'status' => Visitor::STATUS_WAITING,
            'registered_by' => null,
            'registration_source' => Visitor::SOURCE_DELIVERY,
            'confirmation_code' => $this->generateConfirmationCode(),
            'form_completed_at' => now(),
            'notes' => trim($data['company']),
            'time_in' => null,
            'time_out' => null,
        ]);
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * checkInReturningDelivery — Check In Returning Delivery.
     * delivery.
     *
     * Used by: DeliveryRegistrationController.php, VisitorController.php.
     */
    public function checkInReturningDelivery(string $plate): Visitor
    {
        $plate = strtoupper(trim($plate));
        $active = $this->findActiveByPlate($plate);
        if ($active?->isDelivery()) {
            return $active;
        }
        if ($active) {
            throw ValidationException::withMessages([
                'plate_number' => 'This plate already has an active campus visit.',
            ]);
        }

        $previous = Visitor::query()
            ->where('plate_number', $plate)
            ->where('registration_source', Visitor::SOURCE_DELIVERY)
            ->orderByDesc('id')
            ->first();

        if (! $previous) {
            throw ValidationException::withMessages([
                'plate_number' => 'No previous delivery for this plate. Use the Delivery QR and fill in the short form.',
            ]);
        }

        return $this->registerDelivery([
            'full_name' => $previous->displayName(),
            'contact_number' => (string) $previous->contact_number,
            'company' => trim((string) ($previous->notes ?: 'Other')),
            'plate_number' => $plate,
            'recipient' => (string) $previous->office_to_visit,
        ]);
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * previousDeliveryProfile — Earlier delivery details used to fill the form.
     * to fill the form.
     *
     * The previous destination is never included. |null.
     *
     * Used by: DeliveryRegistrationController.php.
     */
    public function previousDeliveryProfile(string $fullName): ?array
    {
        $needle = strtolower(trim(preg_replace('/\s+/', ' ', $fullName) ?? ''));
        if (strlen($needle) < 2) {
            return null;
        }

        $match = Visitor::query()
            ->where('registration_source', Visitor::SOURCE_DELIVERY)
            ->orderByDesc('id')
            ->limit(300)
            ->get()
            ->first(function (Visitor $visitor) use ($needle) {
                $name = strtolower(trim($visitor->displayName()));

                return $name === $needle || str_contains($name, $needle);
            });

        if (! $match) {
            return null;
        }

        $company = trim((string) ($match->notes ?: ''));
        $known = ['Grab', 'Foodpanda', 'Lalamove'];
        $isKnown = in_array($company, $known, true);

        return [
            'full_name' => $match->displayName(),
            'contact_number' => (string) ($match->contact_number ?? ''),
            'company' => $isKnown ? $company : 'Other',
            'company_other' => $isKnown ? '' : $company,
            'plate_number' => (string) ($match->plate_number ?? ''),
        ];
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * splitDeliveryName — @return array{first: string, last:
     * string}.
     *
     */
    private function splitDeliveryName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName)) ?: [];
        $parts = array_values(array_filter($parts, fn ($part) => $part !== ''));
        $first = $parts[0] ?? 'Rider';
        $last = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : $first;

        return ['first' => $first, 'last' => $last];
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * motorcycleVehicleId — Motorcycle Vehicle Id.
     */
    private function motorcycleVehicleId(): int
    {
        $vehicle = Vehicle::query()->where('vehicle_name', 'Motorcycles')->first();
        if (! $vehicle) {
            throw ValidationException::withMessages([
                'plate_number' => 'Motorcycle vehicle type is not set up yet. Ask the guard for help.',
            ]);
        }

        return (int) $vehicle->id;
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * recordCampusExit — Gate exit while the expected exit time is still ahead.
     * time is still ahead.
     *
     * The visit stays on the active list as Outside until a guard marks it exited, or until the
     * expected time passes.
     *
     * Used by: GateLogService.php, RfidAccessService.php.
     */
    public function recordCampusExit(Visitor $visitor): void
    {
        if ($visitor->status === Visitor::STATUS_COMPLETED) {
            return;
        }

        if ($visitor->isDelivery()) {
            $this->completeOnExit($visitor);

            return;
        }

        $this->releaseVisitorParking($visitor);

        if ($visitor->isExpiredByTime()) {
            $this->expireVisitor($visitor, notify: true);

            return;
        }

        $visitor->update([
            'status' => Visitor::STATUS_OUTSIDE,
            'time_out' => now(),
        ]);

        $this->notifyStaff(
            'Visitor left campus',
            "{$visitor->displayName()} ({$visitor->plate_number}) is outside campus and still on the active list until expected exit or a guard marks the visit exited.",
            $visitor
        );
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * completeOnExit — Finishes the on exit.
     *
     * Used by: VisitorController.php.
     */
    public function completeOnExit(Visitor $visitor): void
    {
        if ($visitor->status === Visitor::STATUS_COMPLETED) {
            return;
        }

        $usedUid = $visitor->rfid_uid;

        $this->ensureExitGateLog($visitor, $usedUid);
        $this->releaseVisitorParking($visitor);

        $visitor->update([
            'status' => Visitor::STATUS_COMPLETED,
            // Set time_in if the visitor never scanned Entry (manual "Mark as Exited").
            'time_in' => $visitor->time_in
                ?? $visitor->form_completed_at
                ?? $visitor->created_at
                ?? now(),
            'time_out' => $visitor->time_out ?? now(),
            'rfid_uid' => $usedUid,
        ]);

        $card = $visitor->rfidCard
            ?? ($visitor->visitor_rfid_card_id
                ? VisitorRfidCard::query()->find($visitor->visitor_rfid_card_id)
                : null);

        if ($card) {
            $card->update([
                'status' => VisitorRfidCard::STATUS_AVAILABLE,
                'visitor_id' => null,
                'returned_at' => now(),
            ]);
        }

        $visitor->update(['visitor_rfid_card_id' => null]);

        $this->notifyStaff(
            'Visitor checked out',
            "{$visitor->displayName()} ({$visitor->plate_number}) exited campus. Visit moved to history.",
            $visitor
        );
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * ensureExitGateLog — Makes sure the exit gate log.
     *
     */
    private function ensureExitGateLog(Visitor $visitor, ?string $uid): void
    {
        $recentExit = GateLog::query()
            ->where('visitor_id', $visitor->id)
            ->where('action', 'Exit')
            ->where('timestamp', '>=', now()->subMinute())
            ->orderByDesc('timestamp')
            ->first();

        if ($recentExit) {
            return;
        }

        GateLog::query()->create([
            'user_id' => null,
            'visitor_id' => $visitor->id,
            'action' => 'Exit',
            'gate_id' => strtoupper(trim((string) config('services.rfid.shared_boom_gate_id', 'GATE-IN-1'))),
            'rfid_uid' => $uid,
            'result' => RfidAccessService::STATUS_GRANTED,
            'timestamp' => now(),
        ]);
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * releaseVisitorParking — Release Visitor Parking.
     * parking.
     */
    private function releaseVisitorParking(Visitor $visitor): void
    {
        ParkingSlot::query()
            ->where('parked_visitor_id', $visitor->id)
            ->update([
                'status' => 'Available',
                'parked_user_id' => null,
                'parked_visitor_id' => null,
            ]);
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * expireOverdue — Expire Overdue.
     *
     * Used by: ExpireVisitorsCommand.php, VisitorController.php.
     */
    public function expireOverdue(): int
    {
        $count = 0;
        $now = now();

        Visitor::query()
            ->whereIn('status', [
                Visitor::STATUS_WAITING,
                Visitor::STATUS_INSIDE,
                Visitor::STATUS_OUTSIDE,
            ])
            ->where('expected_exit_at', '<=', $now)
            ->orderBy('id')
            ->get()
            ->each(function (Visitor $visitor) use (&$count) {
                $this->expireVisitor($visitor, notify: true);
                $count++;
            });

        return $count;
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * expireVisitor — Expire Visitor.
     *
     * Used by: RfidAccessService.php.
     */
    public function expireVisitor(Visitor $visitor, bool $notify = true): void
    {
        if ($visitor->status === Visitor::STATUS_COMPLETED) {
            return;
        }

        $visitor->update(['status' => Visitor::STATUS_EXPIRED]);

        ParkingSlot::query()
            ->where('parked_visitor_id', $visitor->id)
            ->update([
                'status' => 'Available',
                'parked_user_id' => null,
                'parked_visitor_id' => null,
            ]);

        if ($visitor->rfidCard) {
            $visitor->rfidCard->update(['status' => VisitorRfidCard::STATUS_EXPIRED]);
        } elseif ($visitor->visitor_rfid_card_id) {
            VisitorRfidCard::query()->where('id', $visitor->visitor_rfid_card_id)->update([
                'status' => VisitorRfidCard::STATUS_EXPIRED,
            ]);
        }

        if ($notify) {
            $this->notifyStaff(
                'Visitor overstay / RFID expired',
                "{$visitor->displayName()} ({$visitor->plate_number}) passed expected exit time. Temporary RFID expired.",
                $visitor
            );
        }
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * activeVisitors — Active Visitors.
     *
     * Used by: VisitorController.php.
     */
    public function activeVisitors(?string $search = null, ?string $status = null): Collection
    {
        $query = Visitor::query()
            ->with(['vehicleType', 'rfidCard'])
            ->whereIn('status', Visitor::ACTIVE_STATUSES)
            ->orderByDesc('id');

        if ($status && in_array($status, Visitor::ACTIVE_STATUSES, true)) {
            $query->where('status', $status);
        }

        $visitors = $query->get();

        if ($search = trim((string) $search)) {
            $q = strtolower($search);
            $visitors = $visitors->filter(function (Visitor $v) use ($q) {
                $blob = strtolower(implode(' ', [
                    $v->displayName(),
                    $v->plate_number,
                    $v->rfid_uid,
                    $v->confirmation_code,
                    $v->registration_source,
                    $v->purpose,
                    $v->office_to_visit,
                    $v->email,
                    $v->contact_number,
                ]));

                return str_contains($blob, $q);
            })->values();
        }

        return $visitors;
    }

    /**
     * Class: App\Services\VisitorService.
     *
     * notifyStaff — Notifies the staff.
     *
     */
    public function notifyStaff(string $title, string $message, ?Visitor $visitor = null): void
    {
        $staffIds = User::query()
            ->whereIn('user_role_id', [
                NavigationService::ROLE_ADMIN,
                NavigationService::ROLE_GUARD,
            ])
            ->where('status', User::STATUS_GRANTED)
            ->pluck('id');

        foreach ($staffIds as $userId) {
            Notification::query()->create([
                'user_id' => (int) $userId,
                'sender_id' => auth()->id(),
                'title' => $title,
                'message' => $message,
                'type' => 'Update',
                'is_read' => false,
                'created_at' => now(),
            ]);
        }
    }
}
