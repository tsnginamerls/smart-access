<?php

namespace Tests\Feature;

use App\Livewire\BuyerCart;
use App\Models\CartItem;
use App\Models\ProductView;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\MarketplaceFixtures;
use Tests\TestCase;

/**
 * A buyer's pages open whatever the buyer did before — in particular when a
 * product in their cart was deleted afterwards. The cart badge sits in the
 * header of every page, so one deleted product used to give that buyer a
 * 500 on every page (they couldn't even reach the home page).
 */
class BuyerDashboardRegressionTest extends TestCase
{
    use MarketplaceFixtures, RefreshDatabase;

    public function test_the_dashboard_opens_for_a_buyer_with_orders_views_and_a_deleted_product(): void
    {
        $seller = $this->seller();
        $kept = $this->product($seller, ['name_en' => 'Suman']);
        $gone = $this->product($seller, ['name_en' => 'Old Puto']);
        $buyer = $this->buyer();

        $this->completedOrder($kept, $buyer, 2);
        $this->completedOrder($gone, $buyer, 1);
        $this->completedOrder($kept, $buyer, 1, null, 'pending');
        foreach ([$kept, $gone] as $p) {
            ProductView::create(['product_id' => $p->id, 'user_id' => $buyer->id, 'viewed_at' => now()]);
        }
        $gone->delete();

        $this->actingAs($buyer)->get(route('buyer.dashboard'))->assertOk();
    }

    public function test_a_product_deleted_from_the_cart_no_longer_breaks_any_page(): void
    {
        $seller = $this->seller();
        $kept = $this->product($seller, ['name_en' => 'Suman', 'price' => 50]);
        $gone = $this->product($seller, ['name_en' => 'Old Puto', 'price' => 30]);
        $buyer = $this->buyer();
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $kept->id, 'qty' => 2]);
        $orphan = CartItem::create(['user_id' => $buyer->id, 'product_id' => $gone->id, 'qty' => 1]);

        // A row left behind from before deleting cleaned the cart (as on the live site).
        $gone->deleteQuietly();
        $this->assertNotNull($orphan->fresh());

        $this->actingAs($buyer);
        $this->get('/')->assertOk();
        $this->get(route('buyer.dashboard'))->assertOk();
        $this->get(route('buyer.cart'))->assertOk()->assertSee('Suman')->assertDontSee('Old Puto');
        Livewire::test(BuyerCart::class)->assertOk();
    }

    public function test_deleting_a_product_takes_it_out_of_every_cart(): void
    {
        $product = $this->product($this->seller());
        $item = CartItem::create(['user_id' => $this->buyer()->id, 'product_id' => $product->id, 'qty' => 1]);

        $product->delete();

        $this->assertNull($item->fresh());
    }
}
