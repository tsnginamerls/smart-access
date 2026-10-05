<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * One email for every order-tracking / harvest-alert message, built by
 * App\Services\UserNotifier (already translated into the user's language).
 * Renders with the shared emails.notification template.
 */
class UserNotificationMail extends Mailable
{
    use Queueable;

    /**
     * @param  list<string>  $paragraphs
     * @param  array<string, string>  $details  label => value rows
     */
    public function __construct(
        public string $subjectLine,
        public array $paragraphs,
        public array $details = [],
        public ?string $code = null,
        public ?string $codeLabel = null,
        public ?string $ctaUrl = null,
        public ?string $ctaText = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine . ' - Smart Market');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notification', with: array_filter([
            'title'      => $this->subjectLine,
            'paragraphs' => $this->paragraphs,
            'details'    => $this->details ?: null,
            'code'       => $this->code,
            'codeLabel'  => $this->codeLabel,
            'ctaUrl'     => $this->ctaUrl,
            'ctaText'    => $this->ctaText,
        ], fn ($v) => $v !== null));
    }
}
