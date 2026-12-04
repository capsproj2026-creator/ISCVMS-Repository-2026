<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Admin/NotificationController.php
| Class    : App\Http\Controllers\Admin\NotificationController
| URLs that call this class (open the route file and find the path):
|   GET /admin/notifications → index() | name: admin.notifications | role: Admin | routes/web.php
|   POST /admin/notifications/{action} → action() | name: admin.notifications.action | role: Admin | routes/web.php
|   GET /vpaf/notifications → index() | name: vpaf.notifications | role: VPAF | routes/web.php
|   POST /vpaf/notifications/{action} → action() | name: vpaf.notifications.action | role: VPAF | routes/web.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\Notification  →  app/Models/Notification.php
|   App\Services\NavigationService  →  app/Services/NavigationService.php
|   App\Support\SearchHelper  →  app/Support/SearchHelper.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Admin\NotificationController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Services\NavigationService;
use App\Support\SearchHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Class: App\Http\Controllers\Admin\NotificationController.
     *
     * index — Shows the main page for this section.
     *
     * Route: GET /admin/notifications (admin.notifications), Admin only.
     *
     * Route: GET /vpaf/notifications (vpaf.notifications), VPAF only.
     */
    public function index(Request $request): View
    {
        return $this->render($request, $this->routeName());
    }

    /**
     * Class: App\Http\Controllers\Admin\NotificationController.
     *
     * action — Saves the notifications form.
     *
     * Route: POST /admin/notifications/{action} (admin.notifications.action), Admin only.
     *
     * Route: POST /vpaf/notifications/{action} (vpaf.notifications.action), VPAF only.
     */
    public function action(Request $request, string $action): RedirectResponse|JsonResponse
    {
        if (! in_array($action, ['mark_all_read', 'clear_all', 'mark_read'], true)) {
            abort(404);
        }

        $userId = (int) Auth::id();
        $query = Notification::query()->where('user_id', $userId);

        if ($action === 'mark_read') {
            $validated = $request->validate([
                'id' => ['required', 'integer'],
            ]);
            (clone $query)->where('id', (int) $validated['id'])->update(['is_read' => true]);
        } elseif ($action === 'mark_all_read') {
            (clone $query)->unread()->update(['is_read' => true]);
        } else {
            $query->delete();
        }

        $unreadCount = Notification::query()->where('user_id', $userId)->unread()->count();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'unread_count' => $unreadCount,
            ]);
        }

        return redirect()
            ->route($this->routeName())
            ->with('success', $action === 'clear_all' ? 'Notifications cleared.' : 'Notifications marked as read.');
    }

    /**
     * Class: App\Http\Controllers\Admin\NotificationController.
     *
     * render — Render.
     *
     * Returns a page.
     */
    private function render(Request $request, string $routeName): View
    {
        $userId = Auth::id();
        $query = Notification::query()
            ->where('user_id', $userId)
            ->orderByDesc('created_at');

        $status = trim((string) $request->query('status', 'all'));
        if (! in_array($status, ['all', 'read', 'unread'], true)) {
            $status = 'all';
        }

        if ($status === 'read') {
            $query->where('is_read', true);
        } elseif ($status === 'unread') {
            $query->unread();
        }

        if ($search = trim((string) $request->query('q'))) {
            $term = SearchHelper::escapeLike($search);
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                    ->orWhere('message', 'like', "%{$term}%");
            });
        }

        $view = Auth::user()?->user_role_id === NavigationService::ROLE_VPAF
            ? 'vpaf.notifications'
            : 'admin.notifications';

        return view($view, [
            'notifications' => $query->paginate(10)->withQueryString(),
            'search' => $search ?? '',
            'statusFilter' => $status,
            'unreadCount' => Notification::query()->where('user_id', $userId)->unread()->count(),
            'actionRoute' => $routeName.'.action',
        ]);
    }

    /**
     * Class: App\Http\Controllers\Admin\NotificationController.
     *
     * routeName — Route Name.
     */
    private function routeName(): string
    {
        return Auth::user()?->user_role_id === NavigationService::ROLE_VPAF
            ? 'vpaf.notifications'
            : 'admin.notifications';
    }
}
