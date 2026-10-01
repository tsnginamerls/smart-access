<?php

namespace Tests\Feature;

use App\Services\SmsService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Notification SMS go out after the response (defer()) so pages don't wait
 * on the SMS gateway; the message itself must still be sent.
 */
class SmsSendLaterTest extends TestCase
{
    public function test_send_later_still_delivers_the_message(): void
    {
        $this->withoutDefer(); // run deferred callbacks immediately in tests
        config(['services.semaphore.key' => 'test-key']);
        Http::fake(['api.semaphore.co/*' => Http::response(['status' => 'success'], 200)]);

        app(SmsService::class)->sendLater('09171234567', 'Your order is ready.');

        Http::assertSent(fn ($request) => $request['message'] === 'Your order is ready.'
            && $request['number'] === '639171234567');
    }
}
