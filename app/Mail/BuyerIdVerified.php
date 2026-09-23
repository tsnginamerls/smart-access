<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BuyerIdVerified extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your ID has been verified');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notification', with: [
            'title' => "You're ID-verified, {$this->user->name}!",
            'paragraphs' => [
                'An admin has confirmed the government ID on your Smart Market account. Your profile now shows a verified badge, which helps sellers trust orders coming from you.',
            ],
        ]);
    }
}
