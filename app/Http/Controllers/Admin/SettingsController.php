<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Admin/SettingsController.php
| Class    : App\Http\Controllers\Admin\SettingsController
| URLs that call this class (open the route file and find the path):
|   GET /admin/settings → index() | name: admin.settings | role: Admin | routes/web.php
|   POST /admin/settings/general → updateGeneral() | name: admin.settings.general | role: Admin | routes/web.php
|   POST /admin/settings/general/save → saveGeneralInfo() | name: admin.settings.general.save | role: Admin | routes/web.php
|   POST /admin/settings/general/add → storeGeneralInfo() | name: admin.settings.general.store | role: Admin | routes/web.php
|   PUT /admin/settings/general/{id} → updateGeneralInfo() | name: admin.settings.general.update | role: Admin | routes/web.php
|   DELETE /admin/settings/general/{id} → destroyGeneralInfo() | name: admin.settings.general.destroy | role: Admin | routes/web.php
|   POST /admin/settings/system → updateSystemInfo() | name: admin.settings.system | role: Admin | routes/web.php
|   POST /admin/settings/preferences → updatePreferences() | name: admin.settings.preferences | role: Admin | routes/web.php
|   POST /admin/settings/admins → storeAdmin() | name: admin.settings.admins.store | role: Admin | routes/web.php
|   DELETE /admin/settings/staff/{id} → destroyStaffUser() | name: admin.settings.staff.destroy | role: Admin | routes/web.php
|   POST /admin/settings/parking/add → storeParkingRule() | name: admin.settings.parking.store | role: Admin | routes/web.php
|   POST /admin/settings/parking/save → saveParkingRules() | name: admin.settings.parking.save | role: Admin | routes/web.php
|   PUT /admin/settings/parking/{id} → updateParkingRule() | name: admin.settings.parking.update | role: Admin | routes/web.php
|   POST /admin/settings/parking/{id}/toggle → toggleParkingRule() | name: admin.settings.parking.toggle | role: Admin | routes/web.php
|   DELETE /admin/settings/parking/{id} → destroyParkingRule() | name: admin.settings.parking.destroy | role: Admin | routes/web.php
|   POST /admin/settings/stalled/add → storeStalledVehicle() | name: admin.settings.stalled.store | role: Admin | routes/web.php
|   POST /admin/settings/stalled/save → saveStalledVehicles() | name: admin.settings.stalled.save | role: Admin | routes/web.php
|   PUT /admin/settings/stalled/{id} → updateStalledVehicle() | name: admin.settings.stalled.update | role: Admin | routes/web.php
|   DELETE /admin/settings/stalled/{id} → destroyStalledVehicle() | name: admin.settings.stalled.destroy | role: Admin | routes/web.php
|   POST /admin/settings/violations/add → storeViolationType() | name: admin.settings.violations.store | role: Admin | routes/web.php
|   POST /admin/settings/violations/save → saveViolationTypes() | name: admin.settings.violations.save | role: Admin | routes/web.php
|   PUT /admin/settings/violations/{id} → updateViolationType() | name: admin.settings.violations.update | role: Admin | routes/web.php
|   POST /admin/settings/violations/{id}/toggle → toggleViolationType() | name: admin.settings.violations.toggle | role: Admin | routes/web.php
|   DELETE /admin/settings/violations/{id} → destroyViolationType() | name: admin.settings.violations.destroy | role: Admin | routes/web.php
| Views or Blade templates this class opens or includes:
|   admin.settings  →  resources/views/admin/settings.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\GeneralInformation  →  app/Models/GeneralInformation.php
|   App\Models\Notification  →  app/Models/Notification.php
|   App\Models\ParkingRule  →  app/Models/ParkingRule.php
|   App\Models\StalledVehicle  →  app/Models/StalledVehicle.php
|   App\Models\User  →  app/Models/User.php
|   App\Models\ViolationType  →  app/Models/ViolationType.php
|   App\Services\NavigationService  →  app/Services/NavigationService.php
|   App\Services\RolePermissionService  →  app/Services/RolePermissionService.php
|   App\Services\SequenceService  →  app/Services/SequenceService.php
|   App\Services\SystemHealthService  →  app/Services/SystemHealthService.php
|   App\Services\SystemSettingService  →  app/Services/SystemSettingService.php
|   App\Support\CampusParkingPolicy  →  app/Support/CampusParkingPolicy.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Admin\SettingsController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GeneralInformation;
use App\Models\Notification;
use App\Models\ParkingRule;
use App\Models\StalledVehicle;
use App\Models\User;
use App\Models\ViolationType;
use App\Services\NavigationService;
use App\Services\RolePermissionService;
use App\Services\SequenceService;
use App\Services\SystemHealthService;
use App\Services\SystemSettingService;
use App\Support\CampusParkingPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /** @var list<string> */
    private const SECTIONS = ['general', 'admins', 'notifications', 'violations', 'access', 'policy', 'health'];

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * index — Opens the settings page.
     *
     * Route: GET /admin/settings (admin.settings), Admin only.
     */
    public function index(Request $request, SystemSettingService $settings, RolePermissionService $permissions): View
    {
        $section = (string) $request->query('section', 'general');

        if (in_array($section, ['parking', 'guards', 'vpaf'], true)) {
            $section = $section === 'parking' ? 'access' : 'admins';
        }

        if (! in_array($section, self::SECTIONS, true)) {
            $section = 'general';
        }

        if ($section === 'violations') {
            \App\Support\TrafficViolations::syncToDatabase();
        }

        return view('admin.settings', [
            'section' => $section,
            'systemSettings' => $settings->all(),
            'timezoneOptions' => $settings->timezoneOptions(),
            'generalInfo' => GeneralInformation::query()->orderBy('id')->get(),
            'parkingRules' => ParkingRule::query()->orderBy('id')->get(),
            'stalledVehicles' => StalledVehicle::query()->orderBy('id')->get(),
            'violationTypes' => ViolationType::query()->orderBy('id')->get(),
            'policyStaticSections' => CampusParkingPolicy::staticSections(),
            'adminUsers' => User::query()
                ->where('user_role_id', NavigationService::ROLE_ADMIN)
                ->orderBy('name')
                ->get(),
            'staffUsers' => User::query()
                ->with('role')
                ->whereIn('user_role_id', [
                    NavigationService::ROLE_ADMIN,
                    NavigationService::ROLE_GUARD,
                    NavigationService::ROLE_VPAF,
                ])
                ->orderBy('user_role_id')
                ->orderBy('name')
                ->get(),
            'adminAccountCount' => User::query()->where('user_role_id', NavigationService::ROLE_ADMIN)->count(),
            'guardAccountCount' => User::query()->where('user_role_id', NavigationService::ROLE_GUARD)->count(),
            'vpafAccountCount' => User::query()->where('user_role_id', NavigationService::ROLE_VPAF)->count(),
            'maxAdminAccounts' => NavigationService::MAX_ADMIN_ACCOUNTS,
            'maxGuardAccounts' => NavigationService::MAX_GUARD_ACCOUNTS,
            'maxVpafAccounts' => NavigationService::MAX_VPAF_ACCOUNTS,
            'rolePermissionService' => $permissions,
            'healthSnapshot' => $section === 'health' ? app(SystemHealthService::class)->snapshot() : null,
        ]);
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * updateSystemInfo — Saves changes to the system info. the system info.
     *
     * Route: POST /admin/settings/system (admin.settings.system), Admin only.
     */
    public function updateSystemInfo(Request $request, SystemSettingService $settings): RedirectResponse
    {
        $validated = $request->validate([
            'campus_name' => ['required', 'string', 'max:255'],
            'timezone' => ['required', 'timezone:all'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
        ]);

        $settings->update($validated);

        $timezone = $validated['timezone'];
        config(['app.timezone' => $timezone]);
        date_default_timezone_set($timezone);

        return back()->with('success', 'System information updated.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * updatePreferences — Saves changes to the preferences. the preferences.
     *
     * Used by: web.php.
     *
     * Route: POST /admin/settings/preferences (admin.settings.preferences), Admin only.
     */
    public function updatePreferences(Request $request, SystemSettingService $settings): RedirectResponse
    {
        $settings->update([
            'auto_lock_on_3rd_violation' => $request->boolean('auto_lock_on_3rd_violation'),
            'send_violation_notifications' => $request->boolean('send_violation_notifications'),
            'enable_visitor_time_limits' => $request->boolean('enable_visitor_time_limits'),
            'require_photo_evidence' => $request->boolean('require_photo_evidence'),
        ]);

        return back()->with('success', 'System preferences updated.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * updateGeneral — Saves changes to the general.
     *
     * Used by: web.php.
     *
     * Route: POST /admin/settings/general (admin.settings.general), Admin only.
     */
    public function updateGeneral(Request $request): RedirectResponse
    {
        return $this->saveGeneralInfo($request);
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * saveGeneralInfo — Saves the general info.
     *
     * Used by: web.php.
     *
     * Route: POST /admin/settings/general/save (admin.settings.general.save), Admin only.
     */
    public function saveGeneralInfo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'active' => ['nullable', 'array'],
            'active.*' => ['integer'],
        ]);

        $activeIds = collect($validated['active'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        GeneralInformation::query()
            ->orderBy('id')
            ->get()
            ->each(function (GeneralInformation $info) use ($activeIds): void {
                $shouldBeActive = in_array((int) $info->id, $activeIds, true);
                $nextStatus = $shouldBeActive ? 'Active' : 'Inactive';

                if (($info->isActive() && $shouldBeActive) || (! $info->isActive() && ! $shouldBeActive)) {
                    return;
                }

                $info->update(['status' => $nextStatus]);
            });

        return redirect()
            ->route('admin.settings', ['section' => 'notifications'])
            ->with('success', 'General Information saved.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * storeGeneralInfo — Saves the general info.
     *
     * Used by: web.php.
     *
     * Route: POST /admin/settings/general/add (admin.settings.general.store), Admin only.
     */
    public function storeGeneralInfo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $description = trim($validated['description']);

        GeneralInformation::query()->create([
            'id' => SequenceService::next('general_informations'),
            'description' => $description,
            'status' => 'Active',
        ]);

        $this->fanOutCampusNotice('General Information Updated', $description);

        return redirect()
            ->route('admin.settings', ['section' => 'notifications'])
            ->with('success', 'General Information item added.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * updateGeneralInfo — Saves changes to the general info. the general info.
     *
     * Used by: web.php.
     *
     * Route: PUT /admin/settings/general/{id} (admin.settings.general.update), Admin only.
     */
    public function updateGeneralInfo(Request $request, int $id): RedirectResponse
    {
        $info = GeneralInformation::query()->where('id', $id)->firstOrFail();

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $description = trim($validated['description']);

        if ((string) $info->description !== $description) {
            $info->update(['description' => $description]);
            $this->fanOutCampusNotice('General Information Updated', $description);
        }

        return redirect()
            ->route('admin.settings', ['section' => 'notifications'])
            ->with('success', 'General Information item updated.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * destroyGeneralInfo — Deletes the general info.
     *
     * Used by: web.php.
     *
     * Route: DELETE /admin/settings/general/{id} (admin.settings.general.destroy), Admin only.
     */
    public function destroyGeneralInfo(int $id): RedirectResponse
    {
        $info = GeneralInformation::query()->where('id', $id)->firstOrFail();
        $info->delete();

        return redirect()
            ->route('admin.settings', ['section' => 'notifications'])
            ->with('success', 'General Information item deleted.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * fanOutCampusNotice — Fan Out Campus Notice.
     * campus notice.
     */
    private function fanOutCampusNotice(string $title, string $message): void
    {
        $message = trim($message);
        if ($message === '') {
            return;
        }

        $userIds = User::query()
            ->whereIn('user_role_id', [
                NavigationService::ROLE_STUDENT,
                NavigationService::ROLE_STAFF,
            ])
            ->where('status', User::STATUS_GRANTED)
            ->pluck('id');

        $senderId = auth()->id();
        $now = now();

        foreach ($userIds as $userId) {
            Notification::query()->create([
                'user_id' => (int) $userId,
                'sender_id' => $senderId,
                'title' => $title,
                'message' => $message,
                'type' => 'General',
                'is_read' => false,
                'created_at' => $now,
            ]);
        }
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * storeAdmin — Saves the admin.
     *
     * Used by: web.php.
     *
     * Route: POST /admin/settings/admins (admin.settings.admins.store), Admin only.
     */
    public function storeAdmin(Request $request): RedirectResponse
    {
        $adminCount = User::query()
            ->where('user_role_id', NavigationService::ROLE_ADMIN)
            ->count();

        if ($adminCount >= NavigationService::MAX_ADMIN_ACCOUNTS) {
            return back()
                ->withInput()
                ->with('error', 'Maximum of '.NavigationService::MAX_ADMIN_ACCOUNTS.' admin accounts reached.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email:rfc,dns',
                'max:100',
                Rule::unique(User::class, 'email'),
            ],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'id_number' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9]+$/', Rule::unique(User::class, 'id_number')],
            'job_title' => ['nullable', 'string', Rule::in(['Admin', 'Security Head'])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::query()->create([
            'id' => SequenceService::next('users'),
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone_number' => $validated['phone_number'] ?? '',
            'password' => Hash::make($validated['password']),
            'user_role_id' => NavigationService::ROLE_ADMIN,
            'job_title' => $validated['job_title'] ?? 'Admin',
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
            ->with('success', 'Admin user created.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * destroyStaffUser — Deletes the staff user.
     *
     * Route: DELETE /admin/settings/staff/{id} (admin.settings.staff.destroy), Admin only.
     */
    public function destroyStaffUser(Request $request, int $id): RedirectResponse
    {
        $user = User::query()
            ->whereIn('user_role_id', [
                NavigationService::ROLE_ADMIN,
                NavigationService::ROLE_GUARD,
                NavigationService::ROLE_VPAF,
            ])
            ->where('id', $id)
            ->firstOrFail();

        if ((int) $user->id === (int) $request->user()->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ((int) $user->user_role_id === NavigationService::ROLE_ADMIN) {
            $adminCount = User::query()
                ->where('user_role_id', NavigationService::ROLE_ADMIN)
                ->count();

            if ($adminCount <= 1) {
                return back()->with('error', 'At least one admin account must remain.');
            }
        }

        $user->delete();

        return redirect()
            ->route('admin.settings', ['section' => 'admins'])
            ->with('success', 'User removed.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * storeParkingRule — Saves the parking rule.
     *
     * Route: POST /admin/settings/parking/add (admin.settings.parking.store), Admin only.
     */
    public function storeParkingRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'description' => ['required', 'string', 'max:2000'],
        ]);

        ParkingRule::query()->create([
            'id' => SequenceService::next('parking_rules'),
            'description' => $validated['description'],
            'status' => 'Active',
        ]);

        return redirect()
            ->route('admin.settings', ['section' => 'access'])
            ->with('success', 'Parking access rule added.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * updateParkingRule — Saves changes to the parking rule. the parking rule.
     *
     * Used by: web.php.
     *
     * Route: PUT /admin/settings/parking/{id} (admin.settings.parking.update), Admin only.
     */
    public function updateParkingRule(Request $request, int $id): RedirectResponse
    {
        $rule = ParkingRule::query()->where('id', $id)->firstOrFail();

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $rule->update([
            'description' => $validated['description'],
        ]);

        return redirect()
            ->route('admin.settings', ['section' => 'access'])
            ->with('success', 'Parking access rule updated.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * toggleParkingRule — Toggle Parking Rule. parking rule.
     *
     * Used by: web.php.
     *
     * Route: POST /admin/settings/parking/{id}/toggle (admin.settings.parking.toggle), Admin only.
     */
    public function toggleParkingRule(int $id): RedirectResponse
    {
        $rule = ParkingRule::query()->where('id', $id)->firstOrFail();

        $rule->update([
            'status' => $rule->isActive() ? 'Inactive' : 'Active',
        ]);

        return redirect()
            ->route('admin.settings', ['section' => 'access'])
            ->with('success', 'Parking access rule status updated.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * saveParkingRules — Saves the parking rules.
     *
     * Used by: web.php.
     *
     * Route: POST /admin/settings/parking/save (admin.settings.parking.save), Admin only.
     */
    public function saveParkingRules(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'active' => ['nullable', 'array'],
            'active.*' => ['integer'],
        ]);

        $activeIds = collect($validated['active'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        ParkingRule::query()
            ->orderBy('id')
            ->get()
            ->each(function (ParkingRule $rule) use ($activeIds): void {
                $shouldBeActive = in_array((int) $rule->id, $activeIds, true);
                $nextStatus = $shouldBeActive ? 'Active' : 'Inactive';

                if (($rule->isActive() && $shouldBeActive) || (! $rule->isActive() && ! $shouldBeActive)) {
                    return;
                }

                $rule->update(['status' => $nextStatus]);
            });

        return redirect()
            ->route('admin.settings', ['section' => 'access'])
            ->with('success', 'Parking access rules saved.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * destroyParkingRule — Deletes the parking rule.
     *
     * Used by: web.php.
     *
     * Route: DELETE /admin/settings/parking/{id} (admin.settings.parking.destroy), Admin only.
     */
    public function destroyParkingRule(int $id): RedirectResponse
    {
        $rule = ParkingRule::query()->where('id', $id)->firstOrFail();
        $rule->delete();

        return redirect()
            ->route('admin.settings', ['section' => 'access'])
            ->with('success', 'Parking access rule deleted.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * storeStalledVehicle — Saves the stalled vehicle. stalled vehicle.
     *
     * Used by: web.php.
     *
     * Route: POST /admin/settings/stalled/add (admin.settings.stalled.store), Admin only.
     */
    public function storeStalledVehicle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'description' => ['required', 'string', 'max:2000'],
        ]);

        StalledVehicle::query()->create([
            'id' => SequenceService::next('stalled_vehicles'),
            'description' => trim($validated['description']),
            'status' => 'Active',
        ]);

        return redirect()
            ->route('admin.settings', ['section' => 'access'])
            ->with('success', 'Stalled Vehicles item added.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * updateStalledVehicle — Saves changes to the stalled vehicle. to the stalled vehicle.
     *
     * Used by: web.php.
     *
     * Route: PUT /admin/settings/stalled/{id} (admin.settings.stalled.update), Admin only.
     */
    public function updateStalledVehicle(Request $request, int $id): RedirectResponse
    {
        $item = StalledVehicle::query()->where('id', $id)->firstOrFail();

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $item->update([
            'description' => trim($validated['description']),
        ]);

        return redirect()
            ->route('admin.settings', ['section' => 'access'])
            ->with('success', 'Stalled Vehicles item updated.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * saveStalledVehicles — Saves the stalled vehicles. stalled vehicles.
     *
     * Used by: web.php.
     *
     * Route: POST /admin/settings/stalled/save (admin.settings.stalled.save), Admin only.
     */
    public function saveStalledVehicles(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'active' => ['nullable', 'array'],
            'active.*' => ['integer'],
        ]);

        $activeIds = collect($validated['active'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        StalledVehicle::query()
            ->orderBy('id')
            ->get()
            ->each(function (StalledVehicle $item) use ($activeIds): void {
                $shouldBeActive = in_array((int) $item->id, $activeIds, true);
                $nextStatus = $shouldBeActive ? 'Active' : 'Inactive';

                if (($item->isActive() && $shouldBeActive) || (! $item->isActive() && ! $shouldBeActive)) {
                    return;
                }

                $item->update(['status' => $nextStatus]);
            });

        return redirect()
            ->route('admin.settings', ['section' => 'access'])
            ->with('success', 'Stalled Vehicles saved.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * destroyStalledVehicle — Deletes the stalled vehicle. stalled vehicle.
     *
     * Used by: web.php.
     *
     * Route: DELETE /admin/settings/stalled/{id} (admin.settings.stalled.destroy), Admin only.
     */
    public function destroyStalledVehicle(int $id): RedirectResponse
    {
        $item = StalledVehicle::query()->where('id', $id)->firstOrFail();
        $item->delete();

        return redirect()
            ->route('admin.settings', ['section' => 'access'])
            ->with('success', 'Stalled Vehicles item deleted.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * storeViolationType — Saves the violation type. violation type.
     *
     * Used by: web.php.
     *
     * Route: POST /admin/settings/violations/add (admin.settings.violations.store), Admin only.
     */
    public function storeViolationType(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'violation_name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:500'],
        ]);

        $name = trim($validated['violation_name']);
        if ($name === '') {
            return redirect()
                ->route('admin.settings', ['section' => 'violations'])
                ->withErrors(['violation_name' => 'Enter a violation name.']);
        }

        $taken = ViolationType::query()
            ->where('violation_name', $name)
            ->exists();
        if ($taken) {
            return redirect()
                ->route('admin.settings', ['section' => 'violations'])
                ->withErrors(['violation_name' => 'That violation type already exists.']);
        }

        $nextId = ((int) ViolationType::query()->max('id')) + 1;
        if ($nextId < 5) {
            $nextId = 5;
        }

        ViolationType::query()->create([
            'id' => $nextId,
            'violation_name' => $name,
            'description' => trim($validated['description']),
            'status' => 'Active',
        ]);

        return redirect()
            ->route('admin.settings', ['section' => 'violations'])
            ->with('success', 'Violation type added.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * updateViolationType — Saves changes to the violation type. to the violation type.
     *
     * Used by: web.php.
     *
     * Route: PUT /admin/settings/violations/{id} (admin.settings.violations.update), Admin only.
     */
    public function updateViolationType(Request $request, int $id): RedirectResponse
    {
        $type = ViolationType::query()->where('id', $id)->firstOrFail();
        $official = \App\Support\TrafficViolations::names();
        $isOfficial = in_array((string) $type->violation_name, $official, true);

        $validated = $request->validate([
            'violation_name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:500'],
        ]);

        $name = trim($validated['violation_name']);
        if ($isOfficial && ! in_array($name, $official, true)) {
            return redirect()
                ->route('admin.settings', ['section' => 'violations'])
                ->withErrors(['violation_name' => 'Official violation names cannot be changed.']);
        }

        $taken = ViolationType::query()
            ->where('violation_name', $name)
            ->where('id', '!=', $type->id)
            ->exists();
        if ($taken) {
            return redirect()
                ->route('admin.settings', ['section' => 'violations'])
                ->withErrors(['violation_name' => 'That violation type already exists.']);
        }

        $type->update([
            'violation_name' => $name,
            'description' => trim($validated['description']),
        ]);

        return redirect()
            ->route('admin.settings', ['section' => 'violations'])
            ->with('success', 'Violation type updated.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * toggleViolationType — Toggle Violation Type. violation type.
     *
     * Used by: web.php.
     *
     * Route: POST /admin/settings/violations/{id}/toggle (admin.settings.violations.toggle), Admin
     * only.
     */
    public function toggleViolationType(int $id): RedirectResponse
    {
        $type = ViolationType::query()->where('id', $id)->firstOrFail();
        $isActive = strcasecmp((string) ($type->status ?? ''), 'Active') === 0;

        $type->update([
            'status' => $isActive ? 'Inactive' : 'Active',
        ]);

        return redirect()
            ->route('admin.settings', ['section' => 'violations'])
            ->with('success', 'Violation type status updated.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * saveViolationTypes — Saves the violation types. violation types.
     *
     * Used by: web.php.
     *
     * Route: POST /admin/settings/violations/save (admin.settings.violations.save), Admin only.
     */
    public function saveViolationTypes(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'active' => ['nullable', 'array'],
            'active.*' => ['integer'],
        ]);

        $activeIds = collect($validated['active'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        ViolationType::query()
            ->orderBy('id')
            ->get()
            ->each(function (ViolationType $type) use ($activeIds): void {
                $isActive = strcasecmp((string) ($type->status ?? ''), 'Active') === 0;
                $shouldBeActive = in_array((int) $type->id, $activeIds, true);
                $nextStatus = $shouldBeActive ? 'Active' : 'Inactive';

                if (($isActive && $shouldBeActive) || (! $isActive && ! $shouldBeActive)) {
                    return;
                }

                $type->update(['status' => $nextStatus]);
            });

        return redirect()
            ->route('admin.settings', ['section' => 'violations'])
            ->with('success', 'Violation types saved.');
    }

    /**
     * Class: App\Http\Controllers\Admin\SettingsController.
     *
     * destroyViolationType — Deletes the violation type. violation type.
     *
     * Used by: web.php.
     *
     * Route: DELETE /admin/settings/violations/{id} (admin.settings.violations.destroy), Admin
     * only.
     */
    public function destroyViolationType(int $id): RedirectResponse
    {
        return redirect()
            ->route('admin.settings', ['section' => 'violations'])
            ->with('error', 'Official traffic violation types cannot be deleted.');
    }
}
