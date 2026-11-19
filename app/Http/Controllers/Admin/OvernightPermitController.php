<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Admin/OvernightPermitController.php
| Class    : App\Http\Controllers\Admin\OvernightPermitController
| URL: no Route:: points at this class. It is a base controller or helper only.
| Views or Blade templates this class opens or includes:
|   admin.overnight  →  resources/views/admin/overnight.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\Notification  →  app/Models/Notification.php
|   App\Models\OvernightPermit  →  app/Models/OvernightPermit.php
| Public methods on this class: index, decide, proof
|
|
| How to follow this file
| Class: App\Http\Controllers\Admin\OvernightPermitController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\OvernightPermit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OvernightPermitController extends Controller
{
    // No direct URL in routes/web.php or routes/api.php. Another method in this class, or another PHP file, calls this.
    /**
     * Class: App\Http\Controllers\Admin\OvernightPermitController.
     *
     * index — Opens the admin.
     *
     * Overnight screen and passes it the data prepared below.
     */
    public function index(): View
    {
        return view('admin.overnight', [
            'permits' => OvernightPermit::query()->with('user')->orderByDesc('id')->paginate(20),
        ]);
    }

    // No direct URL in routes/web.php or routes/api.php. Another method in this class, or another PHP file, calls this.
    /**
     * Class: App\Http\Controllers\Admin\OvernightPermitController.
     *
     * decide — Decide.
     */
    public function decide(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $permit = OvernightPermit::query()->with('user')->findOrFail($id);
        if ($permit->status !== OvernightPermit::STATUS_PENDING) {
            return back()->with('error', 'This request is no longer pending.');
        }

        $approved = $validated['decision'] === 'approve';
        $permit->update([
            'status' => $approved ? OvernightPermit::STATUS_APPROVED : OvernightPermit::STATUS_REJECTED,
            'reviewed_by' => $request->user()->id,
            'review_note' => $validated['review_note'] ?? null,
        ]);

        if ($permit->user) {
            Notification::query()->create([
                'user_id' => $permit->user_id,
                'sender_id' => $request->user()->id,
                'title' => $approved ? 'Overnight parking approved' : 'Overnight parking rejected',
                'message' => $approved
                    ? 'Your overnight parking request was approved. Keep the proof available for the guard.'
                    : 'Your overnight parking request was rejected.'.(filled($validated['review_note'] ?? null) ? ' Note: '.$validated['review_note'] : ''),
                'type' => 'Parking',
                'is_read' => false,
                'created_at' => now(),
            ]);
        }

        return back()->with('success', $approved ? 'Overnight permit approved.' : 'Overnight permit rejected.');
    }

    // No direct URL in routes/web.php or routes/api.php. Another method in this class, or another PHP file, calls this.
    /**
     * Class: App\Http\Controllers\Admin\OvernightPermitController.
     *
     * proof — Proof.
     */
    public function proof(int $id): StreamedResponse
    {
        $permit = OvernightPermit::query()->findOrFail($id);
        $path = (string) $permit->proof_path;
        if ($path === '' || str_contains($path, '..') || ! Storage::disk('private')->exists($path)) {
            abort(404);
        }

        return Storage::disk('private')->response($path);
    }
}
