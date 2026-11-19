<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Notifications/ParkingPermitSuspendedNotification.php
| Class    : App\Notifications\ParkingPermitSuspendedNotification
| Other files that mention this class (1 of 1):
|   app/Services/ViolationEnforcementService.php
| Public methods on this class: via, toMail
|
|
| How to follow this file
| Class: App\Notifications\ParkingPermitSuspendedNotification.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Notifications;

use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ParkingPermitSuspendedNotification extends Notification
{
    use Queueable;

    /**
     * Class: App\Notifications\ParkingPermitSuspendedNotification.
     *
     * __construct — Sets up a new ParkingPermitSuspendedNotification object with the values
     * passed in.
     */
    public function __construct(private readonly CarbonInterface $until)
    {
    }

    /**
     * Class: App\Notifications\ParkingPermitSuspendedNotification.
     *
     * via — Via.
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Class: App\Notifications\ParkingPermitSuspendedNotification.
     *
     * toMail — To Mail.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Parking Permit Suspended (2nd Offense)')
            ->greeting('Hello '.$notifiable->fullname.'!')
            ->line('The GSU approved the endorsement of your 2nd offense. Your campus parking permit is suspended for six (6) months.')
            ->line('Your vehicle cannot enter campus until '.ph_date($this->until, 'F j, Y').'.')
            ->line('If you believe this is incorrect, please contact the GSU office.')
            ->action('View my violations', route('user.violations'));
    }
}
