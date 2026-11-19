<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/OvernightParkingController.php
| Class    : App\Http\Controllers\OvernightParkingController
| URLs that call this class (open the route file and find the path):
|   GET /admin/overnight-parking → index() | name: admin.overnight-parking | role: Admin | routes/web.php
|   POST /admin/overnight-parking/{id}/decide → decide() | name: admin.overnight-parking.decide | role: Admin | routes/web.php
|   GET /admin/overnight-parking/{id}/proof → proof() | name: admin.overnight-parking.proof | role: Admin | routes/web.php
|   GET /guard/overnight-check → index() | name: guard.overnight-check | role: Guard | routes/web.php
|   GET /guard/overnight-parking/{id}/proof → proof() | name: guard.overnight-parking.proof | role: Guard | routes/web.php
| Views or Blade templates this class opens or includes:
|   overnight.index  →  resources/views/overnight/index.blade.php
| Other project classes used by this file:
|   App\Models\Notification  →  app/Models/Notification.php
|   App\Models\OvernightParkingRequest  →  app/Models/OvernightParkingRequest.php
|   App\Services\OvernightParkingService  →  app/Services/OvernightParkingService.php
|   App\Services\SystemSettingService  →  app/Services/SystemSettingService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\OvernightParkingController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\OvernightParkingRequest;
use App\Services\OvernightParkingService;
use App\Services\SystemSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * GSU approval queue (admin) and the overnight check of vehicles still inside campus (admin and guard).
 */
class OvernightParkingController extends Controller
{
    /**
     * Class: App\Http\Controllers\OvernightParkingController.
     *
     * index — Opens the overnight parking page.
     *
     * Route: GET /admin/overnight-parking (admin.overnight-parking), Admin only.
     *
     * Route: GET /guard/overnight-check (guard.overnight-check), Guard only.
     */
    public function index(Request $request, OvernightParkingService $overnight): View
    {
        $isAdmin = $request->routeIs('admin.*');
        $tab = $isAdmin && $request->query('tab') === 'decided' ? 'decided' : 'pending';

        $requests = null;
        $pendingCount = 0;
        if ($isAdmin) {
            $pendingCount = OvernightParkingRequest::query()
                ->where('status', OvernightParkingRequest::STATUS_PENDING)
                ->count();

            $requests = OvernightParkingRequest::query()
                ->with('user')
                ->when(
                    $tab === 'pending',
                    fn ($q) => $q->where('status', OvernightParkingRequest::STATUS_PENDING)->orderBy('first_night'),
                    fn ($q) => $q->where('status', '!=', OvernightParkingRequest::STATUS_PENDING)->orderByDesc('created_at')
                )
                ->paginate(20)
                ->withQueryString();
        }

        return view('overnight.index', [
            'layout' => $isAdmin ? 'layouts.admin' : 'layouts.guard',
            'isAdmin' => $isAdmin,
            'tab' => $tab,
            'requests' => $requests,
            'pendingCount' => $pendingCount,
            'check' => $overnight->overnightCheck(),
            'approvals' => $overnight->approvalBoard($request->query('plate')),
        ]);
    }

    /**
     * Class: App\Http\Controllers\OvernightParkingController.
     *
     * decide — Saves the overnight parking decide form.
     *
     * Route: POST /admin/overnight-parking/{id}/decide (admin.overnight-parking.decide), Admin
     * only.
     */
    public function decide(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,deny'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $overnightRequest = OvernightParkingRequest::query()->findOrFail($id);
        if ($overnightRequest->status !== OvernightParkingRequest::STATUS_PENDING) {
            return back()->with('error', 'This request has already been decided.');
        }

        $approve = $data['decision'] === 'approve';
        $remarks = filled($data['remarks'] ?? null) ? trim($data['remarks']) : null;

        $overnightRequest->update([
            'status' => $approve ? OvernightParkingRequest::STATUS_APPROVED : OvernightParkingRequest::STATUS_DENIED,
            'reviewed_by' => (int) $request->user()->id,
            'reviewed_at' => now(),
            'review_remarks' => $remarks,
        ]);

        if ($overnightRequest->user_id && app(SystemSettingService::class)->bool('send_violation_notifications', true)) {
            Notification::query()->create([
                'user_id' => (int) $overnightRequest->user_id,
                'sender_id' => (int) $request->user()->id,
                'title' => $approve ? 'Overnight Parking Approved' : 'Overnight Parking Not Approved',
                'message' => ($approve
                    ? 'The GSU approved overnight parking for '.$overnightRequest->plate_number.' ('.$overnightRequest->nightsLabel().').'
                    : 'The GSU did not approve overnight parking for '.$overnightRequest->plate_number.' ('.$overnightRequest->nightsLabel().').')
                    .($remarks ? ' Remarks: '.$remarks : ''),
                'type' => 'System',
                'is_read' => false,
                'created_at' => now(),
            ]);

            $owner = $overnightRequest->user;
            if ($owner) {
                Cache::forget('layout.unread_notifications.'.$owner->id.'.'.(int) $owner->user_role_id);
            }
        }

        return back()->with('success', $approve ? 'Overnight parking approved.' : 'Overnight parking request denied.');
    }

    /**
     * Class: App\Http\Controllers\OvernightParkingController.
     *
     * proof — Loads the overnight parking proof data.
     *
     * Route: GET /admin/overnight-parking/{id}/proof (admin.overnight-parking.proof), Admin only.
     *
     * Route: GET /guard/overnight-parking/{id}/proof (guard.overnight-parking.proof), Guard only.
     */
    public function proof(int $id): Response
    {
        $overnightRequest = OvernightParkingRequest::query()->findOrFail($id);
        $path = (string) ($overnightRequest->proof_path ?? '');
        if ($path === '' || str_contains($path, '..') || ! str_starts_with($path, 'overnight-proofs/') || ! Storage::disk('private')->exists($path)) {
            abort(404);
        }

        return Storage::disk('private')->response($path, basename($path));
    }
}
