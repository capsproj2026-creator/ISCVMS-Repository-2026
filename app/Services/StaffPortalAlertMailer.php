<?php

namespace App\Services;

use App\Mail\StaffPortalAlertMail;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * Mirrors in-app notifications to email for Admin, Guard, and VPAF accounts only.
 * Recipients are resolved live by role, so newly granted accounts are included automatically.
 */
class StaffPortalAlertMailer
{
    /** @var list<int> */
    private const STAFF_ALERT_ROLE_IDS = [
        NavigationService::ROLE_ADMIN,
        NavigationService::ROLE_GUARD,
        NavigationService::ROLE_VPAF,
    ];

    public function sendForNotification(Notification $notification): void
    {
        $userId = (int) ($notification->user_id ?? 0);
        if ($userId <= 0) {
            return;
        }

        $recipient = User::query()->find($userId);
        if (! $recipient || ! $recipient->isGranted()) {
            return;
        }

        $roleId = (int) ($recipient->user_role_id ?? 0);
        if (! in_array($roleId, self::STAFF_ALERT_ROLE_IDS, true)) {
            return;
        }

        $email = strtolower(trim((string) ($recipient->email ?? '')));
        if ($email === '' || str_ends_with($email, '.invalid') || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return;
        }

        $routeName = NavigationService::notificationsRouteFor($recipient);
        $portalUrl = $routeName ? route($routeName) : url('/');

        try {
            Mail::to($email)->send(new StaffPortalAlertMail(
                recipientName: $recipient->fullname ?: $recipient->displayName(),
                roleLabel: $this->roleLabel($roleId),
                notificationTitle: (string) ($notification->title ?? 'Portal notification'),
                notificationMessage: (string) ($notification->message ?? ''),
                notificationType: (string) ($notification->type ?? 'System'),
                portalUrl: $portalUrl,
            ));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function roleLabel(int $roleId): string
    {
        return match ($roleId) {
            NavigationService::ROLE_ADMIN => 'Admin',
            NavigationService::ROLE_GUARD => 'Guard',
            NavigationService::ROLE_VPAF => 'VPAF',
            default => 'Staff',
        };
    }
}
