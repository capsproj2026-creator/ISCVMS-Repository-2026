<?php

namespace App\Observers;

use App\Models\Notification;
use App\Services\StaffPortalAlertMailer;

/**
 * When an in-app notification is created for Admin / Guard / VPAF, also email that recipient.
 */
class NotificationObserver
{
    public function __construct(
        private readonly StaffPortalAlertMailer $mailer,
    ) {
    }

    public function created(Notification $notification): void
    {
        $this->mailer->sendForNotification($notification);
    }
}
