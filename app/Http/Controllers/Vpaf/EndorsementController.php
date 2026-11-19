<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Vpaf/EndorsementController.php
| Class    : App\Http\Controllers\Vpaf\EndorsementController
| URLs that call this class (open the route file and find the path):
|   GET /vpaf/endorsements → index() | name: vpaf.endorsements | role: VPAF | routes/web.php
|   POST /vpaf/endorsements/{id} → decide() | name: vpaf.endorsements.decide | role: VPAF | routes/web.php
| Views or Blade templates this class opens or includes:
|   vpaf.endorsements  →  resources/views/vpaf/endorsements.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\SanctionEndorsement  →  app/Models/SanctionEndorsement.php
|   App\Services\ViolationEnforcementService  →  app/Services/ViolationEnforcementService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Vpaf\EndorsementController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Vpaf;

use App\Http\Controllers\Controller;
use App\Models\SanctionEndorsement;
use App\Services\ViolationEnforcementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class EndorsementController extends Controller
{
    /**
     * Class: App\Http\Controllers\Vpaf\EndorsementController.
     *
     * index — Opens the endorsements page.
     *
     * Route: GET /vpaf/endorsements (vpaf.endorsements), VPAF only.
     */
    public function index(): View
    {
        return view('vpaf.endorsements', [
            'pending' => SanctionEndorsement::query()
                ->with('user')
                ->where('status', SanctionEndorsement::STATUS_PENDING_VPAF)
                ->orderBy('created_at')
                ->get(),
            'recent' => SanctionEndorsement::query()
                ->with('user')
                ->where('offense_level', '>=', 3)
                ->whereIn('status', [
                    SanctionEndorsement::STATUS_APPROVED,
                    SanctionEndorsement::STATUS_REJECTED,
                ])
                ->orderByDesc('closed_at')
                ->limit(15)
                ->get(),
        ]);
    }

    /**
     * Class: App\Http\Controllers\Vpaf\EndorsementController.
     *
     * decide — Saves the endorsements form.
     *
     * Route: POST /vpaf/endorsements/{id} (vpaf.endorsements.decide), VPAF only.
     */
    public function decide(Request $request, int $id, ViolationEnforcementService $enforcement): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $endorsement = SanctionEndorsement::query()->with('user')->findOrFail($id);

        try {
            $enforcement->vpafDecideThirdOffense(
                $endorsement,
                $validated['decision'] === 'approve',
                (int) $request->user()->id,
                filled($validated['note'] ?? null) ? trim($validated['note']) : null,
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $word = $validated['decision'] === 'approve' ? 'approved' : 'rejected';

        return redirect()
            ->route('vpaf.endorsements')
            ->with('success', "Endorsement {$word}.");
    }
}
