<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/User/NotificationController.php
| Class    : App\Http\Controllers\User\NotificationController
| URLs that call this class (open the route file and find the path):
|   GET /user/notifications → index() | name: user.notifications | role: Student,Staff | routes/web.php
|   POST /user/notifications/{action} → action() | name: user.notifications.action | role: Student,Staff | routes/web.php
| Views or Blade templates this class opens or includes:
|   user.notifications  →  resources/views/user/notifications.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\Notification  →  app/Models/Notification.php
|   App\Models\ViolationLog  →  app/Models/ViolationLog.php
|   App\Support\SearchHelper  →  app/Support/SearchHelper.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\User\NotificationController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\ViolationLog;
use App\Support\SearchHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Class: App\Http\Controllers\User\NotificationController.
     *
     * index — Opens the notifications page.
     *
     * Route: GET /user/notifications (user.notifications), Student,Staff only.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        $query = Notification::query()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at');

        $type = trim((string) $request->query('type', 'all'));
        $status = trim((string) $request->query('status', 'all'));
        $allowedTypes = ['all', 'System', 'General', 'Parking', 'Update', 'Violation'];
        $allowedStatuses = ['all', 'read', 'unread'];

        if (! in_array($type, $allowedTypes, true)) {
            $type = 'all';
        }

        if (! in_array($status, $allowedStatuses, true)) {
            $status = 'all';
        }

        if ($type !== 'all') {
            $query->where('type', $type);
        }

        if ($status !== 'all') {
            if ($status === 'read') {
                $query->where('is_read', true);
            } elseif ($status === 'unread') {
                $query->unread();
            }
        }

        if ($search = trim((string) $request->query('q'))) {
            $term = SearchHelper::escapeLike($search);
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                    ->orWhere('message', 'like', "%{$term}%");
            });
        }

        $notifications = $query->paginate(10)->withQueryString();

        $violationIds = $notifications->getCollection()
            ->pluck('violation_log_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $violationLogs = $violationIds === []
            ? collect()
            : ViolationLog::query()
                ->whereIn('_id', $violationIds)
                ->get()
                ->keyBy(fn ($log) => (string) $log->getKey());

        return view('user.notifications', [
            'user' => $user->load('role'),
            'notifications' => $notifications,
            'violationLogs' => $violationLogs,
            'search' => $search ?? '',
            'typeFilter' => $type ?? 'all',
            'statusFilter' => $status ?? 'all',
            'unreadCount' => Notification::query()->where('user_id', $user->id)->unread()->count(),
        ]);
    }

    /**
     * Class: App\Http\Controllers\User\NotificationController.
     *
     * action — Saves the notifications form.
     *
     * Route: POST /user/notifications/{action} (user.notifications.action), Student,Staff only.
     */
    public function action(Request $request, string $action): RedirectResponse|JsonResponse
    {
        if (! in_array($action, ['mark_all_read', 'clear_all', 'mark_read'], true)) {
            abort(404);
        }

        $userId = (int) Auth::id();

        if ($action === 'mark_read') {
            $validated = $request->validate([
                'id' => ['required', 'integer'],
            ]);

            Notification::query()
                ->where('user_id', $userId)
                ->where('id', (int) $validated['id'])
                ->update(['is_read' => true]);
        } elseif ($action === 'mark_all_read') {
            Notification::query()
                ->where('user_id', $userId)
                ->unread()
                ->update(['is_read' => true]);
        } elseif ($action === 'clear_all') {
            Notification::query()->where('user_id', $userId)->delete();
        }

        $this->forgetUnreadBadgeCache($userId);

        $unreadCount = Notification::query()->where('user_id', $userId)->unread()->count();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'unread_count' => $unreadCount,
            ]);
        }

        return redirect()
            ->route('user.notifications')
            ->with('success', $action === 'clear_all' ? 'All notifications cleared.' : 'Notifications marked as read.');
    }

    /**
     * Class: App\Http\Controllers\User\NotificationController.
     *
     * forgetUnreadBadgeCache — Handles
     * forget unread badge cache.
     */
    private function forgetUnreadBadgeCache(int $userId): void
    {
        $roleId = (int) (Auth::user()->user_role_id ?? 0);
        Cache::forget('layout.unread_notifications.'.$userId.'.'.$roleId);
    }
}
