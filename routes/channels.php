<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : routes/channels.php
| Realtime broadcast channels (Laravel Echo / Reverb).
| Wired in by bootstrap/app.php (channels:).
|   App.Models.User.{id}  → private channel for one user (class App\Models\User)
|   gate.scans  → Admin and Guard; used by the gate monitor
|
|
| How to follow this file
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('gate.scans', function ($user) {
    if (! $user) {
        return false;
    }

    // Prefer role ids (Admin=1, Guard=2) so auth works even if the role relation is unloaded.
    if (in_array((int) ($user->user_role_id ?? 0), [1, 2], true)) {
        return true;
    }

    return in_array($user->roleName(), ['Admin', 'Guard'], true);
});

Broadcast::channel('ai.parking', function ($user) {
    if (! $user) {
        return false;
    }

    if (in_array((int) ($user->user_role_id ?? 0), [1, 2], true)) {
        return true;
    }

    return in_array($user->roleName(), ['Admin', 'Guard'], true);
});
