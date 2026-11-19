<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Admin/ReportController.php
| Class    : App\Http\Controllers\Admin\ReportController
| URLs that call this class (open the route file and find the path):
|   GET /admin/reports → index() | name: admin.reports | role: Admin | routes/web.php
|   GET /admin/reports/export → export() | name: admin.reports.export | role: Admin | routes/web.php
|   GET /admin/reports/export-pdf → exportPdf() | name: admin.reports.export-pdf | role: Admin | routes/web.php
|   GET /admin/reports/export-excel → exportExcel() | name: admin.reports.export-excel | role: Admin | routes/web.php
| Views or Blade templates this class opens or includes:
|   admin.reports  →  resources/views/admin/reports.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\User  →  app/Models/User.php
|   App\Models\ViolationLog  →  app/Models/ViolationLog.php
|   App\Services\DashboardStatsService  →  app/Services/DashboardStatsService.php
|   App\Services\ReportExportService  →  app/Services/ReportExportService.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Admin\ReportController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ViolationLog;
use App\Services\DashboardStatsService;
use App\Services\ReportExportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Class: App\Http\Controllers\Admin\ReportController.
     *
     * index — Opens the reports page.
     *
     * Route: GET /admin/reports (admin.reports), Admin only.
     */
    public function index(Request $request, DashboardStatsService $stats, ReportExportService $exports): View
    {
        $data = $stats->reportSummary($this->rangeFromRequest($request));
        $data['reportType'] = $exports->normalizeType($request->query('type'));
        $data['reportTypes'] = ReportExportService::LABELS;

        return view('admin.reports', $data);
    }

    /**
     * Class: App\Http\Controllers\Admin\ReportController.
     *
     * export — kept for compatibility.
     *
     * Route: GET /admin/reports/export (admin.reports.export).
     *
     * Used by: web.php, routes/web.php.
     */
    public function export(Request $request, DashboardStatsService $stats): StreamedResponse
    {
        $data = $stats->reportSummary($this->rangeFromRequest($request));
        $filename = 'smart-campus-vms-report-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($data): void {
            $out = fopen('php://output', 'w');

            fputcsv($out, ['Smart Campus VMS — System Report']);
            fputcsv($out, ['Generated', now()->toDateTimeString()]);
            fputcsv($out, ['Range', ($data['from'] ?? '').' to '.($data['to'] ?? '')]);
            fputcsv($out, []);

            fputcsv($out, ['User Statistics']);
            fputcsv($out, ['Metric', 'Count']);
            fputcsv($out, ['Total Users (non-admin)', $data['totalUsers']]);
            fputcsv($out, ['Granted', $data['grantedUsers']]);
            fputcsv($out, ['Pending', $data['pendingUsers']]);
            fputcsv($out, ['Locked', $data['lockedUsers']]);
            fputcsv($out, []);

            fputcsv($out, ['Gate Activity (Today)']);
            fputcsv($out, ['Entries', $data['todayEntries']]);
            fputcsv($out, ['Exits', $data['todayExits']]);
            fputcsv($out, ['Access Logs Today', $data['todayAccessLogs']]);
            fputcsv($out, ['Parking Utilization %', $data['parkingUtilization']]);
            fputcsv($out, []);

            fputcsv($out, ['Violations']);
            fputcsv($out, ['Total', $data['totalViolations']]);
            fputcsv($out, ['Active', $data['activeViolations']]);
            fputcsv($out, []);

            fputcsv($out, ['Entries by Day (Last 7 Days)']);
            fputcsv($out, ['Date', 'Day', 'Count']);
            foreach ($data['entriesByDay'] as $day) {
                fputcsv($out, [$day['date'], $day['label'], $day['count']]);
            }
            fputcsv($out, []);

            fputcsv($out, ['Exits by Day (Last 7 Days)']);
            fputcsv($out, ['Date', 'Day', 'Count']);
            foreach ($data['exitsByDay'] as $day) {
                fputcsv($out, [$day['date'], $day['label'], $day['count']]);
            }
            fputcsv($out, []);

            fputcsv($out, ['Violations by Type']);
            fputcsv($out, ['Type', 'Count']);
            foreach ($data['violationsByType'] as $type => $count) {
                fputcsv($out, [$type, $count]);
            }
            fputcsv($out, []);

            fputcsv($out, ['Violations by Location']);
            fputcsv($out, ['Location', 'Count']);
            foreach ($data['violationsByLocation']['labels'] as $i => $label) {
                fputcsv($out, [$label, $data['violationsByLocation']['values'][$i] ?? 0]);
            }
            fputcsv($out, []);

            fputcsv($out, ['Repeat Offenders']);
            fputcsv($out, ['Rank', 'Name', 'ID', 'Type', 'Violations']);
            foreach ($data['repeatOffenders'] as $row) {
                fputcsv($out, [$row['rank'], $row['name'], $row['id_number'], $row['user_type'], $row['violations']]);
            }
            fputcsv($out, []);

            fputcsv($out, ['Recent Violations (last 50)']);
            fputcsv($out, ['Date', 'Violator', 'Plate', 'Type', 'Status']);
            ViolationLog::query()->orderByDesc('created_at')->limit(50)->get()->each(function ($log) use ($out): void {
                fputcsv($out, [
                    $log->created_at?->toDateTimeString() ?? '',
                    $log->violator_name ?? '',
                    $log->plate_number ?? '',
                    $log->violation_type ?? '',
                    $log->status ?? '',
                ]);
            });

            fputcsv($out, []);
            fputcsv($out, ['User Roster (non-admin)']);
            fputcsv($out, ['Name', 'Email', 'Role', 'ID Number', 'Status', 'Strikes']);
            User::query()->with('role')->whereHas('role', fn ($q) => $q->where('role_name', '!=', 'Admin'))
                ->orderBy('fullname')->get()->each(function (User $user) use ($out): void {
                    fputcsv($out, [
                        $user->fullname,
                        $user->email,
                        $user->displayRoleLabel(),
                        $user->id_number,
                        $user->isLocked() ? 'Locked' : $user->status,
                        $user->strike_count,
                    ]);
                });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Class: App\Http\Controllers\Admin\ReportController.
     *
     * exportPdf — Exports the pdf.
     *
     * Used by: web.php.
     *
     * Route: GET /admin/reports/export-pdf (admin.reports.export-pdf), Admin only.
     */
    public function exportPdf(Request $request, ReportExportService $exports): Response
    {
        $type = $exports->normalizeType($request->query('type'));
        $payload = $exports->build($type, $this->rangeFromRequest($request));

        $pdf = Pdf::loadView('admin.reports.pdf', $payload)
            ->setPaper('a4', 'portrait')
            ->setOption('isPhpEnabled', true)
            ->setOption('isHtml5ParserEnabled', true);

        return $pdf->download($exports->fileSlug($type).'.pdf');
    }

    /**
     * Class: App\Http\Controllers\Admin\ReportController.
     *
     * exportExcel — Exports the excel.
     *
     * Used by: web.php.
     *
     * Route: GET /admin/reports/export-excel (admin.reports.export-excel), Admin only.
     */
    public function exportExcel(Request $request, ReportExportService $exports): Response
    {
        $type = $exports->normalizeType($request->query('type'));
        $payload = $exports->build($type, $this->rangeFromRequest($request));
        $binary = $exports->toXlsxBinary($payload);
        $filename = $exports->fileSlug($type).'.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($binary),
        ]);
    }

    /**
     * Class: App\Http\Controllers\Admin\ReportController.
     *
     * rangeFromRequest — @return array{from: Carbon, to: Carbon}.
     * Carbon, to: Carbon}.
     *
     */
    private function rangeFromRequest(Request $request): array
    {
        $fromRaw = trim((string) $request->query('from', ''));
        $toRaw = trim((string) $request->query('to', ''));

        $to = $toRaw !== '' ? Carbon::parse($toRaw)->endOfDay() : Carbon::today()->endOfDay();
        $from = $fromRaw !== '' ? Carbon::parse($fromRaw)->startOfDay() : $to->copy()->subDays(29)->startOfDay();

        return ['from' => $from, 'to' => $to];
    }
}
