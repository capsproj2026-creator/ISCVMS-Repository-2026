<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Mail/VisitorPreRegisterMail.php
| Class    : App\Mail\VisitorPreRegisterMail
| Other project classes used by this file:
|   App\Models\Visitor  →  app/Models/Visitor.php
| Other files that mention this class (1 of 1):
|   app/Services/VisitorService.php
| Public methods on this class: envelope, content
|
|
| How to follow this file
| Class: App\Mail\VisitorPreRegisterMail.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Mail;

use App\Models\Visitor;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VisitorPreRegisterMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Class: App\Mail\VisitorPreRegisterMail.
     *
     * __construct — Sets up a new VisitorPreRegisterMail object with the values passed in.
     */
    public function __construct(public Visitor $visitor)
    {
    }

    /**
     * Class: App\Mail\VisitorPreRegisterMail.
     *
     * envelope — Envelope.
     */
    public function envelope(): Envelope
    {
        $code = (string) $this->visitor->confirmation_code;

        return new Envelope(
            subject: 'CSPC visit confirmation — '.$this->visitor->displayName().($code !== '' ? ' ('.$code.')' : ''),
        );
    }

    /**
     * Class: App\Mail\VisitorPreRegisterMail.
     *
     * content — Content.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.visitor_pre_register',
        );
    }
}
