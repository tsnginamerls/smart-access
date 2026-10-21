<?php

namespace Tests\Feature;

use App\Services\SmsService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Semaphore rejects every text sent under a sender name it hasn't approved.
 * With no SEMAPHORE_SENDER_NAME the request carries no sendername at all, so
 * Semaphore uses its default ("SEMAPHORE") and the text still goes out.
 */
class SmsSenderNameTest extends TestCase
{
    private function sent(?string $sender): array
    {
        config(['services.semaphore.key' => 'test-key', 'services.semaphore.sender' => $sender]);
        Http::fake(['api.semaphore.co/*' => Http::response([['message_id' => 1]], 200)]);

        $this->assertTrue(app(SmsService::class)->send('0917 123 4567', 'Hello'));

        $request = null;
        Http::assertSent(function (Request $r) use (&$request) {
            $request = $r->data();

            return str_contains($r->url(), '/messages');
        });

        return $request;
    }

    public function test_no_sender_name_is_sent_when_none_is_configured(): void
    {
        $data = $this->sent(null);

        $this->assertArrayNotHasKey('sendername', $data);
        $this->assertSame('639171234567', $data['number']);
    }

    public function test_an_empty_or_quoted_blank_value_counts_as_none(): void
    {
        $this->assertArrayNotHasKey('sendername', $this->sent(''));
        $this->assertArrayNotHasKey('sendername', $this->sent('""'));
    }

    public function test_an_approved_sender_name_is_used_once_set(): void
    {
        $this->assertSame('SmartMarket', $this->sent(' "SmartMarket" ')['sendername']);
    }
}
