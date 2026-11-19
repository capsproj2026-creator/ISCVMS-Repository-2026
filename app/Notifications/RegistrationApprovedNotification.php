<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Notifications/RegistrationApprovedNotification.php
| Class    : App\Notifications\RegistrationApprovedNotification
| Public methods on this class: via, toMail
|
|
| How to follow this file
| Class: App\Notifications\RegistrationApprovedNotification.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationApprovedNotification extends Notification
{
    use Queueable;

    /**
     * Class: App\Notifications\RegistrationApprovedNotification.
     *
     * via — Via.
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Class: App\Notifications\RegistrationApprovedNotification.
     *
     * toMail — To Mail.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Account Registration Is Approved')
            ->greeting('Hello '.$notifiable->fullname.'!')
            ->line('Your registration for the campus Vehicle Management System has been approved.')
            ->action('Sign in to your account', route('login'))
            ->line('Thank you for using Smart Campus VMS.');
    }
}
