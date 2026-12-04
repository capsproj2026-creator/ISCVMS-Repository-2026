<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Vpaf/EndorsementController.php
| Class    : App\Http\Controllers\Vpaf\EndorsementController
| URLs that call this class (open the route file and find the path):
|   GET /vpaf/endorsements → index() | name: vpaf.endorsements | role: VPAF | routes/web.php
|   GET /vpaf/endorsements/history → history() | name: vpaf.endorsements.history | role: VPAF | routes/web.php
|   GET /vpaf/endorsements/export → export() | name: vpaf.endorsements.export | role: VPAF | routes/web.php
|   GET /vpaf/endorsements/{id} → show() | name: vpaf.endorsements.show | role: VPAF | routes/web.php
|   POST /vpaf/endorsements/{id} → decide() | name: vpaf.endorsements.decide | role: VPAF | routes/web.php
|   POST /vpaf/endorsements/{id}/reopen → reopen() | name: vpaf.endorsements.reopen | role: VPAF | routes/web.php
|   GET /vpaf/violations/{id}/evidence/{index?} → evidence() | name: vpaf.violations.evidence | role: VPAF | routes/web.php
| Views or Blade templates this class opens or includes:
|   vpaf.endorsements  →  resources/views/vpaf/endorsements.blade.php
|   vpaf.endorsement-show  →  resources/views/vpaf/endorsement-show.blade.php
|   vpaf.endorsement-history  →  resources/views/vpaf/endorsement-history.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\SanctionEndorsement  →  app/Models/SanctionEndorsement.php
|   App\Models\User  →  app/Models/User.php
|   App\Models\ViolationLog  →  app/Models/ViolationLog.php
|   App\Services\ViolationEnforcementService  →  app/Services/ViolationEnforcementService.php
|   App\Support\PrivateEvidence  →  app/Support/PrivateEvidence.php
|   App\Support\ViolationEvidence  →  app/Support/ViolationEvidence.php
| Other files that mention this class (1 of 1):
|   routes/web.php
*/

namespace App\Http\Controllers\Vpaf;

