<?php

namespace Tests\Feature;

use App\Livewire\AdminAnalytics;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** KPI cards stay tidy on a phone: values never wrap and show the real figure even before the count-up runs. */
class AdminAnalyticsCardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_kpi_values_render_formatted_and_unbreakable(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Order::create([
            'buyer_id' => User::factory()->create(['role' => 'buyer'])->id,
            'status' => 'completed', 'subtotal' => 1145, 'total' => 1145, 'completed_at' => now(),
        ]);

        $html = Livewire::actingAs($admin)->test(AdminAnalytics::class)->html();

        $this->assertMatchesRegularExpression('/whitespace-nowrap tabular-nums"\s+title="₱1,145"\s+data-count-target="1145(\.0+)?" data-count-prefix="₱">₱1,145</', $html);
        $this->assertStringContainsString('>Completed Orders</p>', $html);
    }
}
