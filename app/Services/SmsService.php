<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends every text the app makes (login OTP, password reset, order and
 * delivery updates) through one of two gateways, picked by SMS_DRIVER:
 *
 * - semaphore (default) — Semaphore's API; texts carry the approved
 *   SEMAPHORE_SENDER_NAME (Semaphore refuses to send for an account without
 *   one).
 * - textbee — an Android phone running the textbee.dev app sends the text
 *   from its own SIM (TEXTBEE_API_KEY); no sender-name approval needed,
 *   recipients see that phone's number.
 */
class SmsService
{
    public const DRIVER_SEMAPHORE = 'semaphore';
    public const DRIVER_TEXTBEE = 'textbee';

    private string $baseUrl = 'https://api.semaphore.co/api/v4';

    /** semaphore | textbee */
    public static function driver(): string
    {
        return strtolower(trim((string) config('services.sms.driver'))) === self::DRIVER_TEXTBEE
            ? self::DRIVER_TEXTBEE
            : self::DRIVER_SEMAPHORE;
    }

    /**
     * Whether the chosen gateway has its key. When false, local dev shows
     * login/reset codes on screen instead ("Test mode"); production never does.
     */
    public static function isConfigured(): bool
    {
        return self::driver() === self::DRIVER_TEXTBEE
            ? filled(config('services.textbee.key'))
            : filled(config('services.semaphore.key'));
    }

    public function send(string $phone, string $message): bool
    {
        if (! self::isConfigured()) {
            // Expected in local dev; in production it means every text is
            // silently dropped, so say so in the logs (Admin → Error Logs).
            if (app()->isProduction()) {
                Log::warning('SMS not sent: no key set for the ' . self::driver() . ' SMS gateway.');
            }
            return false;
        }

        return self::driver() === self::DRIVER_TEXTBEE
            ? $this->sendViaTextbee($phone, $message)
            : $this->sendViaSemaphore($phone, $message);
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

    private function sendViaSemaphore(string $phone, string $message): bool
    {
        // Null = no sendername in the request; see config/services.php.
        $senderName = trim((string) config('services.semaphore.sender'), " \"'") ?: null;

        try {
            $response = Http::timeout(15)->post("{$this->baseUrl}/messages", array_filter([
                'apikey'     => (string) config('services.semaphore.key'),
                'number'     => $this->normalizePhone($phone),
                'message'    => $message,
                'sendername' => $senderName,
            ], fn ($v) => $v !== null));

            // e.g. no credits left, or no approved sender name — Semaphore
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

    private function sendViaTextbee(string $phone, string $message): bool
    {
        try {
            $response = Http::timeout(20)
                ->withHeaders(['x-api-key' => (string) config('services.textbee.key')])
                ->acceptJson()
                ->post((string) config('services.textbee.url'), [
                    'recipients' => ['+' . $this->normalizePhone($phone)],
                    'message'    => $message,
                ]);

            // e.g. wrong API key, or no phone linked / the phone is offline.
            if (! $response->successful()) {
                Log::error("textbee SMS rejected ({$response->status()}): " . mb_substr($response->body(), 0, 300));
            }

            return $response->successful();
        } catch (\Throwable $e) {
            Log::error("textbee SMS failed: {$e->getMessage()}");
            return false;
        }
    }

    /** 09171234567 / +63 917 123 4567 → 639171234567 */
    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '0')) {
            $phone = '63' . substr($phone, 1);
        }
        return $phone;
    }
}
