<?php

namespace Tests\Feature;

use App\Mail\SellerAccountApproved;
use App\Models\User;
use App\Services\MailNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Queued account emails need a running worker in the container, or they never leave the jobs table. */
class QueueWorkerTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_container_runs_a_queue_worker(): void
    {
        $conf = file_get_contents(base_path('docker/supervisord.conf'));

        $this->assertStringContainsString('[program:queue]', $conf);
        $this->assertStringContainsString('artisan queue:work', $conf);
    }

    public function test_approval_emails_are_queued_for_the_worker(): void
    {
        Mail::fake();
        $user = User::factory()->create(['role' => 'seller', 'email' => 'seller@example.com']);

        $this->assertTrue(MailNotifier::send($user->email, new SellerAccountApproved($user)));
        Mail::assertQueued(SellerAccountApproved::class, fn ($m) => $m->hasTo('seller@example.com'));
    }
}
