<?php

namespace Tests\Feature;

use Tests\TestCase;

class CronRunSchedulerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.cron.secret' => 'test-secret-value']);
    }

    public function test_rejects_a_request_with_no_secret(): void
    {
        $this->postJson('/api/cron/run-scheduler')->assertStatus(403);
    }

    public function test_rejects_a_request_with_the_wrong_secret(): void
    {
        $this->postJson('/api/cron/run-scheduler', [], ['X-Cron-Secret' => 'wrong'])
            ->assertStatus(403);
    }

    public function test_rejects_when_no_secret_is_configured_at_all(): void
    {
        config(['services.cron.secret' => null]);

        $this->postJson('/api/cron/run-scheduler', [], ['X-Cron-Secret' => 'anything'])
            ->assertStatus(403);
    }

    public function test_accepts_the_correct_secret_via_header(): void
    {
        $this->postJson('/api/cron/run-scheduler', [], ['X-Cron-Secret' => 'test-secret-value'])
            ->assertStatus(200)
            ->assertJson(['ok' => true]);
    }

    public function test_accepts_the_correct_secret_via_query_string(): void
    {
        $this->postJson('/api/cron/run-scheduler?secret=test-secret-value')
            ->assertStatus(200)
            ->assertJson(['ok' => true]);
    }
}
