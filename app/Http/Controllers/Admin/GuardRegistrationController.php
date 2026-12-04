<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Admin/GuardRegistrationController.php
| Class    : App\Http\Controllers\Admin\GuardRegistrationController
| URLs that call this class (open the route file and find the path):
|   GET /admin/guards/create → create() | name: admin.guards.create | role: Admin | routes/web.php
|   POST /admin/guards → store() | name: admin.guards.store | role: Admin | routes/web.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\User  →  app/Models/User.php
|   App\Services\NavigationService  →  app/Services/NavigationService.php
|   App\Services\SequenceService  →  app/Services/SequenceService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Admin\GuardRegistrationController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NavigationService;
use App\Services\SequenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class GuardRegistrationController extends Controller
{
    /**
     * Class: App\Http\Controllers\Admin\GuardRegistrationController.
     *
     * create — Shows the form for a new record.
     *
     * Route: GET /admin/guards/create (admin.guards.create), Admin only.
     */
    public function create(): RedirectResponse
    {
        return redirect()->route('admin.settings', ['section' => 'admins']);
    }

    /**
     * Class: App\Http\Controllers\Admin\GuardRegistrationController.
     *
     * store — Saves what was submitted on the form. submitted on the form.
     *
     * Route: POST /admin/guards (admin.guards.store), Admin only.
     */
    public function store(Request $request): RedirectResponse
    {
        $guardCount = User::query()
            ->where('user_role_id', NavigationService::ROLE_GUARD)
            ->count();

        if ($guardCount >= NavigationService::MAX_GUARD_ACCOUNTS) {
            return back()
                ->withInput()
                ->with('error', 'Maximum of '.NavigationService::MAX_GUARD_ACCOUNTS.' guard accounts reached.');
        }

        // Settings modal posts "name"; the dedicated page posts "fullname".
        if (! $request->filled('fullname') && $request->filled('name')) {
            $request->merge([
                'fullname' => trim((string) $request->input('name')),
            ]);
        }

        $validated = $request->validate([
            'fullname' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email:rfc,dns',
                'max:100',
                Rule::unique(User::class, 'email'),
            ],
            'phone_number' => ['required', 'string', 'max:20'],
            'id_number' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9]+$/', Rule::unique(User::class, 'id_number')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'fullname.required' => 'Please enter the guard\'s full name.',
            'email.required' => 'Please enter an email address.',
            'email.email' => 'Please enter a valid email address with a working domain (format and DNS check).',
            'email.unique' => 'This email address is already registered.',
            'phone_number.required' => 'Please enter a phone number.',
            'id_number.required' => 'Please enter an ID number.',
            'id_number.unique' => 'This ID number is already registered.',
            'password.confirmed' => 'Password confirmation does not match.',
        ]);

        User::query()->create([
            'id' => SequenceService::next('users'),
            'fullname' => $validated['fullname'],
            'email' => $validated['email'],
            'phone_number' => $validated['phone_number'],
            'password' => Hash::make($validated['password']),
            'user_role_id' => NavigationService::ROLE_GUARD,
            'id_number' => $validated['id_number'],
            'plate_number' => 'N/A',
            'profile_pic' => 'default_avatar.png',
            'driver_license' => 'N/A',
            'or_cr_photo' => 'N/A',
            'status' => User::STATUS_GRANTED,
            'Gate_access' => User::GATE_ACCESS_GRANTED,
            'strike_count' => 0,
            'email_verified_at' => now(),
            'created_at' => now(),
        ]);

        return redirect()
            ->route('admin.settings', ['section' => 'admins'])
            ->with('success', 'Guard account created successfully.');
    }
}
