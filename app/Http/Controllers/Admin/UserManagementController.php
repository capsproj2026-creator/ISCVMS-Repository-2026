<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Admin/UserManagementController.php
| Class    : App\Http\Controllers\Admin\UserManagementController
| URLs that call this class (open the route file and find the path):
|   GET /admin/users → index() | name: admin.users | role: Admin | routes/web.php
|   GET /admin/users/{id} → show() | name: admin.users.show | role: Admin | routes/web.php
|   GET /admin/users/{id}/document/{doc} → document() | name: admin.users.document | role: Admin | routes/web.php
| Views or Blade templates this class opens or includes:
|   admin.user-management  →  resources/views/admin/user-management.blade.php
|   admin.view-user  →  resources/views/admin/view-user.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\GateLog  →  app/Models/GateLog.php
|   App\Models\User  →  app/Models/User.php
|   App\Support\SearchHelper  →  app/Support/SearchHelper.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Admin\UserManagementController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GateLog;
use App\Models\User;
use App\Support\SearchHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserManagementController extends Controller
{
    /**
     * Class: App\Http\Controllers\Admin\UserManagementController.
     *
     * index — Opens the users page.
     *
     * Route: GET /admin/users (admin.users), Admin only.
     */
    public function index(Request $request): View
    {
        $typeFilter = $request->query('type', 'All');
        $allowedTypes = ['All', 'Student', 'Staff', 'Guard'];
        if (! in_array($typeFilter, $allowedTypes, true)) {
            $typeFilter = 'All';
        }

        $statusFilter = $request->query('status', 'All');
        $allowedStatuses = ['All', User::STATUS_GRANTED, User::STATUS_PENDING, User::STATUS_DENIED, 'Locked'];
        if (! in_array($statusFilter, $allowedStatuses, true)) {
            $statusFilter = 'All';
        }

        $sort = $request->query('sort', 'fullname');
        $allowedSorts = ['fullname', 'id_number', 'strike_count', 'status'];
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'fullname';
        }

        $direction = strtolower($request->query('direction', 'asc')) === 'desc' ? 'desc' : 'asc';
        $search = trim($request->query('search', ''));

        $query = User::query()
            ->with('role')
            ->whereHas('role', fn ($q) => $q->where('role_name', '!=', 'Admin'));

        if ($typeFilter !== 'All') {
            $query->whereHas('role', fn ($q) => $q->where('role_name', $typeFilter));
        }

        if ($statusFilter === 'Locked') {
            $query->where(function ($q) {
                $q->where('status', User::STATUS_LOCKED)
                    ->orWhere('strike_count', '>=', User::MAX_STRIKES);
            });
        } elseif ($statusFilter !== 'All') {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $term = SearchHelper::escapeLike($search);
            $query->where(function ($q) use ($term) {
                $q->where('fullname', 'like', "%{$term}%")
                    ->orWhere('id_number', 'like', "%{$term}%")
                    ->orWhere('plate_number', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
            });
        }

        $users = $query->orderBy($sort, $direction)->paginate(15)->withQueryString();

        return view('admin.user-management', [
            'users' => $users,
            'typeFilter' => $typeFilter,
            'statusFilter' => $statusFilter,
            'sort' => $sort,
            'direction' => $direction,
            'search' => $search,
            'totalUsers' => User::query()->whereHas('role', fn ($q) => $q->where('role_name', '!=', 'Admin'))->count(),
            'studentCount' => User::query()
                ->whereHas('role', fn ($q) => $q->where('role_name', 'Student'))
                ->where(function ($q) {
                    $q->whereNull('account_type')
                        ->orWhere('account_type', '!=', \App\Services\TemporaryRfidService::ACCOUNT_TEMPORARY);
                })
                ->count(),
            'staffCount' => User::query()->whereHas('role', fn ($q) => $q->where('role_name', 'Staff'))->count(),
            'guardCount' => User::query()->whereHas('role', fn ($q) => $q->where('role_name', 'Guard'))->count(),
        ]);
    }

    /**
     * Class: App\Http\Controllers\Admin\UserManagementController.
     *
     * show — Opens the users page.
     *
     * Route: GET /admin/users/{id} (admin.users.show), Admin only.
     */
    public function show(Request $request, int $id): View
    {
        $from = $request->query('from', 'users');
        $backUrl = $from === 'registrations'
            ? route('admin.registrations', ['status' => User::STATUS_PENDING])
            : route('admin.users');
        $backLabel = $from === 'registrations'
            ? 'Back to Registrations'
            : 'Back to User Management';

        $user = User::query()->with(['role', 'department', 'vehicleType'])->findOrFail($id);

        return view('admin.view-user', [
            'user' => $user,
            'recentGateLogs' => GateLog::query()
                ->where('user_id', $user->id)
                ->orderByDesc('timestamp')
                ->limit(10)
                ->get(),
            'backUrl' => $backUrl,
            'backLabel' => $backLabel,
        ]);
    }

    /**
     * Class: App\Http\Controllers\Admin\UserManagementController.
     *
     * document — Stream a registration document only to authenticated
     *
     * admins (not publicly linkable).
     *
     * Route: GET /admin/users/{id}/document/{doc}..
     *
     * Used by: web.php, routes/web.php.
     */
    public function document(int $id, string $doc): BinaryFileResponse
    {
        abort_unless(in_array($doc, ['license', 'orcr', 'or', 'cr', 'id'], true), 404);

        $user = User::query()->findOrFail($id);

        [$field, $directory] = match ($doc) {
            'orcr' => ['or_cr_photo', 'uploads/documents/orcr'],
            'or' => ['lto_or_photo', 'uploads/documents/orcr'],
            'cr' => ['lto_cr_photo', 'uploads/documents/cr'],
            'id' => ['id_document', 'uploads/documents/id'],
            default => ['driver_license', 'uploads/documents/license'],
        };

        $absolute = $user->resolveDocumentAbsolutePath($field, $directory);
        if ($absolute === null && $doc === 'or') {
            $absolute = $user->resolveDocumentAbsolutePath('or_cr_photo', 'uploads/documents/orcr');
        }

        abort_if($absolute === null || ! is_file($absolute), 404);

        return Response::file($absolute, [
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
