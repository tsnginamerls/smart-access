<?php

namespace Tests\Feature;

use App\Livewire\AdminReviews;
use App\Models\AccountSanction;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\AccountModeration;
use App\Services\ReviewAnalytics;
use App\Services\SellerReputation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\Feature\Concerns\MarketplaceFixtures;
use Tests\TestCase;

/**
 * Seller Terms and Conditions, seller reputation (strikes / offsets /
 * automatic sanction) and the Review Analytics dashboard.
 */
class SellerTermsAndReputationTest extends TestCase
{
    use MarketplaceFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->withoutDefer();
    }

    // ── Terms and Conditions ────────────────────────────────────────────

    public function test_a_seller_who_has_not_accepted_the_terms_is_asked_first(): void
    {
        $seller = $this->seller([], ['terms_accepted_at' => null, 'terms_version' => null]);

        $this->actingAs($seller->user)->get(route('seller.dashboard'))->assertRedirect(route('seller.terms'));
        $this->actingAs($seller->user)->get(route('seller.terms'))->assertOk()->assertSee(__('terms.accept_checkbox'));

        $this->actingAs($seller->user)->post(route('seller.terms.accept'))->assertSessionHasErrors('accept');
        $this->actingAs($seller->user)->post(route('seller.terms.accept'), ['accept' => '1'])->assertRedirect(route('seller.dashboard'));

        $this->assertTrue($seller->user->fresh()->hasAcceptedCurrentTerms());
        $this->actingAs($seller->user->fresh())->get(route('seller.dashboard'))->assertOk();
    }

    public function test_a_new_terms_version_asks_again(): void
    {
        $seller = $this->seller();
        config(['terms.version' => '2099-01-01']);

        $this->actingAs($seller->user)->get(route('seller.orders'))->assertRedirect(route('seller.terms'));
    }

    public function test_the_public_terms_page_shows_the_live_commission_and_reputation_rules(): void
    {
        SiteSetting::current()->update(['commission_rate' => 7.5, 'reputation_offset_reviews' => 6, 'reputation_strike_limit' => 3]);

        $this->withSession(['locale' => 'en'])->get(route('terms'))->assertOk()
            ->assertSee('7.5% of each item')
            ->assertSee('Every 6 verified positive reviews')
            ->assertSee('When you reach 3 active strikes');
    }

    // ── Reputation ──────────────────────────────────────────────────────

    public function test_positive_reviews_after_a_negative_one_clear_the_strike(): void
    {
        $seller = $this->seller();
        $product = $this->product($seller);

        $this->review($product, 5, null, now()->subDays(10)); // before any strike: doesn't bank
        $this->review($product, 1, null, now()->subDays(9));
        foreach (range(1, 4) as $i) {
            $this->review($product, 4, null, now()->subDays(8 - $i));
        }

        $rep = SellerReputation::for($seller)->summary();
        $this->assertSame(1, $rep['strikes']);
        $this->assertSame(4, $rep['progress']);
        $this->assertSame(1, $rep['needed']);

        $this->review($product, 5);
        $rep = SellerReputation::for($seller->fresh())->summary();
        $this->assertSame(0, $rep['strikes']);
        $this->assertSame(1, $rep['cleared']);
        $this->assertSame('good', $rep['status']);
    }

    public function test_three_strikes_restrict_selling_and_positive_reviews_lift_it_again(): void
    {
        $seller = $this->seller();
        $product = $this->product($seller);

        $this->review($product, 2);
        $this->review($product, 1);
        $this->assertFalse($seller->fresh()->isSellingRestricted());

        $this->review($product, 1);
        $seller->refresh();
        $this->assertTrue($seller->isSellingRestricted());
        $this->assertFalse($product->fresh()->isListed());
        $this->assertDatabaseHas('account_sanctions', ['user_id' => $seller->user_id, 'action' => 'restrict_selling', 'violation' => 'negative_reviews', 'automatic' => true]);

        // Five positive reviews (e.g. from orders still open) clear one strike → 2 of 3.
        foreach (range(1, 5) as $i) {
            $this->review($product, 5);
        }
        $this->assertFalse($seller->fresh()->isSellingRestricted());
        $this->assertTrue($product->fresh()->isListed());
    }

    public function test_an_admins_own_restriction_is_never_lifted_automatically(): void
    {
        $seller = $this->seller();
        $product = $this->product($seller);
        app(AccountModeration::class)->restrictSelling($seller, 'misrepresentation', 'Fake photos on three listings.', $this->admin());

        $this->review($product, 5);

        $this->assertTrue($seller->fresh()->isSellingRestricted());
    }

    public function test_a_review_hidden_by_the_admin_no_longer_counts(): void
    {
        $seller = $this->seller();
        $product = $this->product($seller);
        $fake = $this->review($product, 1, 'Fake review by a competitor');
        $this->assertSame(1, SellerReputation::for($seller)->summary()['strikes']);

        Livewire::actingAs($this->admin())->test(AdminReviews::class)
            ->call('startHide', $fake->id)
            ->set('hideNote', 'Written by a competing stall owner')
            ->call('hide')
            ->assertHasNoErrors();

        $this->assertFalse($fake->fresh()->approved);
        $this->assertSame(0, SellerReputation::for($seller)->summary()['strikes']);
    }

    public function test_reputation_rules_are_validated_between_5_and_10(): void
    {
        Livewire::actingAs($this->admin())->test(AdminReviews::class)
            ->set('offsetReviews', 4)->call('saveRules')->assertHasErrors('offsetReviews')
            ->set('offsetReviews', 8)->call('saveRules')->assertHasNoErrors();

        $this->assertSame(8, SiteSetting::current()->reputation_offset_reviews);
    }

    // ── Review analytics ────────────────────────────────────────────────

    public function test_review_analytics_summarises_ratings_trend_and_feedback(): void
    {
        $seller = $this->seller();
        $honey = $this->product($seller, ['name_en' => 'Honey']);
        $tray = $this->product($seller, ['name_en' => 'Tray']);
        $this->review($honey, 5, 'Fresh and sweet honey');
        $this->review($honey, 4, 'Sweet honey, fast pickup');
        $this->review($tray, 2, 'Tray arrived broken');
        $this->review($tray, 1, 'Broken again, poor packing');

        $r = (new ReviewAnalytics($seller, '30d'))->report();

        $this->assertSame(4, $r['count']);
        $this->assertSame(3.0, $r['average']);
        $this->assertSame(2, $r['distribution'][5]['count'] + $r['distribution'][4]['count']);
        $this->assertSame(50, $r['sentiment']['negative_pct']);
        $this->assertSame('Honey', $r['top_products'][0]['product']->name_en);
        $this->assertSame('Tray', $r['low_products'][0]['product']->name_en);
        $this->assertContains('honey', array_column($r['keywords']['positive'], 'word'));
        $this->assertContains('broken', array_column($r['keywords']['negative'], 'word'));
        $this->assertSame(4, collect($r['trend'])->sum('count'));
    }

    public function test_the_seller_and_admin_review_pages_open(): void
    {
        $seller = $this->seller();
        $this->review($this->product($seller), 5, 'Lami kaayo');

        $this->actingAs($seller->user)->get(route('seller.reviews'))->assertOk()->assertSee('Lami kaayo');
        $this->actingAs($this->admin())->get(route('admin.reviews'))->assertOk()->assertSee('Lami kaayo');
    }
}
