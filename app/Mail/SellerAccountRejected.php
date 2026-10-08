<?php

namespace App\Mail;

use App\Mail\Concerns\SpeaksRecipientLanguage;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Seller application not approved — in the seller's own language (notify.account_seller_rejected). */
class SellerAccountRejected extends Mailable
{
    use Queueable, SerializesModels, SpeaksRecipientLanguage;

    public function __construct(public User $user, public string $reason) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->t('account_seller_rejected.subject'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notification', with: [
            'title' => $this->t('account_seller_rejected.title'),
            'paragraphs' => [
                $this->t('account_seller_rejected.line', ['name' => $this->user->name]),
                $this->t('account_seller_rejected.line2'),
            ],
            'reason' => $this->reason,
            'reasonLabel' => $this->t('label_reason'),
            'ctaUrl'  => route('login'),
            'ctaText' => $this->t('account_seller_rejected.cta'),
        ]);
    }
}
