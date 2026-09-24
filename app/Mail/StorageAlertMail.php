<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StorageAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public int $threshold,
        public int $bytes,
        public float $percent,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Smart Market: Cloudflare R2 storage at {$this->threshold}% of the free tier");
    }

    public function content(): Content
    {
        $usedGb = number_format($this->bytes / 1_000_000_000, 2);

        return new Content(view: 'emails.notification', with: [
            'title' => 'R2 storage is getting close to the free tier limit',
            'paragraphs' => [
                sprintf(
                    'Combined usage across both Cloudflare R2 buckets is now %.1f%% of the 10GB free tier — %s GB used.',
                    $this->percent,
                    $usedGb
                ),
                'This is just an automated usage check (r2:check-usage) — not a bill from Cloudflare. Take a look at your R2 dashboard and billing settings when you get a chance so nothing catches you off guard.',
            ],
            'ctaUrl' => 'https://dash.cloudflare.com/?to=/:account/r2/overview',
            'ctaText' => 'Open Cloudflare R2 Dashboard',
        ]);
    }
}
