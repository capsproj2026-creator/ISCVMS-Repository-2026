<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Mail/PasswordResetMail.php
| Class    : App\Mail\PasswordResetMail
| Other files that mention this class (2 of 2):
|   app/Http/Controllers/Auth/ForgotPasswordController.php
|   tests/Feature/ForgotPasswordTest.php
| Public methods on this class: envelope, content
|
|
| How to follow this file
| Class: App\Mail\PasswordResetMail.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PasswordResetMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Class: App\Mail\PasswordResetMail.
     *
     * __construct — Sets up a new PasswordResetMail object with the values passed in.
     */
    public function __construct(
        public string $ownerName,
        public string $resetUrl,
        public int $expireMinutes = 60,
    ) {
    }

    /**
     * Class: App\Mail\PasswordResetMail.
     *
     * envelope — Envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Reset your campus portal password',
        );
    }

    /**
     * Class: App\Mail\PasswordResetMail.
     *
     * content — Content.
     *
     * Returns new ( view: 'emails.password-reset', ).
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.password-reset',
        );
    }
}
