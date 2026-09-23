<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SellerRegistrationReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'We received your seller registration');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notification', with: [
            'title' => 'Registration received, ' . $this->user->name,
            'paragraphs' => [
                'Thanks for registering ' . ($this->user->seller?->business_name ?? 'your business') . ' on Smart Market. Your account and business documents are now under LGU review.',
                "You'll get your seller dashboard and be able to start listing products as soon as you're approved — usually within 1–2 business days. We'll email you the moment a decision is made.",
            ],
        ]);
    }
}
