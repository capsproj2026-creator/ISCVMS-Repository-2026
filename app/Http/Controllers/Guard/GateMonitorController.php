<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/Guard/GateMonitorController.php
| Class    : App\Http\Controllers\Guard\GateMonitorController
| URLs that call this class (open the route file and find the path):
|   GET /guard/gate → index() | name: guard.gate | role: Guard | routes/web.php
|   GET /guard/gate/status → status() | name: guard.gate.status | role: Guard | routes/web.php
|   POST /guard/gate/open → open() | name: guard.gate.open | role: Guard | routes/web.php
|   POST /guard/gate/scan → scan() | name: guard.gate.scan | role: Guard | routes/web.php
| Views or Blade templates this class opens or includes:
|   guard.gate-monitor  →  resources/views/guard/gate-monitor.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\GateLog  →  app/Models/GateLog.php
|   App\Services\GateHardwareService  →  app/Services/GateHardwareService.php
|   App\Services\GateLogService  →  app/Services/GateLogService.php
|   App\Support\GateScanPresenter  →  app/Support/GateScanPresenter.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\Guard\GateMonitorController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\Guard;

use App\Http\Controllers\Controller;
use App\Models\GateLog;
use App\Services\GateHardwareService;
use App\Services\GateLogService;
use App\Support\GateScanPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use InvalidArgumentException;

class GateMonitorController extends Controller
{
    /**
     * Class: App\Http\Controllers\Guard\GateMonitorController.
     *
     * index — Opens the gate page.
     *
     * Route: GET /guard/gate (guard.gate), Guard only.
     */
    public function index(Request $request): View
    {
        $action = $this->actionFromRequest($request);
        $logs = $this->filteredLogs($action, 10);
        $latestLog = $logs->first();
        $initialLatestScan = null;
        if ($latestLog) {
            // Seed client knownLatestId only — do not auto-display an old card on page load.
            $initialLatestScan = GateScanPresenter::fromLog($latestLog, withStats: true);
        }

        return view('guard.gate-monitor', [
            'recentLogs' => $logs,
            'recentFeed' => $logs->map(fn (GateLog $log) => GateScanPresenter::feedItem($log))->values()->all(),
            'latestLog' => $latestLog,
            'initialLatestScan' => $initialLatestScan,
            'todayEntries' => app(GateLogService::class)->todayCount('Entry'),
            'todayExits' => app(GateLogService::class)->todayCount('Exit'),
            'filterAction' => $action,
            'gateStatuses' => array_values(array_filter(
                app(GateHardwareService::class)->statuses(),
                static fn (array $gate): bool => ($gate['gate_id'] ?? '') === 'GATE-IN-1'
            )),
            'gateStatusUrl' => route('guard.gate.status'),
            'gateOpenUrl' => route('guard.gate.open'),
        ]);
    }

    /**
     * Class: App\Http\Controllers\Guard\GateMonitorController.
     *
     * status — Loads the gate status data.
     *
     * Route: GET /guard/gate/status (guard.gate.status), Guard only.
     */
    public function status(GateHardwareService $hardware): JsonResponse
    {
        // Newest row by id, not timestamp. A tap can be stored with a clock
        // the browser already knows, and a timestamp sort then hides it.
        $latestLog = GateLog::query()
            ->with(['user.role', 'user.vehicleType', 'visitor.vehicleType'])
            ->orderByDesc('id')
            ->first();

        $latestScan = $latestLog
            ? GateScanPresenter::fromLog($latestLog, withStats: true)
            : null;

        $recent = GateLog::query()
            ->with(['user.role', 'user.vehicleType', 'visitor.vehicleType'])
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(fn (GateLog $log) => GateScanPresenter::feedItem($log))
            ->values()
            ->all();

        return response()->json([
            'ok' => true,
            'gates' => $hardware->statuses(),
            'latest_scan' => $latestScan,
            'recent_logs' => $recent,
        ]);
    }

