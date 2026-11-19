<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Support/ViolationStrikeOrdinals.php
| Class    : App\Support\ViolationStrikeOrdinals
| Other project classes used by this file:
|   App\Models\ViolationLog  →  app/Models/ViolationLog.php
| Other files that mention this class (2 of 2):
|   app/Http/Controllers/Admin/ViolationController.php
|   tests/Unit/ViolationStrikeOrdinalsTest.php
|
|
| How to follow this file
| Class: App\Support\ViolationStrikeOrdinals.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Support;

use App\Models\ViolationLog;
use Illuminate\Support\Collection;

/**
 * Map each violation log id to the strike number it represented when it was issued
 * (1st, 2nd, 3rd…), so past cards keep their own bar fill.
 */
class ViolationStrikeOrdinals
{
    /**
     * Class: App\Support\ViolationStrikeOrdinals.
     *
     * forPage — For Page.
     *
     * Used by: ViolationController.php, ViolationStrikeOrdinalsTest.php.
     */
    public static function forPage(Collection $pageLogs): array
    {
        $userIds = $pageLogs
            ->pluck('user_id')
            ->filter(fn ($id) => $id !== null && $id !== '' && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($userIds === []) {
            return [];
        }

        $history = ViolationLog::query()
            ->whereIn('user_id', $userIds)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['_id', 'user_id', 'created_at']);

        $counters = [];
        $map = [];

        foreach ($history as $log) {
            $uid = (string) ((int) $log->user_id);
            $counters[$uid] = ($counters[$uid] ?? 0) + 1;
            $map[(string) $log->getKey()] = $counters[$uid];
        }

        return $map;
    }
}
