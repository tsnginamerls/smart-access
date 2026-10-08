<?php

namespace App\Mail;

use App\Mail\Concerns\SpeaksRecipientLanguage;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Buyer's government ID not verified — in the buyer's own language (notify.account_buyer_rejected). */
class BuyerIdRejected extends Mailable
{
    use Queueable, SerializesModels, SpeaksRecipientLanguage;

    public function __construct(public User $user, public string $reason) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->t('account_buyer_rejected.subject'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notification', with: [
            'title' => $this->t('account_buyer_rejected.title'),
            'paragraphs' => [
                $this->t('account_buyer_rejected.line', ['name' => $this->user->name]),
                $this->t('account_buyer_rejected.line2'),
            ],
            'reason' => $this->reason,
            'reasonLabel' => $this->t('label_reason'),
        ]);
    }
}
