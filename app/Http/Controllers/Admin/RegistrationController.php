<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Admin/RegistrationController.php
| Class    : App\Http\Controllers\Admin\RegistrationController
| URLs that call this class (open the route file and find the path):
|   GET /admin/registrations → index() | name: admin.registrations | role: Admin | routes/web.php
|   POST /admin/registrations/{id}/approve → approve() | name: admin.registrations.approve | role: Admin | routes/web.php
|   POST /admin/registrations/{id}/decline → decline() | name: admin.registrations.decline | role: Admin | routes/web.php
|   POST /admin/registrations/{id}/revoke → revokeApproval() | name: admin.registrations.revoke | role: Admin | routes/web.php
| Views or Blade templates this class opens or includes:
|   admin.registrations  →  resources/views/admin/registrations.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Mail\RegistrationStatusMail  →  app/Mail/RegistrationStatusMail.php
|   App\Models\Notification  →  app/Models/Notification.php
|   App\Models\User  →  app/Models/User.php
|   App\Services\NavigationService  →  app/Services/NavigationService.php
|   App\Services\RemedialRfidService  →  app/Services/RemedialRfidService.php
|   App\Support\SearchHelper  →  app/Support/SearchHelper.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Admin\RegistrationController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\RegistrationStatusMail;
use App\Models\Notification;
use App\Models\User;
use App\Services\NavigationService;
use App\Services\RemedialRfidService;
use App\Support\SearchHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    /**
     * Class: App\Http\Controllers\Admin\RegistrationController.
     *
     * index — Opens the registrations page.
     *
     * Route: GET /admin/registrations (admin.registrations), Admin only.
     */
    public function index(Request $request): View
    {
        $status = $request->query('status', 'All');
        $registrationStatuses = [User::STATUS_PENDING, User::STATUS_GRANTED, User::STATUS_DENIED];
        $allowedFilters = array_merge(['All'], $registrationStatuses);

        if (! in_array($status, $allowedFilters, true)) {
            $status = 'All';
        }

        $search = trim((string) $request->query('search', ''));

        $roleFilter = $request->query('role', 'All');
        $allowedRoles = ['All', 'Student', 'Staff'];
        if (! in_array($roleFilter, $allowedRoles, true)) {
            $roleFilter = 'All';
        }

        // Status stays on the cards. This filter finds review work that cards do not cover.
        $reviewFilter = $request->query('review', 'All');
        $allowedReviews = ['All', 'ready', 'awaiting_email', 'incomplete', 'resubmitted', 'needs_correction'];
        if (! in_array($reviewFilter, $allowedReviews, true)) {
            $reviewFilter = 'All';
        }

        $sort = $request->query('sort', 'id');
        $allowedSorts = ['fullname', 'id_number', 'id', 'status'];
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'id';
        }

        $direction = strtolower((string) $request->query('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        $ownerRoles = [NavigationService::ROLE_STUDENT, NavigationService::ROLE_STAFF];
        $temporaryAccount = \App\Services\TemporaryRfidService::ACCOUNT_TEMPORARY;

        $pendingCount = User::query()
            ->where('status', User::STATUS_PENDING)
            ->whereIn('user_role_id', $ownerRoles)
            ->count();
        $approvedCount = User::query()
            ->where('status', User::STATUS_GRANTED)
            ->whereIn('user_role_id', $ownerRoles)
            ->count();
        $declinedCount = User::query()
            ->where('status', User::STATUS_DENIED)
            ->whereIn('user_role_id', $ownerRoles)
            ->count();

        $requestsQuery = User::query()->with('role')
            ->whereIn('user_role_id', $ownerRoles);

        if ($roleFilter === 'Student') {
            $requestsQuery->where('user_role_id', NavigationService::ROLE_STUDENT);
        } elseif ($roleFilter === 'Staff') {
            $requestsQuery->where('user_role_id', NavigationService::ROLE_STAFF);
        }

        if ($status === 'All') {
            $requestsQuery->whereIn('status', $registrationStatuses);
        } else {
            $requestsQuery->where('status', $status);
        }

        if ($reviewFilter === 'ready') {
            $requestsQuery->where('status', User::STATUS_PENDING)
                ->whereNotNull('email_verified_at')
                ->where(function ($q) use ($temporaryAccount) {
                    $q->whereNull('account_type')
                        ->orWhere('account_type', '!=', $temporaryAccount);
                });
        } elseif ($reviewFilter === 'awaiting_email') {
            $requestsQuery->where('status', User::STATUS_PENDING)
                ->whereNull('email_verified_at')
                ->where(function ($q) use ($temporaryAccount) {
                    $q->whereNull('account_type')
                        ->orWhere('account_type', '!=', $temporaryAccount);
                });
        } elseif ($reviewFilter === 'incomplete') {
            $requestsQuery->where('account_type', $temporaryAccount);
        } elseif ($reviewFilter === 'resubmitted') {
            $requestsQuery->where('status', User::STATUS_PENDING)
                ->whereNotNull('resubmitted_at');
        } elseif ($reviewFilter === 'needs_correction') {
            $requestsQuery->where('status', User::STATUS_DENIED)
                ->where('registration_state', User::REGISTRATION_DECLINED_REMEDIAL);
        }

        if ($search !== '') {
            $term = SearchHelper::escapeLike($search);
            $requestsQuery->where(function ($q) use ($term) {
                $q->where('fullname', 'like', "%{$term}%")
                    ->orWhere('id_number', 'like', "%{$term}%")
                    ->orWhere('plate_number', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
            });
        }

        $requestsQuery->orderBy($sort, $direction);

        return view('admin.registrations', [
            'statusFilter' => $status,
            'roleFilter' => $roleFilter,
            'reviewFilter' => $reviewFilter,
            'sort' => $sort,
            'direction' => $direction,
            'search' => $search,
            'allCount' => $pendingCount + $approvedCount + $declinedCount,
            'pendingCount' => $pendingCount,
            'approvedCount' => $approvedCount,
            'declinedCount' => $declinedCount,
            'requests' => $requestsQuery->paginate(10)->withQueryString(),
        ]);
    }

    /**
     * Class: App\Http\Controllers\Admin\RegistrationController.
     *
     * approve — Approves the this.
     *
     * Route: POST /admin/registrations/{id}/approve (admin.registrations.approve), Admin only.
     */
    public function approve(int $id): RedirectResponse
    {
        $user = User::query()->with('role')->findOrFail($id);

        if ($user->isTemporaryAccount()) {
            return redirect()
                ->route('admin.registrations', ['status' => User::STATUS_PENDING])
                ->with('error', 'This student or faculty has not completed registration yet.');
        }

        if ($user->status !== User::STATUS_PENDING) {
            return redirect()
                ->route('admin.registrations', ['status' => 'All'])
                ->with('error', 'This registration is no longer pending.');
        }

        if (! $user->hasVerifiedEmail()) {
            return redirect()
                ->route('admin.registrations', ['status' => User::STATUS_PENDING])
                ->with('error', 'Cannot approve until this user verifies their email address.');
        }

        $updates = [
            'status' => User::STATUS_GRANTED,
            'registration_state' => User::REGISTRATION_GRANTED,
            'declined_at' => null,
            'decline_remarks' => null,
            'decline_category' => null,
            'last_decline_remarks' => null,
            'remedial_expires_at' => null,
            'remedial_gate_enabled' => false,
        ];

        /*
         * TODO: Enable payment-gated approval later (do not ship a payment product yet).
         * When payment_status is not "paid", keep the account Pending and flash:
         * "Cannot approve until payment is recorded."
         * Follow-up: admin "Mark as paid" action that sets payment_status, payment_reference, paid_at.
         *
         * if (($user->payment_status ?? null) !== 'paid') {
         *     return redirect()
         *         ->route('admin.registrations', ['status' => 'All'])
         *         ->with('error', 'Cannot approve until payment is recorded.');
         * }
         */

        // Admins and guards receive portal + gate access immediately.
        if (in_array((int) $user->user_role_id, [
            NavigationService::ROLE_ADMIN,
            NavigationService::ROLE_GUARD,
        ], true)) {
            $updates['Gate_access'] = User::GATE_ACCESS_GRANTED;
        }

        $user->update($updates);

        // Notify the vehicle owner by email (Approved).
        $this->updateRegistrationStatus($user, 'Approved');

        $roleName = $user->role?->role_name ?? 'User';
        $gateGranted = ($user->fresh()?->Gate_access ?? $user->Gate_access) === User::GATE_ACCESS_GRANTED;
        $accessNote = $gateGranted
            ? 'You now have campus access.'
            : 'Campus entry is enabled after RFID / gate access is granted.';

        Notification::query()->create([
            'user_id' => $user->id,
            'sender_id' => auth()->id(),
            'title' => 'Account Approved',
            'message' => "Your account registration as {$roleName} has been approved. {$accessNote}",
            'type' => 'System',
            'is_read' => false,
            'created_at' => now(),
        ]);

        return redirect()
            ->route('admin.registrations', ['status' => 'All'])
            ->with('success', 'User approved.');
    }

    /**
     * Class: App\Http\Controllers\Admin\RegistrationController.
     *
     * revokeApproval — Revokes the approval.
     *
     * Used by: web.php.
     *
     * Route: POST /admin/registrations/{id}/revoke (admin.registrations.revoke), Admin only.
     */
    public function revokeApproval(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'reason.required' => 'Please enter a reason before removing this approval.',
            'reason.min' => 'Please enter a reason of at least 3 characters.',
        ]);

        $user = User::query()->with('role')->findOrFail($id);

        if ($user->isLocked() || ! $user->isCampusVehicleOwner()) {
            return redirect()
                ->route('admin.registrations', ['status' => User::STATUS_GRANTED])
                ->with('error', 'This account cannot have its approval removed here.');
        }

        if ($user->status !== User::STATUS_GRANTED) {
            return redirect()
                ->route('admin.registrations', ['status' => 'All'])
                ->with('error', 'Only an approved registration can be returned to pending.');
        }

        $reason = trim($validated['reason']);

        $user->update([
            'status' => User::STATUS_PENDING,
            'registration_state' => User::REGISTRATION_PENDING,
            'Gate_access' => User::GATE_ACCESS_PENDING,
            'rfid_uid' => null,
        ]);

        $message = "Your registration was returned to pending. Reason: {$reason}";

        Notification::query()->create([
            'user_id' => $user->id,
            'sender_id' => auth()->id(),
            'title' => 'Approval removed',
            'message' => $message,
            'type' => 'System',
            'is_read' => false,
            'created_at' => now(),
        ]);

        Cache::forget('layout.unread_notifications.'.$user->id.'.'.(int) $user->user_role_id);

        $this->updateRegistrationStatus($user, 'Approval removed', $reason);

        return redirect()
            ->route('admin.registrations', ['status' => User::STATUS_PENDING])
            ->with('success', 'Approval removed. The applicant was notified by email and in the portal.');
    }

    /**
     * Class: App\Http\Controllers\Admin\RegistrationController.
     *
     * decline — Saves the registrations decline form.
     *
     * Route: POST /admin/registrations/{id}/decline (admin.registrations.decline), Admin only.
     */
    public function decline(Request $request, int $id): RedirectResponse
    {
        $request->merge([
            'remarks' => trim((string) $request->input('remarks', '')),
        ]);

        $validated = $request->validate([
            'remarks' => ['required', 'string', 'min:3', 'max:500'],
            'decline_type' => ['required', 'in:remedial,final'],
            'decline_category' => ['nullable', 'string', Rule::in(User::DECLINE_CATEGORIES)],
            'allow_temp_gate' => ['nullable', 'boolean'],
        ], [
            'remarks.required' => 'Please enter a reason before declining this registration.',
            'remarks.min' => 'Please enter a reason of at least 3 characters before declining.',
            'decline_type.required' => 'Please choose a decline type.',
        ]);

        $user = User::query()->with('role')->findOrFail($id);

        $wasTemporary = $user->isTemporaryAccount();
        $isRemedial = $validated['decline_type'] === 'remedial';

        if ($wasTemporary && ! $isRemedial) {
            app(\App\Services\TemporaryRfidService::class)->expireAndUnbind($user);
        }

        if ($user->status !== User::STATUS_PENDING && ! $wasTemporary) {
            return redirect()
                ->route('admin.registrations', ['status' => 'All'])
                ->with('error', 'This registration is no longer pending.');
        }

        $remarks = trim((string) $validated['remarks']);
        $category = $validated['decline_category'] ?? User::DECLINE_CATEGORY_OTHER;

        if ($isRemedial) {
            $remedial = app(RemedialRfidService::class);
            $allowGate = $request->boolean('allow_temp_gate') && $remedial->enabled() && ! $wasTemporary;

            $updates = [
                'status' => User::STATUS_DENIED,
                'registration_state' => User::REGISTRATION_DECLINED_REMEDIAL,
                'decline_category' => $category,
                'decline_remarks' => $remarks,
                'declined_at' => now(),
                'remedial_expires_at' => $remedial->expiresAtForNewDecline(),
                'remedial_gate_enabled' => $allowGate,
                'Gate_access' => $allowGate ? User::GATE_ACCESS_REMEDIAL : User::GATE_ACCESS_DENIED,
            ];

            if ($wasTemporary) {
                $updates['account_type'] = \App\Services\TemporaryRfidService::ACCOUNT_FULL;
                $updates['temp_conversion_token'] = null;
            }

            $user->update($updates);

            $roleName = $user->role?->role_name ?? 'User';
            $hours = $remedial->hours();
            $message = "Your registration as {$roleName} needs document correction. Reason: {$remarks}. "
                .($allowGate
                    ? "You may enter campus temporarily (up to {$hours} hours) while you fix and resubmit your documents in the portal."
                    : 'Sign in to the portal to upload corrected documents and resubmit for review.');

            $this->updateRegistrationStatus($user, 'Needs Correction', $remarks);

            Notification::query()->create([
                'user_id' => $user->id,
                'sender_id' => auth()->id(),
                'title' => 'Registration Needs Correction',
                'message' => $message,
                'type' => 'System',
                'is_read' => false,
                'created_at' => now(),
            ]);

            return redirect()
                ->route('admin.registrations', ['status' => 'All'])
                ->with('success', 'Registration declined with remedial access. User can fix documents in the portal.');
        }

        $updates = [
            'status' => User::STATUS_DENIED,
            'registration_state' => User::REGISTRATION_DENIED_FINAL,
            'decline_category' => $category,
            'Gate_access' => User::GATE_ACCESS_DENIED,
            'declined_at' => now(),
            'decline_remarks' => $remarks,
            'remedial_expires_at' => null,
            'remedial_gate_enabled' => false,
        ];

        if ($wasTemporary) {
            $updates['account_type'] = \App\Services\TemporaryRfidService::ACCOUNT_FULL;
            $updates['temp_conversion_token'] = null;
        }

        $user->update($updates);

        $roleName = $user->role?->role_name ?? 'User';
        $message = "Your registration as {$roleName} has been declined. You may submit a new registration after 3 days. Reason: {$remarks}";

        // Notify the vehicle owner by email (Declined), including the required admin remarks.
        $this->updateRegistrationStatus(
            $user,
            'Declined',
            $remarks
        );

        Notification::query()->create([
            'user_id' => $user->id,
            'sender_id' => auth()->id(),
            'title' => 'Account Declined',
            'message' => $message,
            'type' => 'System',
            'is_read' => false,
            'created_at' => now(),
        ]);

        return redirect()
            ->route('admin.registrations', ['status' => 'All'])
            ->with('success', 'User declined.');
    }

    /**
     * Class: App\Http\Controllers\Admin\RegistrationController.
     *
     * updateRegistrationStatus — Saves changes to the registration status.
     * changes to the registration status.
     *
     */
    private function updateRegistrationStatus(User $user, string $status, ?string $remarks = null): void
    {
        $email = trim((string) ($user->email ?? ''));
        if ($email === '' || str_ends_with(strtolower($email), '.invalid')) {
            return;
        }

        try {
            Mail::to($user->email)->send(new RegistrationStatusMail(
                ownerName: $user->fullname,
                status: $status,
                remarks: $remarks,
            ));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
