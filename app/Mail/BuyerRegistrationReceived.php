<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Buyers are NOT gated behind approval — they can shop immediately after
 * registering. This email is deliberately worded to reflect that (unlike
 * the seller version): it confirms their account is active and explains
 * that ID verification is a separate, optional trust step, not a
 * login/shopping requirement.
 */
class BuyerRegistrationReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Welcome to Smart Market!');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notification', with: [
            'title' => "Welcome, {$this->user->name}!",
            'paragraphs' => [
                'Your Smart Market account is ready — you can start browsing and shopping from local sellers across Surigao del Sur right away.',
                "We're also reviewing the government ID you submitted at registration. This just unlocks a small trust badge on your profile — you don't need to wait for it to place orders.",
            ],
            'ctaUrl'  => route('login'),
            'ctaText' => 'Start shopping',
        ]);
    }
}
