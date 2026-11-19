<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Notifications/RegistrationDeclinedNotification.php
| Class    : App\Notifications\RegistrationDeclinedNotification
| Public methods on this class: via, toMail
|
|
| How to follow this file
| Class: App\Notifications\RegistrationDeclinedNotification.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationDeclinedNotification extends Notification
{
    use Queueable;

    /**
     * Class: App\Notifications\RegistrationDeclinedNotification.
     *
     * __construct — Sets up a new RegistrationDeclinedNotification object with the values passed
     * in.
     */
    public function __construct(
        private readonly string $roleName,
    ) {
    }

    /**
     * Class: App\Notifications\RegistrationDeclinedNotification.
     *
     * via — Via.
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Class: App\Notifications\RegistrationDeclinedNotification.
     *
     * toMail — To Mail.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Registration Was Declined')
            ->greeting('Hello '.$notifiable->fullname.'!')
            ->line('After reviewing your registration, we were unable to approve your account at this time.')
            ->line('Registration type: '.$this->roleName)
            ->line('If you believe this decision is in error, please contact campus administration and verify your submitted details.')
            ->action('Contact Administration', route('login'))
            ->line('Thank you for your interest in the Smart Campus Vehicle Management System.');
    }
}
