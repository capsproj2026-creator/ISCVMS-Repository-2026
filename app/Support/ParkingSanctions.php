<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Support/ParkingSanctions.php
| Class    : App\Support\ParkingSanctions
| Other project classes used by this file:
|   App\Models\UserSuspension  →  app/Models/UserSuspension.php
| Other files that mention this class (2 of 2):
|   app/Http/Controllers/Admin/ViolationController.php
|   app/Services/DashboardStatsService.php
|
|
| How to follow this file
| Class: App\Support\ParkingSanctions.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Support;

use App\Models\UserSuspension;

class ParkingSanctions
{
    /**
     * Class: App\Support\ParkingSanctions.
     *
     * activeUserIds — Users with a GSU-approved suspension or VPAF-approved revocation in force.
     * or VPAF-approved revocation in force.
     *
     * @return list<int>.
     *
     * Used by: ViolationController.php, DashboardStatsService.php.
     */
    public static function activeUserIds(): array
    {
        return UserSuspension::query()
            ->where('is_suspended', true)
            ->get(['user_id', 'is_suspended', 'suspended_until'])
            ->filter(fn (UserSuspension $row) => $row->isActive())
            ->map(fn (UserSuspension $row) => (int) $row->user_id)
            ->unique()
            ->values()
            ->all();
    }
}
