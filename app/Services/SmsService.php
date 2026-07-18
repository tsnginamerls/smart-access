<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    private string $apiKey;
    private string $senderName;
    private string $baseUrl = 'https://api.semaphore.co/api/v4';

    public function __construct()
    {
        $this->apiKey = config('services.semaphore.key', '');
        $this->senderName = config('services.semaphore.sender', 'SmartMkt');
    }

    public function send(string $phone, string $message): bool
    {
        // Use Semaphore if API key is configured
        if (!empty($this->apiKey)) {
            try {
                $response = Http::post("{$this->baseUrl}/messages", [
                    'apikey'     => $this->apiKey,
                    'number'     => $this->normalizePhone($phone),
                    'message'    => $message,
                    'sendername' => $this->senderName,
                ]);
                return $response->successful();
            } catch (\Throwable $e) {
                Log::error("Semaphore SMS failed: {$e->getMessage()}");
            }
        }

        // Free fallback: ntfy.sh push notification (no account or key required)
        return $this->sendViaNtfy($phone, $message);
    }

    public function ntfyTopic(string $phone): string
    {
        return 'sm-otp-' . preg_replace('/\D/', '', $phone);
    }

    private function sendViaNtfy(string $phone, string $message): bool
    {
        try {
            Http::withHeaders([
                'Title'    => 'Smart Market OTP',
                'Priority' => 'high',
                'Tags'     => 'key,lock',
            ])->post('https://ntfy.sh/' . $this->ntfyTopic($phone), $message);

            Log::info("ntfy OTP sent → topic: " . $this->ntfyTopic($phone));
            return true;
        } catch (\Throwable $e) {
            Log::error("ntfy send failed: {$e->getMessage()}");
            return false;
        }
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
