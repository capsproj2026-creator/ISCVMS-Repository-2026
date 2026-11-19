<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Notifications/EmailVerificationNotification.php
| Class    : App\Notifications\EmailVerificationNotification
| Public methods on this class: via, toMail
|
|
| How to follow this file
| Class: App\Notifications\EmailVerificationNotification.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailVerificationNotification extends Notification
{
    use Queueable;

    /**
     * Class: App\Notifications\EmailVerificationNotification.
     *
     * __construct — Sets up a new EmailVerificationNotification object with the values passed
     * in.
     */
    public function __construct(
        private readonly string $code,
    ) {
    }

    /**
     * Class: App\Notifications\EmailVerificationNotification.
     *
     * via — Via.
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Class: App\Notifications\EmailVerificationNotification.
     *
     * toMail — To Mail.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $recipientName = property_exists($notifiable, 'fullname') ? $notifiable->fullname : 'Applicant';
        $emailAddress = method_exists($notifiable, 'routeNotificationFor')
            ? $notifiable->routeNotificationFor('mail')
            : ($notifiable->email ?? '');

        return (new MailMessage)
            ->subject('Verify Your Email Address')
            ->greeting('Hello '.$recipientName.'!')
            ->line('Thank you for registering for the Smart Campus Vehicle Management System.')
            ->line('Please verify your email address before signing in.')
            ->line('Your verification code is:')
            ->line('**'.$this->code.'**')
            ->action('Verify Email', route('register', ['email' => $emailAddress]))
            ->line('This code will expire in 24 hours.')
            ->line('If you did not request this verification, please ignore this email.');
    }
}
