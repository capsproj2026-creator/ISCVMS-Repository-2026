<?php

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$regex = new MongoDB\BSON\Regex('lizzie', 'i');

$users = App\Models\User::query()
    ->where(function ($q) use ($regex) {
        $q->where('fullname', 'regex', $regex)
            ->orWhere('Name', 'regex', $regex)
            ->orWhere('name', 'regex', $regex);
    })
    ->get();

echo "USERS ".$users->count()."\n";
foreach ($users as $u) {
    $last = App\Models\GateLog::query()
        ->where('user_id', $u->id)
        ->whereIn('action', ['Entry', 'Exit'])
        ->orderByDesc('timestamp')
        ->first();
    $slot = App\Models\ParkingSlot::query()->where('parked_user_id', $u->id)->first();
    echo json_encode([
        'id' => $u->id,
        'fullname' => $u->fullname,
        'rfid_uid' => $u->rfid_uid,
        'temp_rfid_uid' => $u->temp_rfid_uid,
        'status' => $u->status,
        'email' => $u->email,
        'last_action' => $last?->action,
        'last_result' => $last?->result,
        'last_gate' => $last?->gate_id,
        'last_at' => (string) ($last?->timestamp ?? ''),
        'slot' => $slot ? [
            'id' => $slot->id,
            'status' => $slot->status,
            'label' => $slot->slot_code ?? $slot->code ?? $slot->name ?? null,
        ] : null,
    ], JSON_UNESCAPED_UNICODE), "\n";
}

$visitors = App\Models\Visitor::query()
    ->where(function ($q) use ($regex) {
        $q->where('first_name', 'regex', $regex)
            ->orWhere('last_name', 'regex', $regex)
            ->orWhere('middle_name', 'regex', $regex);
    })
    ->get();

echo "VISITORS ".$visitors->count()."\n";
foreach ($visitors as $v) {
    $last = App\Models\GateLog::query()
        ->where('visitor_id', $v->id)
        ->whereIn('action', ['Entry', 'Exit'])
        ->orderByDesc('timestamp')
        ->first();
    echo json_encode([
        'id' => $v->id,
        'name' => trim(($v->first_name ?? '').' '.($v->middle_name ?? '').' '.($v->last_name ?? '')),
        'status' => $v->status,
        'plate' => $v->plate_number,
        'rfid' => $v->rfid_uid,
        'last_action' => $last?->action,
        'last_result' => $last?->result,
        'last_at' => (string) ($last?->timestamp ?? ''),
    ], JSON_UNESCAPED_UNICODE), "\n";
}
