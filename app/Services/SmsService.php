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
        $this->apiKey = config('services.semaphore.key') ?? '';
        $this->senderName = config('services.semaphore.sender') ?? 'SmartMkt';
    }

    public function send(string $phone, string $message): bool
    {
        if (empty($this->apiKey)) {
            return false;
        }

        try {
            $response = Http::timeout(15)->post("{$this->baseUrl}/messages", [
                'apikey'     => $this->apiKey,
                'number'     => $this->normalizePhone($phone),
                'message'    => $message,
                'sendername' => $this->senderName,
            ]);
            return $response->successful();
        } catch (\Throwable $e) {
            Log::error("Semaphore SMS failed: {$e->getMessage()}");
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