use App\Http\Controllers\Controller;
use App\Models\SanctionEndorsement;
use App\Models\User;
use App\Models\ViolationLog;
use App\Services\ViolationEnforcementService;
use App\Support\PrivateEvidence;
use App\Support\ViolationEvidence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EndorsementController extends Controller
{
    /**
     * Pending VPAF endorsements (summary list).
     */
    public function index(): View
    {
        $pending = SanctionEndorsement::query()
            ->with('user')
            ->where('status', SanctionEndorsement::STATUS_PENDING_VPAF)
            ->orderBy('created_at')
            ->get();

        $citations = $this->citationsForEndorsements($pending);

        return view('vpaf.endorsements', [
            'pending' => $pending,
            'citations' => $citations,
        ]);
    }

    /**
     * Full case detail for one endorsement endorsed to VPAF.
     */
    public function show(int $id): View
    {
        $endorsement = $this->findVpafCaseOrFail($id);
        $endorsement->load('user.department');

        $citations = ViolationLog::query()
            ->where('user_id', (int) $endorsement->user_id)
            ->orderBy('created_at')
            ->get();

        $reviewerIds = array_values(array_filter([
            (int) ($endorsement->gsu_reviewed_by ?? 0),
            (int) ($endorsement->vpaf_reviewed_by ?? 0),
        ]));
        $reviewers = $reviewerIds === []
            ? []
            : User::query()->whereIn('id', $reviewerIds)->get(['id', 'fullname'])
                ->mapWithKeys(fn (User $u) => [(int) $u->id => $u->fullname])
                ->all();

        return view('vpaf.endorsement-show', [
            'endorsement' => $endorsement,
            'citations' => $citations,
            'reviewers' => $reviewers,
        ]);
    }

    /**
     * Searchable archive of decided 3rd-offense VPAF cases.
     */
    public function history(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        $from = trim((string) $request->query('from', ''));
        $to = trim((string) $request->query('to', ''));

        if (! in_array($status, ['all', 'approved', 'rejected'], true)) {
            $status = 'all';
        }

        $query = $this->decidedQuery($q, $status, $from, $to)
            ->with('user')
            ->orderByDesc('closed_at');

        $endorsements = $query->paginate(10)->withQueryString();

        return view('vpaf.endorsement-history', [
            'endorsements' => $endorsements,
            'q' => $q,
            'status' => $status,
            'from' => $from,
            'to' => $to,
        ]);
    }

    /**
     * CSV export of decided VPAF cases (respects current filters).
     */
    public function export(Request $request): StreamedResponse
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        $from = trim((string) $request->query('from', ''));
        $to = trim((string) $request->query('to', ''));

        if (! in_array($status, ['all', 'approved', 'rejected'], true)) {
            $status = 'all';
        }

        $rows = $this->decidedQuery($q, $status, $from, $to)
            ->with('user')
            ->orderByDesc('closed_at')
            ->get();

        $filename = 'vpaf-decisions-'.now('Asia/Manila')->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Case ID',
                'Person',
                'Email',
                'ID Number',
                'Plate',
                'Status',
                'GSU Remarks',
                'VPAF Memo / Note',
                'Endorsed At',
                'Decided At',
            ]);

            foreach ($rows as $row) {
                /** @var SanctionEndorsement $row */
                fputcsv($out, [
                    $row->id,
                    $row->user?->displayName() ?? '',
                    $row->user?->email ?? '',
                    $row->user?->id_number ?? '',
                    $row->plate_number ?? '',
                    $row->statusLabel(),
                    $row->gsu_remarks ?? '',
                    $row->vpaf_remarks ?? '',
                    optional($row->created_at)?->timezone('Asia/Manila')->format('Y-m-d H:i') ?? '',
                    optional($row->closed_at)?->timezone('Asia/Manila')->format('Y-m-d H:i') ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Approve or reject a pending VPAF endorsement.
     */
    public function decide(Request $request, int $id, ViolationEnforcementService $enforcement): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'note' => ['required', 'string', 'max:500'],
        ]);

        $endorsement = $this->findVpafCaseOrFail($id);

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
            ->route('vpaf.endorsements.history')
            ->with('success', "Endorsement {$word}.");
    }

    /**
     * Send a decided case back to pending for another VPAF review.
     */
    public function reopen(Request $request, int $id, ViolationEnforcementService $enforcement): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $endorsement = $this->findVpafCaseOrFail($id);

        try {
            $enforcement->vpafReopenThirdOffense(
                $endorsement,
                (int) $request->user()->id,
                filled($validated['note'] ?? null) ? trim($validated['note']) : null,
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('vpaf.endorsements.show', $endorsement->id)
            ->with('success', 'Case reopened and moved back to pending.');
    }

    /**
     * Stream evidence for a violation belonging to a VPAF-endorsed user.
     */
    public function evidence(string $id, int $index = 0): \Symfony\Component\HttpFoundation\Response
    {
        $log = ViolationEvidence::findAuthorized($id);
        $ownerId = (int) ($log->user_id ?? 0);

        if ($ownerId <= 0 || ! SanctionEndorsement::isUserEndorsedToVpaf($ownerId)) {
            abort(403);
        }

        return PrivateEvidence::response(ViolationEvidence::pathAt($log, $index));
    }

    private function findVpafCaseOrFail(int $id): SanctionEndorsement
    {
        $endorsement = SanctionEndorsement::query()->with('user')->findOrFail($id);

        if (! $endorsement->reachedVpaf()) {
            abort(404);
        }

        return $endorsement;
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<\App\Models\SanctionEndorsement>
     */
    private function decidedQuery(string $q, string $status, string $from, string $to)
    {
        $query = SanctionEndorsement::query()
            ->where('offense_level', '>=', 3)
            ->whereNotNull('vpaf_reviewed_at')
            ->whereIn('status', match ($status) {
                'approved' => [SanctionEndorsement::STATUS_APPROVED],
                'rejected' => [SanctionEndorsement::STATUS_REJECTED],
                default => [
                    SanctionEndorsement::STATUS_APPROVED,
                    SanctionEndorsement::STATUS_REJECTED,
                ],
            });

        if ($from !== '') {
            try {
                $query->where('closed_at', '>=', \Carbon\Carbon::parse($from, 'Asia/Manila')->startOfDay());
            } catch (\Throwable) {
                // ignore bad dates
            }
        }

        if ($to !== '') {
            try {
                $query->where('closed_at', '<=', \Carbon\Carbon::parse($to, 'Asia/Manila')->endOfDay());
            } catch (\Throwable) {
                // ignore bad dates
            }
        }

        if ($q !== '') {
            $userIds = User::query()
                ->where(function ($inner) use ($q) {
                    $inner->where('fullname', 'like', '%'.$q.'%')
                        ->orWhere('email', 'like', '%'.$q.'%')
                        ->orWhere('id_number', 'like', '%'.$q.'%')
                        ->orWhere('plate_number', 'like', '%'.$q.'%');
                })
                ->limit(100)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $query->where(function ($inner) use ($q, $userIds) {
                $inner->where('plate_number', 'like', '%'.$q.'%')
                    ->orWhere('vpaf_remarks', 'like', '%'.$q.'%')
                    ->orWhere('gsu_remarks', 'like', '%'.$q.'%');
                if ($userIds !== []) {
                    $inner->orWhereIn('user_id', $userIds);
                }
            });
        }

        return $query;
    }

    /**
     * @param  Collection<int, SanctionEndorsement>  $endorsements
     * @return Collection<int, Collection<int, ViolationLog>>
     */
    private function citationsForEndorsements(Collection $endorsements): Collection
    {
        $userIds = $endorsements
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($userIds === []) {
            return collect();
        }

        return ViolationLog::query()
            ->whereIn('user_id', $userIds)
            ->orderBy('created_at')
            ->get()
            ->groupBy(fn (ViolationLog $log) => (int) $log->user_id);
    }
}