    /**
     * Class: App\Http\Controllers\Guard\GateMonitorController.
     *
     * open — Saves the gate open form.
     *
     * Route: POST /guard/gate/open (guard.gate.open), Guard only.
     */
    public function open(Request $request, GateHardwareService $hardware): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'gate_id' => ['required', 'string', 'in:GATE-IN-1'],
            'reason' => ['required', 'string', 'min:3', 'max:200'],
        ]);

        $result = $hardware->queueOpen(
            $validated['gate_id'],
            $request->user(),
            $validated['reason']
        );

        $actuator = $result['actuator_gate_id'] ?? 'GATE-IN-1';
        $message = $result['online']
            ? "Emergency open queued. Entry boom should move within a few seconds (keep Entry Online)."
            : "Emergency open queued, but Entry ESP32 is Offline — power it, check Wi‑Fi/API_BASE, then try again.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'online' => $result['online'],
                'gate_id' => $result['gate_id'],
                'actuator_gate_id' => $actuator,
                'gates' => $hardware->statuses(),
            ]);
        }

        return redirect()
            ->route('guard.gate')
            ->with($result['online'] ? 'success' : 'error', $message);
    }

    /**
     * Class: App\Http\Controllers\Guard\GateMonitorController.
     *
     * scan — Scans the this.
     *
     * Route: POST /guard/gate/scan (guard.gate.scan), Guard only.
     */
    public function scan(Request $request, GateLogService $gateLogs): RedirectResponse
    {
        $validated = $request->validate([
            'plate_number' => ['required', 'string', 'min:2', 'max:32'],
            'action' => ['required', 'in:Entry,Exit'],
            'return_action' => ['nullable', 'in:Entry,Exit'],
        ]);

        $returnQuery = array_filter([
            'action' => $validated['return_action'] ?? null,
        ], fn ($value) => filled($value));

        try {
            $result = $gateLogs->recordByPlate(
                $validated['plate_number'],
                $validated['action']
            );
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('guard.gate', $returnQuery)
                ->with('error', $e->getMessage())
                ->withInput();
        }

        $boom = $result['boom_online']
            ? 'The boom should open within a few seconds.'
            : 'Entry gate is offline, so the boom will not move until it reconnects.';

        return redirect()
            ->route('guard.gate', $returnQuery)
            ->with(
                'success',
                "{$result['action']} recorded for {$result['name']} ({$result['plate']}) and saved to Access Logs. {$boom}"
            );
    }

    /**
     * Class: App\Http\Controllers\Guard\GateMonitorController.
     *
     * tap — A card tap from the guard computer (USB reader). Same rules as the gate reader.
     *
     * Route: POST /guard/gate/tap (guard.gate.tap), Guard only.
     */
    public function tap(Request $request, \App\Services\RfidAccessService $rfid): JsonResponse
    {
        $validated = $request->validate([
            'uid' => ['required', 'string', 'min:4', 'max:64'],
            'direction' => ['nullable', 'in:Entry,Exit,entry,exit,ENTRY,EXIT'],
        ]);

        $result = $rfid->process(
            $validated['uid'],
            'GATE-IN-1',
            $validated['direction'] ?? 'Entry'
        );

        $scan = null;
        if (! empty($result['log_id'])) {
            $log = GateLog::query()
                ->with(['user.role', 'user.vehicleType', 'visitor.vehicleType'])
                ->find($result['log_id']);
            if ($log) {
                $scan = GateScanPresenter::fromLog($log, withStats: true);
            }
        }

        return response()->json([
            'ok' => true,
            'granted' => (bool) ($result['granted'] ?? false),
            'message' => $result['message'] ?? null,
            'latest_scan' => $scan,
        ]);
    }

    /**
     * Class: App\Http\Controllers\Guard\GateMonitorController.
     *
     * actionFromRequest — Action From Request.
     * from request.
     */
    private function actionFromRequest(Request $request): string
    {
        $action = trim((string) $request->query('action', ''));

        return in_array($action, ['Entry', 'Exit'], true) ? $action : '';
    }

    /**
     * Class: App\Http\Controllers\Guard\GateMonitorController.
     *
     * filteredLogs — Builds the filtered
     * logs.
     *
     */
    private function filteredLogs(string $action, int $limit = 10): Collection
    {
        $query = GateLog::query()
            ->with(['user.role', 'user.vehicleType', 'visitor.vehicleType'])
            ->orderByDesc('id');

        if ($action !== '') {
            $query->where('action', $action);
        }

        return $query->limit($limit)->get();
    }
}
