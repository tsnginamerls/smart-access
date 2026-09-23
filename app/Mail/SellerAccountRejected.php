<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SellerAccountRejected extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public string $reason) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Update on your Smart Market seller application');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notification', with: [
            'title' => 'Your seller application was not approved',
            'paragraphs' => [
                "Hi {$this->user->name}, after reviewing your submitted documents, the LGU was not able to approve your seller account this time.",
                'You\'re welcome to update your documents and reach out to the admin to have your application reviewed again.',
            ],
            'reason' => $this->reason,
        ]);
    }
}
