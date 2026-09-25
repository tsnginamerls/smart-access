<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression test for a real bug found in a full-system audit: PayMongo
 * always sends BOTH a test (te=) and live (li=) signature in the same
 * header, alongside the timestamp, comma-separated. Which one to actually
 * verify against depends on which mode YOUR OWN secret key is in — but the
 * code picked te= whenever it was truthy and only fell back to li=
 * otherwise. Since PayMongo always sends a real te= value regardless of
 * mode, a live secret key would always be checked against the wrong
 * (test) signature, and every genuine live-mode webhook would be rejected
 * with 401 forever — meaning orders would only ever get marked paid via
 * the callback() redirect, which isn't reliable if the buyer closes the
 * tab after paying.
 */
class PaymongoWebhookSignatureTest extends TestCase
{
    use RefreshDatabase;

    private function signatureHeader(string $secret, int $timestamp, string $payload, string $forMode): string
    {
        $expected = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);
        $wrong = hash_hmac('sha256', "{$timestamp}.{$payload}", 'a-completely-different-secret');

        $te = $forMode === 'test' ? $expected : $wrong;
        $li = $forMode === 'live' ? $expected : $wrong;

        return "t={$timestamp},te={$te},li={$li}";
    }

    public function test_a_live_secret_key_is_verified_against_the_live_signature(): void
    {
        config([
            'services.paymongo.secret_key' => 'sk_live_abc123',
            'services.paymongo.webhook_secret' => 'whsecret',
        ]);
        $payload = json_encode(['data' => ['attributes' => ['type' => 'unhandled.event', 'data' => []]]]);
        $header = $this->signatureHeader('whsecret', time(), $payload, 'live');

        $response = $this->call('POST', '/webhooks/paymongo', [], [], [], [
            'HTTP_Paymongo-Signature' => $header,
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        $response->assertOk();
    }

    public function test_a_live_secret_key_rejects_a_request_only_matching_the_test_signature(): void
    {
        config([
            'services.paymongo.secret_key' => 'sk_live_abc123',
            'services.paymongo.webhook_secret' => 'whsecret',
        ]);
        $payload = json_encode(['data' => ['attributes' => ['type' => 'unhandled.event', 'data' => []]]]);
        // Correctly signed for TEST mode only — a live key must not accept this.
        $header = $this->signatureHeader('whsecret', time(), $payload, 'test');

        $response = $this->call('POST', '/webhooks/paymongo', [], [], [], [
            'HTTP_Paymongo-Signature' => $header,
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        $response->assertStatus(401);
    }

    public function test_a_test_secret_key_is_verified_against_the_test_signature(): void
    {
        config([
            'services.paymongo.secret_key' => 'sk_test_abc123',
            'services.paymongo.webhook_secret' => 'whsecret',
        ]);
        $payload = json_encode(['data' => ['attributes' => ['type' => 'unhandled.event', 'data' => []]]]);
        $header = $this->signatureHeader('whsecret', time(), $payload, 'test');

        $response = $this->call('POST', '/webhooks/paymongo', [], [], [], [
            'HTTP_Paymongo-Signature' => $header,
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        $response->assertOk();
    }

    public function test_a_test_secret_key_rejects_a_request_only_matching_the_live_signature(): void
    {
        config([
            'services.paymongo.secret_key' => 'sk_test_abc123',
            'services.paymongo.webhook_secret' => 'whsecret',
        ]);
        $payload = json_encode(['data' => ['attributes' => ['type' => 'unhandled.event', 'data' => []]]]);
        $header = $this->signatureHeader('whsecret', time(), $payload, 'live');

        $response = $this->call('POST', '/webhooks/paymongo', [], [], [], [
            'HTTP_Paymongo-Signature' => $header,
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        $response->assertStatus(401);
    }

    public function test_a_missing_signature_header_is_rejected_when_a_secret_is_configured(): void
    {
        config([
            'services.paymongo.secret_key' => 'sk_live_abc123',
            'services.paymongo.webhook_secret' => 'whsecret',
        ]);
        $payload = json_encode(['data' => ['attributes' => ['type' => 'unhandled.event', 'data' => []]]]);

        $response = $this->call('POST', '/webhooks/paymongo', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        $response->assertStatus(401);
    }
}
