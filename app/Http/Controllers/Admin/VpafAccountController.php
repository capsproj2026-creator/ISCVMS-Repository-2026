<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Admin/VpafAccountController.php
| Class    : App\Http\Controllers\Admin\VpafAccountController
| URLs that call this class (open the route file and find the path):
|   GET /admin/vpaf-accounts → create() | name: admin.vpaf.create | role: Admin | routes/web.php
|   POST /admin/vpaf-accounts → store() | name: admin.vpaf.store | role: Admin | routes/web.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\User  →  app/Models/User.php
|   App\Services\NavigationService  →  app/Services/NavigationService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Admin\VpafAccountController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NavigationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class VpafAccountController extends Controller
{
    /**
     * Class: App\Http\Controllers\Admin\VpafAccountController.
     *
     * create — Shows the form for a new record.
     *
     * Route: GET /admin/vpaf-accounts (admin.vpaf.create), Admin only.
     */
    public function create(): RedirectResponse
    {
        return redirect()->route('admin.settings', ['section' => 'admins']);
    }

    /**
     * Class: App\Http\Controllers\Admin\VpafAccountController.
     *
     * store — Saves what was submitted on the form.
     *
     * Route: POST /admin/vpaf-accounts (admin.vpaf.store), Admin only.
     */
    public function store(Request $request): RedirectResponse
    {
        $vpafCount = User::query()
            ->where('user_role_id', NavigationService::ROLE_VPAF)
            ->count();

        if ($vpafCount >= NavigationService::MAX_VPAF_ACCOUNTS) {
            return back()
                ->withInput()
                ->with('error', 'Maximum of '.NavigationService::MAX_VPAF_ACCOUNTS.' VPAF account reached.');
        }

        if (! $request->filled('fullname') && $request->filled('name')) {
            $request->merge([
                'fullname' => trim((string) $request->input('name')),
            ]);
        }

        $validated = $request->validate([
            'fullname' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc,dns', 'max:100', Rule::unique(User::class, 'email')],
            'phone_number' => ['required', 'string', 'max:20'],
            'id_number' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9]+$/', Rule::unique(User::class, 'id_number')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::query()->create([
            'fullname' => $validated['fullname'],
            'email' => $validated['email'],
            'phone_number' => $validated['phone_number'],
            'password' => Hash::make($validated['password']),
            'user_role_id' => NavigationService::ROLE_VPAF,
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
            ->with('success', 'VPAF account created. That user can sign in and approve endorsements.');
    }
}
