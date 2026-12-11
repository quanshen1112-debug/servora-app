<?php

namespace App\Mail;

use App\Models\SupportTicket;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Reminder email sent when Servora customer service replies. It does NOT contain the reply text:
 * the user comes back to the website to read it.
 */
class SupportReplyMail extends Mailable
{
    public function __construct(public SupportTicket $ticket, public string $replyText)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Servora customer service has replied to you ({$this->ticket->code})");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.support-reply', with: [
            'name'     => $this->ticket->name,
            'code'     => $this->ticket->code,
            'subject'  => $this->ticket->subject,
            'viewUrl'  => route('support.track', ['email' => $this->ticket->email, 'code' => $this->ticket->code]),
        ]);
    }
}
