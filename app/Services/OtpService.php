<?php

namespace App\Services;

use App\Models\OtpCode;
use Illuminate\Support\Str;

class OtpService
{
    public function __construct(private SmsService $sms) {}

    /**
     * @return array{code: string, delivered: bool} 'delivered' reflects
     *         whether the SMS gateway actually accepted the message — false
     *         when Semaphore is unconfigured, down, or rejects the request.
     *         Callers should check it before telling the user "OTP sent";
     *         the code is still persisted either way so a misconfigured
     *         gateway doesn't also break verification for anyone who somehow
     *         still received it (e.g. a delayed retry on Semaphore's side).
     */
    public function send(string $phone): array
    {
        OtpCode::where('phone', $phone)->whereNull('used_at')->delete();

        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        OtpCode::create([
            'phone' => $phone,
            'code' => $code,
            'expires_at' => now()->addMinutes(10),
        ]);

        $delivered = $this->sms->send($phone, "Your Smart Market OTP is: {$code}. Valid for 10 minutes.");

        return ['code' => $code, 'delivered' => $delivered];
    }

    public function verify(string $phone, string $code): bool
    {
        $otp = OtpCode::where('phone', $phone)
            ->where('code', $code)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (! $otp) {
            return false;
        }

        $otp->update(['used_at' => now()]);
        return true;
    }
}
