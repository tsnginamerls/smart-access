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

    public function test_the_admin_edits_and_publishes_a_new_terms_version_that_sellers_accept_again(): void
    {
        $admin = $this->admin();
        $seller = $this->seller();
        $this->actingAs($seller->user)->get(route('seller.dashboard'))->assertOk();

        $component = Livewire::actingAs($admin)->test(\App\Livewire\AdminTerms::class)
            ->assertSet('bodyEn', fn ($v) => str_contains($v, '## 6. Liability')) // starts from the current text
            ->set('changeNote', '')->call('publish')->assertHasErrors('changeNote');

        $body = "## 1. Seller responsibilities\n\n- Sell only safe, honest products.\n\n## 2. Liability\n\n- SariLikha is a marketplace; the seller answers for the product. Commission is :rate%.\n\n## 3. Sanctions\n\n- Breaking the platform rules leads to a warning, a suspension or a ban.\n" . str_repeat('More detail about compliance with the platform rules. ', 3);
        $component->set('bodyEn', $body)->set('bodyBsy', '')->set('changeNote', 'Rewrote the liability section')
            ->call('publish')->assertHasNoErrors();

        $version = \App\Models\TermsVersion::firstOrFail();
        $this->assertSame(\App\Services\SellerTerms::version(), $version->version);
        $this->assertDatabaseHas('audit_logs', ['action' => 'terms.published']);

        // Every seller is asked again, and the public page shows the new text with the live rate.
        SiteSetting::current()->update(['commission_rate' => 6]);
        $this->actingAs($seller->user->fresh())->get(route('seller.dashboard'))->assertRedirect(route('seller.terms'));
        $this->get(route('terms'))->assertSee('the seller answers for the product. Commission is 6%.')
            ->assertSee($version->version);

        $this->actingAs($seller->user->fresh())->post(route('seller.terms.accept'), ['accept' => '1']);
        $user = $seller->user->fresh();
        $this->assertSame($version->version, $user->terms_version);
        $this->assertNotNull($user->terms_accepted_at);
        $this->actingAs($user)->get(route('seller.dashboard'))->assertOk();
    }

    public function test_only_admins_can_open_the_terms_editor(): void
    {
        $this->actingAs($this->seller()->user)->get(route('admin.terms'))->assertForbidden();
        $this->actingAs($this->admin())->get(route('admin.terms'))->assertOk()->assertSee('Publish new version');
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

    public function test_at_the_limit_a_warning_comes_first_then_a_suspension_and_the_admin_is_told(): void
    {
        $admin = $this->admin();
        $seller = $this->seller();
        $product = $this->product($seller);

        $this->review($product, 2);
        $this->review($product, 1);
        $this->assertDatabaseMissing('account_sanctions', ['user_id' => $seller->user_id]);

        $this->review($product, 1); // 3 of 3 → warning (default first sanction)
        $this->assertDatabaseHas('account_sanctions', ['user_id' => $seller->user_id, 'action' => 'warning', 'violation' => 'negative_reviews', 'automatic' => true]);
        $this->assertSame('active', $seller->user->fresh()->account_status);
        $this->assertTrue($seller->fresh()->canSell()); // a warning hides nothing
        Mail::assertSent(\App\Mail\UserNotificationMail::class, fn ($m) => $m->hasTo($admin->email));

        $this->review($product, 1); // still over the limit → suspension (default repeat sanction, 7 days)
        $user = $seller->user->fresh();
        $this->assertSame('suspended', $user->account_status);
        $this->assertTrue($user->suspended_until->between(now()->addDays(6), now()->addDays(8)));
        $this->assertFalse($seller->fresh()->canSell()); // every product hidden while suspended
        $this->assertDatabaseHas('account_sanctions', ['user_id' => $seller->user_id, 'action' => 'suspend', 'violation' => 'negative_reviews', 'automatic' => true]);
    }

    public function test_the_negative_threshold_and_sanctions_are_configurable(): void
    {
        $admin = $this->admin();
        Livewire::actingAs($admin)->test(AdminReviews::class)
            ->set('negativeMax', 1)->set('strikeLimit', 2)
            ->set('firstSanction', 'suspend')->set('repeatSanction', 'suspend')->set('suspendDays', 3)
            ->call('saveRules')->assertHasNoErrors();

        $seller = $this->seller();
        $product = $this->product($seller);
        $this->review($product, 2); // no longer negative
        $this->assertSame(0, SellerReputation::for($seller)->summary()['strikes']);

        $this->review($product, 1);
        $this->review($product, 1); // 2 of 2 → suspension straight away
        $user = $seller->user->fresh();
        $this->assertSame('suspended', $user->account_status);
        $this->assertTrue($user->suspended_until->between(now()->addDays(2), now()->addDays(4)));
    }

    public function test_three_strikes_restrict_selling_and_positive_reviews_lift_it_again(): void
    {
        SiteSetting::current()->update(['reputation_first_sanction' => 'restrict_selling']);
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
        $this->actingAs($this->admin())->get(route('admin.reviews', ['tab' => 'reviews']))->assertOk()->assertSee('Lami kaayo');
    }
}
