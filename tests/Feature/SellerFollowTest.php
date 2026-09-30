<?php

namespace Tests\Feature;

use App\Livewire\BuyerFollowedSellers;
use App\Livewire\FollowSellerButton;
use App\Livewire\SellerFollowersList;
use App\Models\Seller;
use App\Models\SellerFollow;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Buyers can follow/unfollow a seller from the seller's public profile page
 * (FollowSellerButton). Buyers see who they follow on the Settings page
 * (BuyerFollowedSellers); sellers see their followers on their own profile
 * page (SellerFollowersList).
 */
class SellerFollowTest extends TestCase
{
    use RefreshDatabase;

    private function makeSeller(string $name = 'Test Seller Co'): Seller
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);

        return Seller::create(['user_id' => $sellerUser->id, 'business_name' => $name, 'lgu_verified' => true]);
    }

    public function test_a_guest_sees_the_follower_count_but_no_follow_button(): void
    {
        $seller = $this->makeSeller();

        $response = $this->get(route('sellers.profile', $seller));

        $response->assertOk();
        $response->assertSee(__('seller.followers_suffix'));
        $response->assertDontSee(__('seller.follow_button'));
    }

    public function test_a_buyer_sees_a_follow_button(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = $this->makeSeller();

        $response = $this->actingAs($buyer)->get(route('sellers.profile', $seller));

        $response->assertSee(__('seller.follow_button'));
    }

    public function test_a_seller_does_not_see_a_follow_button_on_another_sellers_profile(): void
    {
        $viewer = User::factory()->create(['role' => 'seller']);
        Seller::create(['user_id' => $viewer->id, 'business_name' => 'Viewer Shop', 'lgu_verified' => true]);
        $seller = $this->makeSeller();

        $response = $this->actingAs($viewer)->get(route('sellers.profile', $seller));

        $response->assertDontSee(__('seller.follow_button'));
    }

    public function test_a_buyer_can_follow_a_seller(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = $this->makeSeller();

        Livewire::actingAs($buyer)->test(FollowSellerButton::class, ['seller' => $seller])
            ->call('toggle')
            ->assertSet('following', true)
            ->assertSet('followersCount', 1);

        $this->assertDatabaseHas('seller_follows', ['buyer_id' => $buyer->id, 'seller_id' => $seller->id]);
        $this->assertTrue($buyer->fresh()->isFollowing($seller));
    }

    public function test_a_buyer_can_unfollow_a_seller(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = $this->makeSeller();
        SellerFollow::create(['buyer_id' => $buyer->id, 'seller_id' => $seller->id]);

        Livewire::actingAs($buyer)->test(FollowSellerButton::class, ['seller' => $seller])
            ->assertSet('following', true)
            ->call('toggle')
            ->assertSet('following', false)
            ->assertSet('followersCount', 0);

        $this->assertDatabaseMissing('seller_follows', ['buyer_id' => $buyer->id, 'seller_id' => $seller->id]);
    }

    public function test_following_a_seller_twice_does_not_duplicate(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = $this->makeSeller();

        SellerFollow::firstOrCreate(['buyer_id' => $buyer->id, 'seller_id' => $seller->id]);
        SellerFollow::firstOrCreate(['buyer_id' => $buyer->id, 'seller_id' => $seller->id]);

        $this->assertSame(1, SellerFollow::where('buyer_id', $buyer->id)->where('seller_id', $seller->id)->count());
    }

    public function test_the_buyer_settings_page_lists_followed_sellers(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = $this->makeSeller('Aling Nena Store');
        SellerFollow::create(['buyer_id' => $buyer->id, 'seller_id' => $seller->id]);

        $component = Livewire::actingAs($buyer)->test(BuyerFollowedSellers::class);

        $component->assertSee('Aling Nena Store');
    }

    public function test_the_buyer_settings_page_shows_an_empty_state_when_following_nobody(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        $component = Livewire::actingAs($buyer)->test(BuyerFollowedSellers::class);

        $component->assertSee(__('buyer.settings_following_empty'));
    }

    public function test_a_buyer_can_unfollow_from_the_settings_page(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = $this->makeSeller();
        SellerFollow::create(['buyer_id' => $buyer->id, 'seller_id' => $seller->id]);

        Livewire::actingAs($buyer)->test(BuyerFollowedSellers::class)
            ->call('unfollow', $seller->id);

        $this->assertDatabaseMissing('seller_follows', ['buyer_id' => $buyer->id, 'seller_id' => $seller->id]);
    }

    public function test_a_seller_sees_their_followers_on_their_own_profile_page(): void
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'My Shop', 'lgu_verified' => true]);
        $buyer = User::factory()->create(['role' => 'buyer', 'name' => 'Juan Dela Cruz']);
        SellerFollow::create(['buyer_id' => $buyer->id, 'seller_id' => $seller->id]);

        $response = $this->actingAs($sellerUser)->get(route('seller.profile'));

        $response->assertOk();
        $response->assertSee('Juan Dela Cruz');
        $response->assertSee(__('seller.followers_heading', ['count' => 1]));
    }

    public function test_a_sellers_own_profile_shows_an_empty_followers_state(): void
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Empty Shop', 'lgu_verified' => true]);

        $component = Livewire::actingAs($sellerUser)->test(SellerFollowersList::class);

        $component->assertSee(__('seller.followers_empty'));
    }
}
