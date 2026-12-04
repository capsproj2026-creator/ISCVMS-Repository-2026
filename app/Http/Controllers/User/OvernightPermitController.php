<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/User/OvernightPermitController.php
| Class    : App\Http\Controllers\User\OvernightPermitController
| URL: no Route:: points at this class. It is a base controller or helper only.
| Views or Blade templates this class opens or includes:
|   user.overnight  →  resources/views/user/overnight.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\OvernightPermit  →  app/Models/OvernightPermit.php
|   App\Services\RegistrationAlertService  →  app/Services/RegistrationAlertService.php
| Public methods on this class: index, store
|
|
| How to follow this file
| Class: App\Http\Controllers\User\OvernightPermitController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\OvernightPermit;
use App\Services\RegistrationAlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OvernightPermitController extends Controller
{
    // No direct URL in routes/web.php or routes/api.php. Another method in this class, or another PHP file, calls this.
    /**
     * Class: App\Http\Controllers\User\OvernightPermitController.
     *
     * index — Opens the user.
     *
     * Overnight screen and passes it the data prepared below.
     */
    public function index(): View
    {
        $user = Auth::user();

        return view('user.overnight', [
            'permits' => OvernightPermit::query()
                ->where('user_id', $user->id)
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString(),
            'plate' => $user->plate_number,
        ]);
    }

    // No direct URL in routes/web.php or routes/api.php. Another method in this class, or another PHP file, calls this.
    /**
     * Class: App\Http\Controllers\User\OvernightPermitController.
     *
     * store — Saves what was submitted on the form.
     * submitted on the form.
     *
     */
    public function store(Request $request, RegistrationAlertService $alerts): RedirectResponse
    {
        $validated = $request->validate([
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'proof.required' => 'Upload proof that the overnight stay is valid, such as a travel order.',
        ]);

        $user = $request->user();
        $path = $request->file('proof')->store('overnight-proof', 'private');

        OvernightPermit::query()->create([
            'user_id' => $user->id,
            'plate_number' => strtoupper(trim((string) $user->plate_number)),
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'],
            'reason' => $validated['reason'],
            'proof_path' => $path,
            'status' => OvernightPermit::STATUS_PENDING,
            'created_at' => now(),
        ]);

        $alerts->notifyAdmins(
            $user,
            'Overnight parking request',
            "{$user->displayName()} requested overnight parking for plate {$user->plate_number} and uploaded proof.",
        );

        return redirect()
            ->route('user.overnight')
            ->with('success', 'Request submitted. A guard can confirm it only after GSU approves the proof.');
    }
}
