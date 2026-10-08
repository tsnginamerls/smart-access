<?php

namespace App\Mail;

use App\Mail\Concerns\SpeaksRecipientLanguage;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Seller approved by the admin — in the seller's own language (notify.account_seller_approved). */
class SellerAccountApproved extends Mailable
{
    use Queueable, SerializesModels, SpeaksRecipientLanguage;

    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->t('account_seller_approved.subject'));
    }

    public function content(): Content
    {
        $business = $this->user->seller?->business_name ?? $this->user->name;

        return new Content(view: 'emails.notification', with: [
            'title' => $this->t('account_seller_approved.title', ['name' => $this->user->name]),
            'paragraphs' => [
                $this->t('account_seller_approved.line', ['business' => $business]),
                $this->t('account_seller_approved.line2'),
            ],
            'ctaUrl'  => route('login'),
            'ctaText' => $this->t('account_seller_approved.cta'),
        ]);
    }
}
