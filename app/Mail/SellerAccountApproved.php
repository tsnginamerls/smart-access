<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SellerAccountApproved extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "You're approved to sell on Smart Market");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notification', with: [
            'title' => "You're approved, {$this->user->name}!",
            'paragraphs' => [
                'Great news — the LGU has verified ' . ($this->user->seller?->business_name ?? 'your business') . '. Your seller account is now active.',
                'You can log in and start listing products right away — they\'ll be visible to buyers across Surigao del Sur as soon as you publish them.',
            ],
            'ctaUrl'  => route('login'),
            'ctaText' => 'Log in now',
        ]);
    }
}
