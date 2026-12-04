<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Vpaf/DashboardController.php
| Class    : App\Http\Controllers\Vpaf\DashboardController
| URLs that call this class (open the route file and find the path):
|   GET /vpaf → index() | name: vpaf.dashboard | role: VPAF | routes/web.php
| Views or Blade templates this class opens or includes:
|   vpaf.dashboard  →  resources/views/vpaf/dashboard.blade.php
*/

namespace App\Http\Controllers\Vpaf;

use App\Http\Controllers\Controller;
use App\Models\SanctionEndorsement;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * VPAF dashboard with pending queue and decision stats.
     */
    public function index(): View
    {
        $pending = SanctionEndorsement::query()
            ->with('user')
            ->where('status', SanctionEndorsement::STATUS_PENDING_VPAF)
            ->orderBy('created_at')
            ->get();

        $monthStart = Carbon::now('Asia/Manila')->startOfMonth();
        $monthEnd = Carbon::now('Asia/Manila')->endOfMonth();

        $decidedThisMonth = SanctionEndorsement::query()
            ->where('offense_level', '>=', 3)
            ->whereNotNull('vpaf_reviewed_at')
            ->whereIn('status', [
                SanctionEndorsement::STATUS_APPROVED,
                SanctionEndorsement::STATUS_REJECTED,
            ])
            ->whereBetween('closed_at', [$monthStart, $monthEnd])
            ->get(['status', 'created_at', 'closed_at', 'gsu_reviewed_at']);

        $approvedThisMonth = $decidedThisMonth
            ->where('status', SanctionEndorsement::STATUS_APPROVED)
            ->count();
        $rejectedThisMonth = $decidedThisMonth
            ->where('status', SanctionEndorsement::STATUS_REJECTED)
            ->count();

        $avgDays = null;
        $durations = [];
        foreach ($decidedThisMonth as $row) {
            $start = $row->gsu_reviewed_at ?? $row->created_at;
            $end = $row->closed_at;
            if ($start && $end) {
                $durations[] = max(0, $start->diffInSeconds($end) / 86400);
            }
        }
        if ($durations !== []) {
            $avgDays = round(array_sum($durations) / count($durations), 1);
        }

        $decidedTotal = SanctionEndorsement::query()
            ->where('offense_level', '>=', 3)
            ->whereNotNull('vpaf_reviewed_at')
            ->whereIn('status', [
                SanctionEndorsement::STATUS_APPROVED,
                SanctionEndorsement::STATUS_REJECTED,
            ])
            ->count();

        return view('vpaf.dashboard', [
            'pending' => $pending,
            'pendingCount' => $pending->count(),
            'decidedCount' => $decidedTotal,
            'approvedThisMonth' => $approvedThisMonth,
            'rejectedThisMonth' => $rejectedThisMonth,
            'avgDaysToDecide' => $avgDays,
        ]);
    }
}
