<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Mail/RegistrationStatusMail.php
| Class    : App\Mail\RegistrationStatusMail
| Other files that mention this class (2 of 2):
|   app/Console/Commands/TestMailCommand.php
|   app/Http/Controllers/Admin/RegistrationController.php
| Public methods on this class: envelope, content
|
|
| How to follow this file
| Class: App\Mail\RegistrationStatusMail.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Mailable sent when an admin approves or declines a vehicle registration request.
 */
class RegistrationStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Class: App\Mail\RegistrationStatusMail.
     *
     * __construct — Fills in a new object with the values it needs.
     */
    public function __construct(
        public string $ownerName,
        public string $status,
        public ?string $remarks = null,
    ) {
    }

    /**
     * Class: App\Mail\RegistrationStatusMail.
     *
     * envelope — Subject line changes depending on whether the registration was approved or
     * declined.
     *
     * declined.
     */
    public function envelope(): Envelope
    {
        $subject = match ($this->status) {
            'Approved' => 'Vehicle Registration Approved',
            'Approval removed' => 'Vehicle Registration Returned to Pending',
            default => 'Vehicle Registration Declined',
        };

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Class: App\Mail\RegistrationStatusMail.
     *
     * content — Renders the registration status email using our custom Blade template.
     *
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.registration_status',
        );
    }
}
