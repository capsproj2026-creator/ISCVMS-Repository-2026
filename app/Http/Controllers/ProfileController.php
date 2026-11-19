<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/ProfileController.php
| Class    : App\Http\Controllers\ProfileController
| URLs that call this class (open the route file and find the path):
|   GET /profile → edit() | name: profile.edit | routes/web.php
|   POST /profile → update() | name: profile.update | routes/web.php
| Views or Blade templates this class opens or includes:
|   profile.edit  →  resources/views/profile/edit.blade.php
| Other project classes used by this file:
|   App\Models\User  →  app/Models/User.php
|   App\Models\UserVehicle  →  app/Models/UserVehicle.php
|   App\Models\Vehicle  →  app/Models/Vehicle.php
|   App\Support\PasswordRules  →  app/Support/PasswordRules.php
|   App\Support\SafeUpload  →  app/Support/SafeUpload.php
|   App\Services\NavigationService  →  app/Services/NavigationService.php
|   App\Services\UserVehicleService  →  app/Services/UserVehicleService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\ProfileController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserVehicle;
use App\Models\Vehicle;
use App\Support\PasswordRules;
use App\Support\SafeUpload;
use App\Services\NavigationService;
use App\Services\UserVehicleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    // No direct URL in routes/web.php or routes/api.php. Another method in this class, or another PHP file, calls this.
    /**
     * Class: App\Http\Controllers\ProfileController.
     *
     * __construct — Sets up a new ProfileController object with the values passed in.
     */
    public function __construct(private readonly UserVehicleService $vehicles)
    {
    }

    /**
     * Class: App\Http\Controllers\ProfileController.
     *
     * edit — Opens the profile page.
     *
     * Route: GET /profile (profile.edit).
     */
    public function edit(): View
    {
        $user = Auth::user();
        $user?->load('role');
        $roleName = strtolower((string) ($user?->role?->role_name ?? ''));
        $canManageVehicles = in_array($roleName, ['student', 'staff'], true);

        return view('profile.edit', [
            'user' => $user,
            'vehicles' => Vehicle::query()->orderBy('id')->get(),
            'userVehicles' => $canManageVehicles ? $this->vehicles->listFor($user) : collect(),
            'canManageVehicles' => $canManageVehicles,
            'dashboardRoute' => NavigationService::dashboardRouteFor($user),
        ]);
    }

    /**
     * Class: App\Http\Controllers\ProfileController.
     *
     * update — Saves edits from the form.
     *
     * Route: POST /profile (profile.update).
     */
    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $user?->loadMissing('role');
        $roleName = strtolower((string) ($user?->role?->role_name ?? ''));
        $canManageVehicles = in_array($roleName, ['student', 'staff'], true);

        if (! $canManageVehicles && (
            $request->has('add_vehicle')
            || $request->has('update_vehicle')
            || $request->has('remove_vehicle')
            || $request->has('make_primary_vehicle')
        )) {
            return back()->with('error', 'Vehicle registration is only available for students and staff.');
        }

        if ($request->has('update_profile')) {
            $validated = $request->validate([
                'fullname' => ['required', 'string', 'max:100'],
                'phone_number' => ['required', 'string', 'max:20'],
                'email' => [
                    'required',
                    'email:rfc,dns',
                    'max:100',
                    function ($attribute, $value, $fail) use ($user) {
                        $exists = User::query()
                            ->where('email', $value)
                            ->where('id', '<>', $user->id)
                            ->exists();

                        if ($exists) {
                            $fail('This email address is already registered.');
                        }
                    },
                ],
                'profile_pic' => ['nullable', 'image', 'max:5120'],
                'address' => ['nullable', 'string', 'max:255'],
            ], [
                'email.required' => 'Please enter your email address.',
                'email.email' => 'Please enter a valid email address with a working domain (format and DNS check).',
            ]);

            $emailChanged = strcasecmp((string) $user->email, (string) $validated['email']) !== 0;

            $data = [
                'fullname' => $validated['fullname'],
                'phone_number' => $validated['phone_number'],
                'email' => $validated['email'],
                'address' => mb_strtoupper(trim((string) ($validated['address'] ?? '')), 'UTF-8') ?: null,
            ];

            if ($request->hasFile('profile_pic')) {
                $oldPic = (string) ($user->profile_pic ?? '');
                $data['profile_pic'] = SafeUpload::store(
                    $request->file('profile_pic'),
                    'uploads/profile',
                    'PROF',
                    'public'
                );
                if ($oldPic !== '' && ! in_array($oldPic, ['default_avatar.png', 'N/A'], true)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete('uploads/profile/'.$oldPic);
                }
            }

            if ($emailChanged) {
                if (RateLimiter::tooManyAttempts('profile-email:'.$user->id, 6)) {
                    throw ValidationException::withMessages([
                        'email' => 'Too many email changes. Please wait a minute and try again.',
                    ]);
                }

                $data['email_verified_at'] = null;
            }

            $user->update($data);

            if ($emailChanged) {
                RateLimiter::hit('profile-email:'.$user->id, 60);

                $user->sendEmailVerificationNotification();

                return redirect()
                    ->route('verification.notice')
                    ->with('success', 'Profile updated. Please verify your new email address before continuing.');
            }

            return back()->with('success', 'Profile updated successfully!');
        }

        if ($request->has('add_vehicle')) {
            $this->vehicles->add($user, $request->only(['vehicle_id', 'plate_number', 'vehicle_model', 'vehicle_color']));

            return back()->with('success', 'Vehicle added successfully!');
        }

        if ($request->has('update_vehicle')) {
            $vehicle = $this->findOwnedVehicle($user, (int) $request->input('user_vehicle_id'));
            $this->vehicles->update($user, $vehicle, $request->only(['vehicle_id', 'plate_number', 'vehicle_model', 'vehicle_color']));

            return back()->with('success', 'Vehicle updated successfully!');
        }

        if ($request->has('remove_vehicle')) {
            $vehicle = $this->findOwnedVehicle($user, (int) $request->input('user_vehicle_id'));
            $this->vehicles->remove($user, $vehicle);

            return back()->with('success', 'Vehicle removed from your account.');
        }

        if ($request->has('make_primary_vehicle')) {
            $vehicle = $this->findOwnedVehicle($user, (int) $request->input('user_vehicle_id'));
            $this->vehicles->makePrimary($user, $vehicle);

            return back()->with('success', 'Primary vehicle updated.');
        }

        if ($request->has('change_password')) {
            $validated = $request->validate([
                'current_password' => ['required'],
                'new_password' => array_merge(PasswordRules::requiredWithoutConfirmed(), ['confirmed']),
            ], [
                'new_password.confirmed' => 'Password confirmation does not match.',
            ]);

            if (! password_verify($validated['current_password'], $user->password)) {
                return back()->with('error', 'Incorrect current password.');
            }

            if (password_verify($validated['new_password'], $user->password)) {
                throw ValidationException::withMessages([
                    'new_password' => 'New password must be different from your current password.',
                ]);
            }

            $user->update(['password' => Hash::make($validated['new_password'])]);

            return back()->with('success', 'Password updated successfully!');
        }

        return back();
    }

    /**
     * Class: App\Http\Controllers\ProfileController.
     *
     * findOwnedVehicle — Finds the owned vehicle.
     *
     */
    private function findOwnedVehicle(User $user, int $id): UserVehicle
    {
        $vehicle = UserVehicle::query()->find($id);
        if (! $vehicle || (int) $vehicle->user_id !== (int) $user->id) {
            abort(404);
        }

        return $vehicle;
    }
}
