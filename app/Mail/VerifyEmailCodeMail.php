<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The 6-digit code a new user types to prove the email address is theirs. */
class VerifyEmailCodeMail extends Mailable
{
    public function __construct(public string $name, public string $code, public int $minutes)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Your Servora verification code: {$this->code}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.verify-code', with: [
            'name' => $this->name, 'code' => $this->code, 'minutes' => $this->minutes,
        ]);
    }
}
