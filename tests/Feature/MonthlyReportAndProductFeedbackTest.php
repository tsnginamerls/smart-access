<?php

namespace Tests\Feature;

use App\Livewire\AdminReviews;
use App\Livewire\ProductGrid;
use App\Models\SiteSetting;
use App\Services\ProductFeedback;
use App\Services\SellerMonthlyReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\Feature\Concerns\MarketplaceFixtures;
use Tests\TestCase;

/**
 * A bad review hides the product until good feedback outweighs it, and the
 * seller's printable monthly report.
 */
class MonthlyReportAndProductFeedbackTest extends TestCase
{
    use MarketplaceFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->withoutDefer();
    }

    // ── Bad feedback hides the product ──────────────────────────────────

    public function test_a_bad_review_hides_the_product_and_a_good_one_brings_it_back(): void
    {
        $seller = $this->seller();
        $product = $this->product($seller, ['name_en' => 'Puto Maya']);

        $this->review($product, 2, 'Sour, not fresh');

        $product->refresh();
        $this->assertTrue($product->isHiddenByFeedback());
        $this->assertFalse($product->isListed());
        Livewire::test(ProductGrid::class)->assertDontSee('Puto Maya');
        $this->get(route('products.show', $product))->assertNotFound();
        $this->actingAs($seller->user)->get(route('products.show', $product))->assertOk(); // owner can still see it
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.hidden_by_feedback']);

        $this->review($product, 5, 'Fresh this time!');

        $this->assertFalse($product->fresh()->isHiddenByFeedback());
        $this->assertTrue($product->fresh()->isListed());
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.restored_by_feedback']);
    }

    public function test_only_good_reviews_after_the_bad_one_count_and_three_stars_are_neutral(): void
    {
        $product = $this->product($this->seller());
        $this->review($product, 5, null, now()->subDays(3)); // before the bad one: doesn't help
        $this->review($product, 1, null, now()->subDays(2));
        $this->review($product, 3, null, now()->subDay());   // neutral

        $this->assertTrue($product->fresh()->isHiddenByFeedback());
        $this->assertSame(1, ProductFeedback::summary($product)['needed']);
    }

    public function test_each_bad_review_needs_the_configured_number_of_good_reviews(): void
    {
        SiteSetting::current()->update(['feedback_restore_reviews' => 2]);
        $product = $this->product($this->seller());
        $this->review($product, 1);
        $this->review($product, 2);
        $this->assertSame(4, ProductFeedback::summary($product)['needed']);

        foreach (range(1, 3) as $i) {
            $this->review($product, 4);
        }
        $this->assertTrue($product->fresh()->isHiddenByFeedback());

        $this->review($product, 5);
        $this->assertFalse($product->fresh()->isHiddenByFeedback());
    }

    public function test_the_buyer_updating_their_bad_review_to_a_good_one_restores_the_product(): void
    {
        $product = $this->product($this->seller());
        $review = $this->review($product, 1, 'Wrong size sent');
        $this->assertTrue($product->fresh()->isHiddenByFeedback());

        $review->update(['rating' => 5, 'body' => 'Seller replaced it quickly, thank you']);

        $this->assertFalse($product->fresh()->isHiddenByFeedback());
    }

    public function test_editing_the_listing_does_not_bring_it_back(): void
    {
        $seller = $this->seller();
        $product = $this->product($seller);
        $this->review($product, 1);

        $product->refresh()->update(['price' => 90, 'description_en' => 'Now even better rice cakes.']);

        $this->assertTrue($product->fresh()->isHiddenByFeedback());
        $this->actingAs($seller->user)->get(route('seller.products'))->assertSee(__('reputation.hidden_badge'));
        $this->actingAs($seller->user)->get(route('seller.reviews'))->assertSee(__('reputation.hidden_title'));
    }

    public function test_an_admin_hiding_a_fake_bad_review_restores_the_product(): void
    {
        $product = $this->product($this->seller());
        $fake = $this->review($product, 1, 'Posted by a rival stall');

        Livewire::actingAs($this->admin())->test(AdminReviews::class)
            ->call('startHide', $fake->id)
            ->set('hideNote', 'Fake review from a competitor')
            ->call('hide');

        $this->assertFalse($product->fresh()->isHiddenByFeedback());
    }

    public function test_the_admin_sets_how_many_good_reviews_restore_a_product(): void
    {
        Livewire::actingAs($this->admin())->test(AdminReviews::class)
            ->set('restoreReviews', 11)->call('saveRules')->assertHasErrors('restoreReviews')
            ->set('restoreReviews', 3)->call('saveRules')->assertHasNoErrors();

        $this->assertSame(3, ProductFeedback::restoreCount());
        $this->withSession(['locale' => 'en'])->get(route('terms'))->assertSee('only after 3 good review(s)');
    }

    // ── Seller monthly report ───────────────────────────────────────────

    public function test_the_monthly_report_shows_that_months_sales_products_and_reviews(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 20)->setTime(12, 0));
        SiteSetting::current()->update(['commission_rate' => 10]);
        $seller = $this->seller(['business_name' => 'Tindahan ni Nena']);
        $suman = $this->product($seller, ['name_en' => 'Suman', 'price' => 50]);
        $this->product($seller, ['name_en' => 'Unsold Tray', 'price' => 300]);
        $buyer = $this->buyer();
        $this->completedOrder($suman, $buyer, 4, now()->setDate(2026, 10, 5));   // ₱200 in October
        $this->completedOrder($suman, $buyer, 2, now()->setDate(2026, 9, 28));   // ₱100 in September
        $this->review($suman, 5, 'Lami kaayo ang suman');               // its own 1 × ₱50 order, today

        $r = (new SellerMonthlyReport($seller, '2026-10'))->build();

        $this->assertSame(250.0, $r['summary']['gross']);               // 4 + 1 suman in October
        $this->assertSame(25.0, $r['summary']['commission']);
        $this->assertSame(225.0, $r['summary']['net']);
        $this->assertSame(150, $r['changes']['gross']);                 // ₱250 vs ₱100 in September
        $this->assertSame(['Suman', 'Unsold Tray'], $r['products']->pluck('product.name_en')->all());
        $this->assertSame(5, $r['products']->first()['units']);
        $this->assertSame(1, $r['reviews']['count']);

        $this->actingAs($seller->user)->get(route('seller.reports.monthly', ['month' => '2026-10']))
            ->assertOk()
            ->assertSee('Tindahan ni Nena')
            ->assertSee('Unsold Tray')
            ->assertSee('Lami kaayo ang suman')
            ->assertSee('₱250.00');
    }

    public function test_only_sellers_can_open_it_and_bad_months_fall_back_to_this_month(): void
    {
        $seller = $this->seller();

        $this->actingAs($this->admin())->get(route('seller.reports.monthly'))->assertForbidden();
        $this->actingAs($this->buyer())->get(route('seller.reports.monthly'))->assertForbidden();

        $this->actingAs($seller->user)->get(route('seller.reports.monthly', ['month' => '2099-01']))
            ->assertRedirect(route('seller.reports.monthly', ['month' => now()->format('Y-m')]));
        $this->actingAs($seller->user)->get(route('seller.reports.monthly', ['month' => 'nonsense']))->assertRedirect();
        $this->actingAs($seller->user)->get(route('seller.trends'))->assertOk()->assertSee(__('reports.monthly_print'));
    }
}
