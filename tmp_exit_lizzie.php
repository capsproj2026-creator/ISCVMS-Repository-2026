<?php

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = App\Models\User::query()->find(144);
if (! $user || stripos((string) $user->fullname, 'Lizzie Omaga Francisco') === false) {
    fwrite(STDERR, "User 144 is not Lizzie Omaga Francisco\n");
    exit(1);
}

$service = app(App\Services\RfidAccessService::class);
$result = $service->process((string) $user->rfid_uid, 'GATE-OUT-1', 'Exit');

$last = App\Models\GateLog::query()
    ->where('user_id', $user->id)
    ->whereIn('action', ['Entry', 'Exit'])
    ->orderByDesc('timestamp')
    ->first();

echo json_encode([
    'fullname' => $user->fullname,
    'result' => $result,
    'last_action' => $last?->action,
    'last_result' => $last?->result,
    'last_gate' => $last?->gate_id,
    'last_at' => (string) ($last?->timestamp ?? ''),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), "\n";
