<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Services/UserVehicleService.php
| Class    : App\Services\UserVehicleService
| Other project classes used by this file:
|   App\Models\User  →  app/Models/User.php
|   App\Models\UserVehicle  →  app/Models/UserVehicle.php
|   App\Models\Vehicle  →  app/Models/Vehicle.php
|   App\Support\PlateLookup  →  app/Support/PlateLookup.php
| Other files that mention this class (5 of 5):
|   app/Http/Controllers/Auth/RegisterController.php
|   app/Http/Controllers/ProfileController.php
|   app/Services/RegisteredPlateService.php
|   app/Services/ViolationPlateLinkService.php
|   tests/Feature/UserVehicleProfileTest.php
| Public methods on this class: ensureMigrated, listFor, add, update, remove, makePrimary, syncPrimaryToUser
|
|
| How to follow this file
| Class: App\Services\UserVehicleService.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Services;

use App\Models\User;
use App\Models\UserVehicle;
use App\Models\Vehicle;
use App\Support\PlateLookup;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserVehicleService
{
    /**
     * Class: App\Services\UserVehicleService.
     *
     * __construct — Sets up a new UserVehicleService object with the values passed in.
     */
    public function __construct(private readonly RegisteredPlateService $plates)
    {
    }

    /**
     * Class: App\Services\UserVehicleService.
     *
     * ensureMigrated — Ensure legacy User.
     *
     * Plate_number vehicle_id appear in user_vehicles.
     *
     * Used by: RegisterController.php, RegisteredPlateService.php.
     */
    public function ensureMigrated(User $user): Collection
    {
        $vehicles = UserVehicle::query()
            ->where('user_id', $user->id)
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->get();

        if ($vehicles->isNotEmpty()) {
            foreach ($vehicles as $row) {
                try {
                    $this->plates->syncUserVehicle($row->loadMissing('vehicleType'), $user);
                } catch (\Throwable) {
                    // keep listing even if scan-table sync fails
                }
            }

            return $vehicles->load('vehicleType');
        }

        $plate = PlateLookup::normalize((string) ($user->plate_number ?? ''));
        $vehicleId = (int) ($user->vehicle_id ?? 0);

        if ($plate === '' || $vehicleId <= 0) {
            return collect();
        }

        $row = UserVehicle::query()->create([
            'user_id' => $user->id,
            'vehicle_id' => $vehicleId,
            'plate_number' => $plate,
            'vehicle_model' => $user->vehicle_model,
            'vehicle_color' => $user->vehicle_color,
            'is_primary' => true,
        ]);

        try {
            $this->plates->syncUserVehicle($row->load('vehicleType'), $user);
        } catch (\Throwable) {
            //
        }
        PlateLookup::forgetIndex();

        return collect([$row->load('vehicleType')]);
    }

    /**
     * Class: App\Services\UserVehicleService.
     *
     * listFor — Lists the for.
     *
     * UserVehicleProfileTest.php.
     *
     * Used by: ProfileController.php, ViolationPlateLinkService.php, UserVehicleProfileTest.php.
     */
    public function listFor(User $user): Collection
    {
        return $this->ensureMigrated($user);
    }

    /**
     * Class: App\Services\UserVehicleService.
     *
     * add — Adds the this.
     *
     * UserVehicleProfileTest.php.
     *
     * Used by: VisitorGoogleFormWebhookController.php, ProfileController.php,
     * UserVehicleProfileTest.php.
     */
    public function add(User $user, array $data): UserVehicle
    {
        $validated = $this->validatedPayload($data, $user);
        $this->assertPlateAvailable($validated['plate_number'], $user->id);

        $existing = $this->listFor($user);
        if ($existing->count() >= UserVehicle::MAX_PER_USER) {
            throw ValidationException::withMessages([
                'plate_number' => 'You can register a maximum of '.UserVehicle::MAX_PER_USER.' vehicles.',
            ]);
        }

        $isPrimary = $existing->isEmpty();

        $vehicle = UserVehicle::query()->create([
            'user_id' => $user->id,
            'vehicle_id' => $validated['vehicle_id'],
            'plate_number' => $validated['plate_number'],
            'vehicle_model' => $validated['vehicle_model'],
            'vehicle_color' => $validated['vehicle_color'],
            'is_primary' => $isPrimary,
        ]);

        $this->syncPrimaryToUser($user);
        $this->plates->syncUserVehicle($vehicle->load('vehicleType'), $user->fresh());
        PlateLookup::forgetIndex();

        try {
            app(ViolationPlateLinkService::class)->claimPendingForUser($user->fresh() ?? $user);
        } catch (\Throwable $e) {
            report($e);
        }

        return $vehicle->load('vehicleType');
    }

    /**
     * Class: App\Services\UserVehicleService.
     *
     * update — Saves edits from the form.
     *
     */
    public function update(User $user, UserVehicle $vehicle, array $data): UserVehicle
    {
        $this->assertOwned($user, $vehicle);
        $validated = $this->validatedPayload($data, $user);
        $this->assertPlateAvailable($validated['plate_number'], $user->id, (int) $vehicle->id);

        $vehicle->update([
            'vehicle_id' => $validated['vehicle_id'],
            'plate_number' => $validated['plate_number'],
            'vehicle_model' => $validated['vehicle_model'],
            'vehicle_color' => $validated['vehicle_color'],
        ]);

        $this->syncPrimaryToUser($user);
        $this->plates->syncUserVehicle($vehicle->fresh()->load('vehicleType'), $user->fresh());
        PlateLookup::forgetIndex();

        try {
            app(ViolationPlateLinkService::class)->claimPendingForUser($user->fresh() ?? $user);
        } catch (\Throwable $e) {
            report($e);
        }

        return $vehicle->fresh()->load('vehicleType');
    }

    /**
     * Class: App\Services\UserVehicleService.
     *
     * remove — Removes the this.
     *
     * Used by: ProfileController.php.
     */
    public function remove(User $user, UserVehicle $vehicle): void
    {
        $this->assertOwned($user, $vehicle);
        $wasPrimary = (bool) $vehicle->is_primary;
        $vehicleId = (int) $vehicle->id;
        $vehicle->delete();
        $this->plates->removeUserVehicle($vehicleId);

        if ($wasPrimary) {
            $next = UserVehicle::query()
                ->where('user_id', $user->id)
                ->orderBy('id')
                ->first();
            if ($next) {
                $next->update(['is_primary' => true]);
                $this->plates->syncUserVehicle($next->load('vehicleType'), $user);
            }
        }

        $this->syncPrimaryToUser($user);
        PlateLookup::forgetIndex();
    }

    /**
     * Class: App\Services\UserVehicleService.
     *
     * makePrimary — Makes the primary.
     *
     * Used by: ProfileController.php.
     */
    public function makePrimary(User $user, UserVehicle $vehicle): void
    {
        $this->assertOwned($user, $vehicle);

        UserVehicle::query()
            ->where('user_id', $user->id)
            ->update(['is_primary' => false]);

        $vehicle->update(['is_primary' => true]);
        $this->syncPrimaryToUser($user);

        foreach (UserVehicle::query()->where('user_id', $user->id)->get() as $row) {
            try {
                $this->plates->syncUserVehicle($row->load('vehicleType'), $user);
            } catch (\Throwable) {
                //
            }
        }
        PlateLookup::forgetIndex();
    }

    /**
     * Class: App\Services\UserVehicleService.
     *
     * syncPrimaryToUser — Syncs the primary to user.
     *
     * Used by: UserVehicleProfileTest.php.
     */
    public function syncPrimaryToUser(User $user): void
    {
        $primary = UserVehicle::query()
            ->where('user_id', $user->id)
            ->where('is_primary', true)
            ->first();

        if (! $primary) {
            $primary = UserVehicle::query()
                ->where('user_id', $user->id)
                ->orderBy('id')
                ->first();
            if ($primary) {
                $primary->update(['is_primary' => true]);
            }
        }

        if ($primary) {
            $user->update([
                'plate_number' => $primary->plate_number,
                'vehicle_id' => $primary->vehicle_id,
                'vehicle_model' => $primary->vehicle_model ?: $user->vehicle_model,
                'vehicle_color' => $primary->vehicle_color ?: $user->vehicle_color,
            ]);

            return;
        }

        $user->update([
            'plate_number' => null,
            'vehicle_id' => null,
        ]);
    }

    /**
     * Class: App\Services\UserVehicleService.
     *
     * validatedPayload — Validated Payload.
     */
    private function validatedPayload(array $data, User $user): array
    {
        $vehicleIds = Vehicle::query()->pluck('id')->map(fn ($id) => (int) $id)->all();

        $validator = validator($data, [
            'vehicle_id' => ['required', 'integer', Rule::in($vehicleIds)],
            'plate_number' => ['required', 'string', 'min:2', 'max:20', 'regex:/^[A-Za-z0-9\-\s]+$/'],
            'vehicle_model' => ['nullable', 'string', 'max:80'],
            'vehicle_color' => ['nullable', 'string', 'max:40'],
        ], [
            'vehicle_id.required' => 'Please select a vehicle type.',
            'vehicle_id.in' => 'Please select a valid vehicle type.',
            'plate_number.required' => 'Please enter your plate number.',
            'plate_number.min' => 'Please enter a valid plate number.',
            'plate_number.regex' => 'Plate number may only contain letters, numbers, spaces, and hyphens.',
        ]);

        $validated = $validator->validate();
        $plate = PlateLookup::normalize($validated['plate_number']);

        if ($plate === '') {
            throw ValidationException::withMessages([
                'plate_number' => 'Please enter a valid plate number.',
            ]);
        }

        return [
            'vehicle_id' => (int) $validated['vehicle_id'],
            'plate_number' => $plate,
            'vehicle_model' => trim((string) ($validated['vehicle_model'] ?? '')) ?: null,
            'vehicle_color' => trim((string) ($validated['vehicle_color'] ?? '')) ?: null,
        ];
    }

    /**
     * Class: App\Services\UserVehicleService.
     *
     * assertOwned — Checks the owned.
     *
     */
    private function assertOwned(User $user, UserVehicle $vehicle): void
    {
        if ((int) $vehicle->user_id !== (int) $user->id) {
            abort(403);
        }
    }

    /**
     * Class: App\Services\UserVehicleService.
     *
     * assertPlateAvailable — Checks the plate available.
     *
     */
    private function assertPlateAvailable(string $plate, int $userId, ?int $ignoreVehicleId = null): void
    {
        $ownedDuplicate = UserVehicle::query()
            ->where('user_id', $userId)
            ->when($ignoreVehicleId, fn ($q) => $q->where('id', '<>', $ignoreVehicleId))
            ->get()
            ->first(fn (UserVehicle $row) => PlateLookup::normalize((string) $row->plate_number) === $plate);

        if ($ownedDuplicate) {
            throw ValidationException::withMessages([
                'plate_number' => 'You already registered this plate number.',
            ]);
        }

        $otherUserVehicle = UserVehicle::query()
            ->where('user_id', '<>', $userId)
            ->get()
            ->first(fn (UserVehicle $row) => PlateLookup::normalize((string) $row->plate_number) === $plate);

        if ($otherUserVehicle) {
            throw ValidationException::withMessages([
                'plate_number' => 'This plate number is already registered to another account.',
            ]);
        }

        $otherUser = User::query()
            ->where('id', '<>', $userId)
            ->whereNotNull('plate_number')
            ->where('plate_number', '!=', '')
            ->get()
            ->first(fn (User $other) => PlateLookup::normalize((string) $other->plate_number) === $plate);

        if ($otherUser) {
            throw ValidationException::withMessages([
                'plate_number' => 'This plate number is already registered to another account.',
            ]);
        }
    }
}
