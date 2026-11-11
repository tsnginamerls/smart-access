<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\MarketplaceFixtures;
use Tests\TestCase;

/**
 * Seller verification is enforced everywhere, not just on the seller pages:
 * a seller whose LGU verification is revoked (or never granted) has no
 * products on the storefront, and the token API's seller routes need the
 * same approval and accepted Terms as the website.
 */
class SellerVerificationGatesTest extends TestCase
{
    use MarketplaceFixtures, RefreshDatabase;

    public function test_revoking_a_sellers_verification_takes_their_products_off_the_storefront(): void
    {
        $seller = $this->seller();
        $product = $this->product($seller, ['name_en' => 'Revoked Suman']);

        $this->assertSame(1, Product::listed()->count());
        $this->getJson('/api/products')->assertOk()->assertSee('Revoked Suman');

        $seller->forceFill(['lgu_verified' => false, 'verified_at' => null])->save();

        $this->assertSame(0, Product::listed()->count());
        $this->assertFalse($product->fresh('seller')->isListed());
        $this->getJson('/api/products')->assertOk()->assertDontSee('Revoked Suman');
        $this->get(route('products.show', $product))->assertNotFound();
    }

    public function test_the_seller_api_needs_a_verified_seller_who_accepted_the_current_terms(): void
    {
        $seller = $this->seller();
        $user = $seller->user;
        Sanctum::actingAs($user);

        $this->getJson('/api/seller/dashboard')->assertOk();

        $user->forceFill(['terms_accepted_at' => null, 'terms_version' => null])->save();
        $this->getJson('/api/seller/dashboard')->assertForbidden()->assertJsonPath('terms_url', route('seller.terms'));
        $this->postJson('/api/seller/products', [])->assertForbidden();

        $user->forceFill(['terms_accepted_at' => now(), 'terms_version' => \App\Services\SellerTerms::version()])->save();
        // Through the user's own (already loaded) relation, as a fresh request would see it.
        $user->seller->forceFill(['lgu_verified' => false])->save();
        $this->getJson('/api/seller/dashboard')->assertForbidden();
    }
}
