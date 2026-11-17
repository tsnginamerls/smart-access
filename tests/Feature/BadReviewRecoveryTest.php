<?php

namespace Tests\Feature;

use App\Livewire\AdminReviews;
use App\Livewire\ProductGrid;
use App\Livewire\SellerReviews;
use App\Models\ProductFeedbackAppeal;
use App\Models\SiteSetting;
use App\Services\ProductFeedback;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\Feature\Concerns\MarketplaceFixtures;
use Tests\TestCase;

/**
 * A product hidden by a bad review can't be ordered, so new good reviews
 * rarely come — these are its ways back (App\Services\ProductFeedback):
 *   A. the seller's re-review request, decided by the admin;
 *   B. a waiting period, then probation;
 *   C. warn mode: never hidden, shown with a warning and ranked lower.
 */
class BadReviewRecoveryTest extends TestCase
{
    use MarketplaceFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->withoutDefer();
    }

    // ── A. Re-review request ─────────────────────────────────────────────

    public function test_the_seller_asks_for_a_re_review_and_the_admin_restores_the_product(): void
    {
        SiteSetting::current()->update(['feedback_auto_return_days' => 0]);
        $admin = $this->admin();
        $seller = $this->seller();
        $product = $this->product($seller, ['name_en' => 'Bibingka']);
        $this->review($product, 1, 'Spoiled when it arrived');
        $this->assertTrue($product->fresh()->isHiddenByFeedback());

        $page = Livewire::actingAs($seller->user)->test(SellerReviews::class)
            ->call('startAppeal', $product->id)
            ->set('appealNote', 'too short')->call('sendAppeal')->assertHasErrors('appealNote')
            ->set('appealNote', 'Changed to a new supplier and now pack each order in sealed boxes.')->call('sendAppeal')->assertHasNoErrors();

        $appeal = ProductFeedbackAppeal::firstOrFail();
        $this->assertSame('pending', $appeal->status);
        $page->assertSee(__('reputation.appeal_pending', ['date' => $appeal->created_at->translatedFormat('M j, Y')]));
        Mail::assertSent(\App\Mail\UserNotificationMail::class, fn ($m) => $m->hasTo($admin->email));

        // A second request while one waits is refused.
        $this->expectsNoDuplicate($product, $seller);

        // Every other tab says requests are waiting; the Reviews tab lists them first.
        $this->actingAs($admin)->get(route('admin.reviews'))->assertOk()->assertSee('data-appeals-alert', false)->assertSee('1 re-review request');
        $this->actingAs($admin)->get(route('admin.reviews', ['tab' => 'reviews']))->assertOk()
            ->assertSee('Re-review requests')->assertSee('Changed to a new supplier')->assertDontSee('data-appeals-alert', false);
        Livewire::actingAs($admin)->test(AdminReviews::class)
            ->call('startAppealDecision', $appeal->id)
            ->set('appealDecisionNote', 'short')->call('decideAppeal', true)->assertHasErrors('appealDecisionNote')
            ->set('appealDecisionNote', 'Checked the new packaging photos — approved.')->call('decideAppeal', true)->assertHasNoErrors();

        $product->refresh();
        $this->assertFalse($product->isHiddenByFeedback());
        $this->assertTrue($product->isListed());
        $this->assertSame('approved', $appeal->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.rereview_approved']);

        // The old bad review no longer counts: a good review doesn't hide it again.
        $this->review($product, 5);
        $this->assertTrue($product->fresh()->isListed());
    }

    private function expectsNoDuplicate($product, $seller): void
    {
        try {
            ProductFeedback::requestReReview($product->fresh('seller'), $seller->user, 'Another request about the same product.');
            $this->fail('A second pending request was accepted.');
        } catch (\InvalidArgumentException) {
            $this->assertSame(1, ProductFeedbackAppeal::count());
        }
    }

    public function test_the_admin_can_keep_the_product_hidden_with_a_reason(): void
    {
        SiteSetting::current()->update(['feedback_auto_return_days' => 0]);
        $seller = $this->seller();
        $product = $this->product($seller);
        $this->review($product, 2);
        $appeal = ProductFeedback::requestReReview($product->fresh('seller'), $seller->user, 'I replaced the baker and changed the recipe.');

        Livewire::actingAs($this->admin())->test(AdminReviews::class)
            ->call('startAppealDecision', $appeal->id)
            ->set('appealDecisionNote', 'Please send photos of the new product first.')->call('decideAppeal', false)->assertHasNoErrors();

        $this->assertTrue($product->fresh()->isHiddenByFeedback());
        $this->assertSame('rejected', $appeal->fresh()->status);
        $this->actingAs($seller->user)->get(route('seller.reviews'))->assertSee('Please send photos of the new product first.');
    }

    // ── B. Waiting period, then probation ───────────────────────────────

    public function test_a_hidden_product_returns_on_probation_and_a_bad_review_then_needs_the_admin(): void
    {
        SiteSetting::current()->update(['feedback_auto_return_days' => 7]);
        $product = $this->product($this->seller());
        $this->review($product, 1);
        $this->assertTrue($product->fresh()->isHiddenByFeedback());

        $this->travel(3)->days();
        $this->artisan('products:feedback-auto-return')->assertSuccessful();
        $this->assertTrue($product->fresh()->isHiddenByFeedback(), 'not before the waiting period');

        $this->travel(5)->days();
        $this->artisan('products:feedback-auto-return')->assertSuccessful();
        $product->refresh();
        $this->assertFalse($product->isHiddenByFeedback());
        $this->assertTrue($product->feedback_probation_until->isFuture());

        // A new bad review during probation: hidden again, and only the admin can restore it.
        $this->review($product, 1);
        $product->refresh();
        $this->assertTrue($product->isHiddenByFeedback());
        $this->assertTrue($product->feedback_admin_only);

        $this->travel(30)->days();
        $this->artisan('products:feedback-auto-return')->assertSuccessful();
        $this->assertTrue($product->fresh()->isHiddenByFeedback(), 'admin-only products never return by themselves');
    }

    public function test_a_waiting_period_of_zero_never_brings_it_back_by_itself(): void
    {
        SiteSetting::current()->update(['feedback_auto_return_days' => 0]);
        $product = $this->product($this->seller());
        $this->review($product, 1);

        $this->travel(60)->days();
        $this->artisan('products:feedback-auto-return')->assertSuccessful();
        $this->assertTrue($product->fresh()->isHiddenByFeedback());
    }

    // ── C. Warn mode ─────────────────────────────────────────────────────

    public function test_warn_mode_keeps_the_product_on_sale_with_a_warning_and_lower(): void
    {
        $seller = $this->seller();
        $good = $this->product($seller, ['name_en' => 'Good Suman', 'name_bisaya' => 'Good Suman']);
        $bad = $this->product($seller, ['name_en' => 'Flagged Puto', 'name_bisaya' => 'Flagged Puto']);
        $this->travel(1)->minutes(); // the flagged one is newer — it would sort first by date

        Livewire::actingAs($this->admin())->test(AdminReviews::class)->set('feedbackMode', 'warn')->call('saveRules')->assertHasNoErrors();
        $this->review($bad->fresh(), 1, 'Too dry');

        $bad->refresh();
        $this->assertFalse($bad->isHiddenByFeedback());
        $this->assertTrue($bad->isListed());
        $this->assertNotNull($bad->feedback_flagged_at);

        $names = Livewire::test(ProductGrid::class)->viewData('products')->pluck('name_en')->all();
        $this->assertSame(['Good Suman', 'Flagged Puto'], array_values(array_intersect($names, ['Good Suman', 'Flagged Puto'])));
        Livewire::test(ProductGrid::class)->assertSee(__('reputation.flagged_badge'));
        $this->get(route('products.show', $bad))->assertOk()->assertSee('data-flagged-note', false);

        // Good feedback clears the warning.
        $this->review($bad->fresh(), 5);
        $this->assertNull($bad->fresh()->feedback_flagged_at);
    }

    public function test_switching_the_mode_moves_products_already_affected(): void
    {
        $product = $this->product($this->seller());
        $this->review($product, 1);
        $this->assertTrue($product->fresh()->isHiddenByFeedback());

        Livewire::actingAs($this->admin())->test(AdminReviews::class)->set('feedbackMode', 'warn')->call('saveRules')->assertHasNoErrors();
        $product->refresh();
        $this->assertFalse($product->isHiddenByFeedback());
        $this->assertNotNull($product->feedback_flagged_at);

        Livewire::actingAs($this->admin())->test(AdminReviews::class)->set('feedbackMode', 'hide')->call('saveRules')->assertHasNoErrors();
        $product->refresh();
        $this->assertTrue($product->isHiddenByFeedback());
        $this->assertNull($product->feedback_flagged_at);
    }
}
