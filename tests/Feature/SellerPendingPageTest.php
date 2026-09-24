<?php

namespace Tests\Feature;

use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression test: /seller/pending was a completely static view with no
 * conditional logic at all — an admin-rejected seller (lgu_verified=false,
 * rejection_reason set) saw the exact same "still under review" message as
 * a genuinely pending one, with the rejection reason (already sent by
 * SMS/email at rejection time) never surfaced anywhere in the app itself.
 */
class SellerPendingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_genuinely_pending_seller_sees_the_waiting_message(): void
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co', 'lgu_verified' => false]);

        $response = $this->actingAs($sellerUser)->get(route('seller.pending'));

        $response->assertOk();
        $response->assertSee(__('seller.pending_heading'));
        $response->assertDontSee(__('seller.rejected_heading'));
    }

    public function test_a_rejected_seller_sees_the_rejection_reason_instead_of_waiting_message(): void
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        Seller::create([
            'user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co',
            'lgu_verified' => false, 'rejection_reason' => 'Business permit photo was unreadable.',
        ]);

        $response = $this->actingAs($sellerUser)->get(route('seller.pending'));

        $response->assertOk();
        $response->assertSee(__('seller.rejected_heading'));
        $response->assertSee('Business permit photo was unreadable.');
        $response->assertDontSee(__('seller.pending_step2_title'));
    }
}
