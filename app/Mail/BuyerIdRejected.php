<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BuyerIdRejected extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public string $reason) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your ID verification needs another look');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notification', with: [
            'title' => "We couldn't verify your ID",
            'paragraphs' => [
                "Hi {$this->user->name}, your Smart Market account is still fully active — this only affects the ID-verified badge on your profile, not your ability to shop.",
                'You can resubmit a clearer copy of your ID from your account settings whenever you\'re ready.',
            ],
            'reason' => $this->reason,
        ]);
    }
}
