<?php

namespace Tests\Feature;

use App\Livewire\AdminSellers;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Regression for a bug found in a whole-app audit (2026-09): the "Pending"
 * badge count (Seller::where('lgu_verified', false)->whereNull('rejection_reason'))
 * deliberately excludes rejected sellers, but the "Pending" TAB's own filter
 * query didn't — so clicking the tab showed a different (larger) set than
 * the count printed right next to it.
 */
class AdminSellersPendingTabTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_pending_tab_excludes_rejected_sellers_same_as_its_own_badge_count(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $pendingUser = User::factory()->create(['role' => 'seller']);
        $pending = Seller::create(['user_id' => $pendingUser->id, 'business_name' => 'Truly Pending Shop']);

        $rejectedUser = User::factory()->create(['role' => 'seller']);
        $rejected = Seller::create([
            'user_id' => $rejectedUser->id,
            'business_name' => 'Rejected Shop',
            'lgu_verified' => false,
            'rejection_reason' => 'Documents did not match.',
        ]);

        $component = Livewire::actingAs($admin)
            ->test(AdminSellers::class)
            ->set('filter', 'pending');

        $sellers = $component->viewData('sellers');

        $this->assertTrue($sellers->contains('id', $pending->id));
        $this->assertFalse($sellers->contains('id', $rejected->id));
    }
}
