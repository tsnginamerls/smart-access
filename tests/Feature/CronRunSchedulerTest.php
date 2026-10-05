<?php

namespace Tests\Feature;

use Tests\TestCase;

class CronRunSchedulerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.cron.secret' => 'test-secret-value']);

        // These tests are about the secret, not the jobs. At 2:30am Manila
        // time nothing in routes/console.php is due, so schedule:run doesn't
        // spawn real `artisan` subprocesses (which can't see the in-memory
        // test database and would log failures).
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-01-15 02:30', 'Asia/Manila'));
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
