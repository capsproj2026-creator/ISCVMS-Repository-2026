<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Notifications/AccountLockedNotification.php
| Class    : App\Notifications\AccountLockedNotification
| Other files that mention this class (2 of 2):
|   app/Services/SanctionEndorsementService.php
|   app/Services/ViolationEnforcementService.php
| Public methods on this class: via, toMail
|
|
| How to follow this file
| Class: App\Notifications\AccountLockedNotification.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountLockedNotification extends Notification
{
    use Queueable;

    /**
     * Class: App\Notifications\AccountLockedNotification.
     *
     * __construct — Sets up a new AccountLockedNotification object with the values passed in.
     */
    public function __construct(private readonly int $strikeCount)
    {
    }

    /**
     * Class: App\Notifications\AccountLockedNotification.
     *
     * via — Via.
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Class: App\Notifications\AccountLockedNotification.
     *
     * toMail — To Mail.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Parking Privileges Revoked (3rd Offense)')
            ->greeting('Hello '.$notifiable->fullname.'!')
            ->line('You have '.$this->strikeCount.' recorded violations. The GSU endorsed your 3rd offense and the VPAF approved the revocation of your campus parking privileges.')
            ->line('You can still sign in to view your records, but your vehicle can no longer enter campus.')
            ->line('If you believe this is incorrect, please contact the GSU office.')
            ->action('Sign in', route('login'));
    }
}
