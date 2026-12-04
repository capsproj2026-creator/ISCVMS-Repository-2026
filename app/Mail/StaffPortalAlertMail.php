<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email mirror of an in-app portal notification for Admin, Guard, or VPAF accounts.
 */
class StaffPortalAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $recipientName,
        public string $roleLabel,
        public string $notificationTitle,
        public string $notificationMessage,
        public string $notificationType,
        public string $portalUrl,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[ISC VMS] '.$this->notificationTitle,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.staff_portal_alert',
        );
    }
}
