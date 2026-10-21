<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    private string $apiKey;
    /** Null = Semaphore's default sender; see config/services.php. */
    private ?string $senderName;
    private string $baseUrl = 'https://api.semaphore.co/api/v4';

    public function __construct()
    {
        $this->apiKey = config('services.semaphore.key') ?? '';
        $this->senderName = trim((string) config('services.semaphore.sender'), " \"'") ?: null;
    }

    public function send(string $phone, string $message): bool
    {
        if (empty($this->apiKey)) {
            // Expected in local dev; in production it means every text is
            // silently dropped, so say so in the logs (Admin → Error Logs).
            if (app()->isProduction()) {
                Log::warning('SMS not sent: SEMAPHORE_API_KEY is not set.');
            }
            return false;
        }

        try {
            $response = Http::timeout(15)->post("{$this->baseUrl}/messages", array_filter([
                'apikey'     => $this->apiKey,
                'number'     => $this->normalizePhone($phone),
                'message'    => $message,
                // Omitted when unset, so Semaphore uses its default sender.
                'sendername' => $this->senderName,
            ], fn ($v) => $v !== null));

            // e.g. no credits left, or an unapproved sender name — Semaphore
            // answers with an error status instead of throwing.
            if (! $response->successful()) {
                Log::error("Semaphore SMS rejected ({$response->status()}): " . mb_substr($response->body(), 0, 300));
            }

            return $response->successful();
        } catch (\Throwable $e) {
            Log::error("Semaphore SMS failed: {$e->getMessage()}");
            return false;
        }
    }

    /**
     * Sends after the HTTP response has gone out (Laravel's defer()), so the
     * user's page doesn't wait on the SMS gateway — use for notifications
     * (order and delivery updates, approvals). Login codes must keep using
     * send(), so the user gets an honest delivered/failed answer.
     */
    public function sendLater(string $phone, string $message): void
    {
        \Illuminate\Support\defer(fn () => $this->send($phone, $message));
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '0')) {
            $phone = '63' . substr($phone, 1);
        }
        return $phone;
    }
}
