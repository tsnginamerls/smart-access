<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminTwoFactorCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $code, public int $expiresInMinutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your Smart Market admin login code');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin-2fa-code',
            with: ['code' => $this->code, 'expiresInMinutes' => $this->expiresInMinutes],
        );
    }
}
