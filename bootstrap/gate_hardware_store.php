<?php
/*
|
|
| How to follow this file
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

/**
 * File-backed gate hardware state shared by:
 * - App\Services\GateHardwareService (Laravel)
 * - bootstrap/rfid_heartbeat_fast.php (no Laravel boot)
 *
 * Keep this file free of Composer/Laravel dependencies.
 */

declare(strict_types=1);

const GATE_HW_ONLINE_AFTER_SEC = 12;
const GATE_HW_COMMAND_TTL_SEC = 60;
const GATE_HW_OPEN_DELIVERIES = 8;

/** @var array<string, string> */
const GATE_HW_GATES = [
    'GATE-IN-1' => 'Entry',
    'GATE-OUT-1' => 'Exit',
];

/**
 * gate_hw_storage_dir — Gate hw storage dir.
 *
 * Plain function in this file.
 *
 * Used by: RfidGateApiTest.php.
 */
function gate_hw_storage_dir(): string
{
    $root = dirname(__DIR__);
    $override = trim((string) (getenv('GATE_HW_STORAGE_DIR') ?: ($_ENV['GATE_HW_STORAGE_DIR'] ?? $_SERVER['GATE_HW_STORAGE_DIR'] ?? '')));
    if ($override !== '') {
        $isAbsolute = str_starts_with($override, '/') || str_starts_with($override, '\\') || preg_match('/^[A-Za-z]:[\\\\\/]/', $override) === 1;
        $dir = $isAbsolute ? $override : $root.DIRECTORY_SEPARATOR.$override;
    } else {
        $dir = $root.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'framework'.DIRECTORY_SEPARATOR.'gate-hw';
    }
    if (! is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    return $dir;
}

/**
 * gate_hw_normalize_id — Gate hw normalize id.
 *
 * Plain function in this file . Returns the value computed in the code below.
 *
 * Used by: GateHardwareService.php.
 */
function gate_hw_normalize_id(string $gateId): ?string
{
    $id = strtoupper(trim($gateId));

    return array_key_exists($id, GATE_HW_GATES) ? $id : null;
}

/**
 * gate_hw_path — Gate hw path.
 *
 * Plain function in this file . Returns the value computed in the code below.
 */
function gate_hw_path(string $gateId): string
{
    return gate_hw_storage_dir().DIRECTORY_SEPARATOR.$gateId.'.json';
}

/**
 * gate_hw_read — @return array{seen_at: int|null, open: array<string, mixed>|null} /.
 *
 * Plain function in this file /.
 */
function gate_hw_read(string $gateId): array
{
    $path = gate_hw_path($gateId);
    if (! is_file($path)) {
        return ['seen_at' => null, 'open' => null];
    }

    $raw = @file_get_contents($path);
    if ($raw === false || $raw === '') {
        return ['seen_at' => null, 'open' => null];
    }

    $data = json_decode($raw, true);
    if (! is_array($data)) {
        return ['seen_at' => null, 'open' => null];
    }

    $seen = $data['seen_at'] ?? null;
    $open = $data['open'] ?? null;

    if (is_array($open)) {
        $expiresAt = (int) ($open['expires_at'] ?? 0);
        if ($expiresAt > 0 && time() > $expiresAt) {
            $open = null;
        }
    } else {
        $open = null;
    }

    return [
        'seen_at' => is_numeric($seen) ? (int) $seen : null,
        'open' => $open,
    ];
}

/**
 * gate_hw_write — @param array{seen_at: int|null, open: array<string, mixed>|null}.
 *
 * Plain function in this file . $state /.
 */
function gate_hw_write(string $gateId, array $state): void
{
    $path = gate_hw_path($gateId);
    $payload = json_encode([
        'seen_at' => $state['seen_at'],
        'open' => $state['open'],
    ], JSON_UNESCAPED_SLASHES);

    if ($payload === false) {
        return;
    }

    $tmp = $path.'.'.getmypid().'.tmp';
    if (@file_put_contents($tmp, $payload, LOCK_EX) === false) {
        return;
    }
    @rename($tmp, $path);
}

/**
 * gate_hw_heartbeat — @return array{ok: bool, gate_id: string, open: bool, command:.
 *
 * Plain function in this file /.
 *
 * Used by: GateHardwareService.php, rfid_heartbeat_fast.php.
 */
function gate_hw_heartbeat(string $gateId): array
{
    $id = gate_hw_normalize_id($gateId);
    if ($id === null) {
        return [
            'ok' => false,
            'gate_id' => strtoupper(trim($gateId)),
            'open' => false,
            'command' => null,
            'hold_ms' => null,
            'open_id' => null,
            'message' => 'Unknown gate_id.',
        ];
    }

    $state = gate_hw_read($id);
    $state['seen_at'] = time();

    $open = false;
    $holdMs = null;
    $openId = null;
    if (is_array($state['open'])) {
        $holdMs = (int) ($state['open']['hold_ms'] ?? 15000);
        $openId = isset($state['open']['open_id']) ? (string) $state['open']['open_id'] : null;
        $remain = (int) ($state['open']['remain'] ?? 1) - 1;
        $open = true;
        if ($remain <= 0) {
            $state['open'] = null;
        } else {
            $state['open']['remain'] = $remain;
            $state['open']['expires_at'] = time() + GATE_HW_COMMAND_TTL_SEC;
        }
    }

    gate_hw_write($id, $state);

    return [
        'ok' => true,
        'gate_id' => $id,
        'open' => $open,
        'command' => $open ? 'open' : null,
        'hold_ms' => $open ? $holdMs : null,
        'open_id' => $open ? $openId : null,
    ];
}

/**
 * gate_hw_store_open — @param array<string, mixed> $payload /.
 *
 * Plain function in this file.
 *
 * Used by: GateHardwareService.php.
 */
function gate_hw_store_open(string $gateId, array $payload): bool
{
    $id = gate_hw_normalize_id($gateId);
    if ($id === null) {
        return false;
    }

    $state = gate_hw_read($id);
    if (! isset($payload['open_id']) || $payload['open_id'] === '') {
        $payload['open_id'] = bin2hex(random_bytes(8));
    }
    $state['open'] = array_merge($payload, [
        'remain' => GATE_HW_OPEN_DELIVERIES,
        'expires_at' => time() + GATE_HW_COMMAND_TTL_SEC,
    ]);
    gate_hw_write($id, $state);

    return true;
}

/**
 * gate_hw_is_online — Gate hw is online.
 *
 * Plain function in this file . Returns false or the value computed in the code below,
 * depending on the check in the code below.
 *
 * Used by: GateHardwareService.php.
 */
function gate_hw_is_online(string $gateId): bool
{
    $id = gate_hw_normalize_id($gateId);
    if ($id === null) {
        return false;
    }

    $seen = gate_hw_read($id)['seen_at'];

    return is_int($seen) && (time() - $seen) <= GATE_HW_ONLINE_AFTER_SEC;
}

/**
 * gate_hw_has_pending_open — Gate hw has pending open.
 *
 * Plain function in this file . Returns false or is_array(gate_hw_read($id)['open']),
 * depending on the check in the code below.
 *
 * Used by: GateHardwareService.php.
 */
function gate_hw_has_pending_open(string $gateId): bool
{
    $id = gate_hw_normalize_id($gateId);
    if ($id === null) {
        return false;
    }

    return is_array(gate_hw_read($id)['open']);
}

/**
 * gate_hw_last_seen_at — Gate hw last seen at.
 *
 * Plain function in this file . Returns null or gate_hw_read($id)['seen_at'], depending on
 * the check in the code below.
 *
 * Used by: GateHardwareService.php.
 */
function gate_hw_last_seen_at(string $gateId): ?int
{
    $id = gate_hw_normalize_id($gateId);
    if ($id === null) {
        return null;
    }

    return gate_hw_read($id)['seen_at'];
}
