<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** SMS_DRIVER=textbee sends through an Android phone running the textbee.dev app. */
class SmsTextbeeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.sms.driver' => 'textbee', 'services.textbee.key' => 'tb-key', 'services.semaphore.key' => null]);
    }

    public function test_a_text_goes_to_textbee_with_the_key_and_an_international_number(): void
    {
        Http::fake(['api.textbee.dev/*' => Http::response(['data' => ['success' => true]], 201)]);

        $this->assertTrue(app(SmsService::class)->send('0917 123 4567', 'Your code is 123456'));

        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.textbee.dev/api/v1/gateway/send-sms'
            && $r->hasHeader('x-api-key', 'tb-key')
            && $r['recipients'] === ['+639171234567']
            && $r['message'] === 'Your code is 123456');
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'semaphore'));
    }

    public function test_a_rejected_text_returns_false(): void
    {
        Http::fake(['api.textbee.dev/*' => Http::response(['error' => 'Invalid API key'], 401)]);

        $this->assertFalse(app(SmsService::class)->send('09171234567', 'Hi'));
    }

    public function test_textbee_counts_as_configured_only_with_its_key(): void
    {
        $this->assertTrue(SmsService::isConfigured());

        config(['services.textbee.key' => null]);
        $this->assertFalse(SmsService::isConfigured());

        config(['services.sms.driver' => 'semaphore', 'services.semaphore.key' => 'sem']);
        $this->assertTrue(SmsService::isConfigured());
    }

    public function test_a_rider_signs_in_with_the_code_texted_to_the_riders_phone(): void
    {
        Http::fake(['api.textbee.dev/*' => Http::response(['data' => ['success' => true]], 201)]);
        $rider = User::factory()->create(['role' => 'buyer', 'phone' => '09181234567']);
        $rider->forceFill(['is_rider' => true, 'id_verification_status' => 'verified'])->save();

        $this->post(route('otp.send'), ['phone' => '0918 123 4567']);

        $code = null;
        Http::assertSent(function (Request $r) use (&$code) {
            preg_match('/\b(\d{6})\b/', (string) $r['message'], $m);
            $code = $m[1] ?? null;

            return $r['recipients'] === ['+639181234567'];
        });
        $this->assertNotNull($code, 'the text contains the 6-digit code');

        $this->post(route('otp.verify'), ['code' => $code])->assertRedirect(route('rider.dashboard'));
        $this->assertAuthenticatedAs($rider);
    }

    public function test_otp_sign_in_texts_the_code_through_textbee(): void
    {
        Http::fake(['api.textbee.dev/*' => Http::response(['data' => ['success' => true]], 201)]);
        User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);

        $this->post(route('otp.send'), ['phone' => '09171234567']);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'textbee') && $r['recipients'] === ['+639171234567']);
    }
}
