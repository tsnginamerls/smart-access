<?php

namespace App\Mail;

use App\Mail\Concerns\SpeaksRecipientLanguage;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Buyer's government ID verified — in the buyer's own language (notify.account_buyer_verified). */
class BuyerIdVerified extends Mailable
{
    use Queueable, SerializesModels, SpeaksRecipientLanguage;

    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->t('account_buyer_verified.subject'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notification', with: [
            'title' => $this->t('account_buyer_verified.title', ['name' => $this->user->name]),
            'paragraphs' => [$this->t('account_buyer_verified.line')],
        ]);
    }
}
