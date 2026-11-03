<?php

namespace Tests\Feature;

use App\Livewire\ProductGrid;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\MarketplaceFixtures;
use Tests\TestCase;

/**
 * Catalog cards show real buying signals — the average of approved reviews
 * and units sold on completed orders — and "Top sales" sorts by the latter.
 */
class ProductCardSignalsTest extends TestCase
{
    use MarketplaceFixtures, RefreshDatabase;

    public function test_cards_show_rating_and_units_sold_from_completed_orders_only(): void
    {
        $seller = $this->seller();
        $suman = $this->product($seller, ['name_en' => 'Suman']);
        $this->review($suman, 5);                                       // 1 sold (completed) + 5★
        $this->completedOrder($suman, $this->buyer(), 3);               // +3 sold
        $this->completedOrder($suman, $this->buyer(), 9, null, 'cancelled'); // never counts

        Livewire::withQueryParams(['search' => 'Suman'])->test(ProductGrid::class)
            ->assertSee('5.0')
            ->assertSee(__('product_grid.sold', ['count' => 4]));
    }

    public function test_top_sales_puts_the_best_seller_first(): void
    {
        $seller = $this->seller();
        $slow = $this->product($seller, ['name_en' => 'Slow Seller']);
        $best = $this->product($seller, ['name_en' => 'Best Seller']);
        $this->completedOrder($slow, $this->buyer(), 1);
        $this->completedOrder($best, $this->buyer(), 6);

        Livewire::test(ProductGrid::class)
            ->call('$set', 'sortBy', 'top_sales')
            ->assertSeeInOrder(['Best Seller', 'Slow Seller']);
    }
}
