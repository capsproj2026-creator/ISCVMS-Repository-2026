<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Services/RegistrationAlertService.php
| Class    : App\Services\RegistrationAlertService
| Other project classes used by this file:
|   App\Models\Notification  →  app/Models/Notification.php
|   App\Models\User  →  app/Models/User.php
| Other files that mention this class (6 of 6):
|   app/Http/Controllers/Auth/RegisterController.php
|   app/Http/Controllers/StalledVehicleController.php
|   app/Http/Controllers/User/OvernightPermitController.php
|   app/Http/Controllers/User/RegistrationResubmitController.php
|   app/Services/SanctionEndorsementService.php
|   app/Services/ViolationEnforcementService.php
| Public methods on this class: notifyAdmins, notifyRole
|
|
| How to follow this file
| Class: App\Services\RegistrationAlertService.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class RegistrationAlertService
{
    /**
     * Class: App\Services\RegistrationAlertService.
     *
     * notifyAdmins — Notifies the admins.
     *
     * OvernightPermitController.php and 2 more.
     *
     * Used by: RegisterController.php, StalledVehicleController.php,
     * OvernightPermitController.php, and 2 more.
     */
    public function notifyAdmins(User $applicant, string $title, string $message): void
    {
        $admins = User::query()
            ->where('user_role_id', NavigationService::ROLE_ADMIN)
            ->where('status', User::STATUS_GRANTED)
            ->get();

        foreach ($admins as $admin) {
            Notification::query()->create([
                'user_id' => $admin->id,
                'sender_id' => $applicant->id,
                'title' => $title,
                'message' => $message,
                'type' => 'System',
                'is_read' => false,
                'created_at' => now(),
            ]);

            Cache::forget('layout.unread_notifications.'.$admin->id.'.'.NavigationService::ROLE_ADMIN);
        }
    }

    /**
     * Class: App\Services\RegistrationAlertService.
     *
     * notifyRole — Notifies the role.
     *
     * Used by: SanctionEndorsementService.php, ViolationEnforcementService.php.
     */
    public function notifyRole(int $roleId, ?int $senderId, string $title, string $message, string $type = 'System'): void
    {
        $users = User::query()
            ->where('user_role_id', $roleId)
            ->where('status', User::STATUS_GRANTED)
            ->get();

        foreach ($users as $user) {
            Notification::query()->create([
                'user_id' => $user->id,
                'sender_id' => $senderId,
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'is_read' => false,
                'created_at' => now(),
            ]);

            Cache::forget('layout.unread_notifications.'.$user->id.'.'.$roleId);
        }
    }
}
