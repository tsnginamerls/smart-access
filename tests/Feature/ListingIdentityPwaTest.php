<?php

namespace Tests\Feature;

use App\Livewire\AdminIdentityCheck;
use App\Livewire\AdminProducts;
use App\Livewire\ProductGrid;
use App\Livewire\SellerProductForm;
use App\Models\AccountDuplicateFlag;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\AccountModeration;
use App\Services\DuplicateAccountDetector;
use App\Services\ListingReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Concerns\MarketplaceFixtures;
use Tests\Feature\Concerns\LiveScan;
use Tests\TestCase;

/**
 * Listing review (realistic, valid products), identity verification with
 * face recognition, duplicate account detection, PWA and the system manual.
 */
class ListingIdentityPwaTest extends TestCase
{
    use MarketplaceFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->withoutDefer();
        Storage::fake('public');
        Storage::fake('local');
    }

    // ── Listing review ──────────────────────────────────────────────────

    private function submitListing(User $sellerUser, array $overrides = [])
    {
        $form = Livewire::actingAs($sellerUser)->test(SellerProductForm::class)
            ->set('name_en', 'Kakanin Bundle')
            ->set('description_en', 'Six pieces of suman and puto, made this morning.')
            ->set('category_id', \App\Models\Category::create(['name_en' => 'Food', 'slug' => 'food-' . uniqid(), 'active' => true])->id)
            ->set('price', '120')
            ->set('stock', '15')
            ->set('images', [UploadedFile::fake()->image('kakanin.jpg')]);
        foreach ($overrides as $key => $value) {
            $form->set($key, $value);
        }

        return $form->call('save');
    }

    public function test_a_new_listing_waits_for_the_admin_and_is_hidden_until_approved(): void
    {
        $seller = $this->seller();
        $this->submitListing($seller->user)->assertHasNoErrors();

        $product = Product::where('name_en', 'Kakanin Bundle')->firstOrFail();
        $this->assertSame('pending', $product->listing_status);
        auth()->logout(); // check as a guest buyer would see it
        Livewire::test(ProductGrid::class)->assertDontSee('Kakanin Bundle');
        $this->get(route('products.show', $product))->assertNotFound();
        $this->actingAs($seller->user)->get(route('products.show', $product))->assertOk(); // the owner can preview

        Livewire::actingAs($this->admin())->test(AdminProducts::class)->call('approveListing', $product->id);

        $this->assertSame('approved', $product->fresh()->listing_status);
        auth()->logout();
        Livewire::test(ProductGrid::class)->assertSee('Kakanin Bundle');
    }

    public function test_a_rejected_listing_goes_back_for_review_once_the_seller_edits_it(): void
    {
        $seller = $this->seller();
        $product = $this->product($seller);

        Livewire::actingAs($this->admin())->test(AdminProducts::class)
            ->call('startReject', $product->id)
            ->set('rejectNote', 'Use a photo of your own product.')
            ->call('rejectListing')
            ->assertHasNoErrors();
        $this->assertSame('rejected', $product->fresh()->listing_status);
        $this->actingAs($seller->user)->get(route('seller.products'))->assertSee('Use a photo of your own product.');

        Livewire::actingAs($seller->user)->test(SellerProductForm::class, ['productId' => $product->id])
            ->set('images', [UploadedFile::fake()->image('real.jpg')])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('pending', $product->fresh()->listing_status);
    }

    public function test_listing_rules_reject_unrealistic_listings(): void
    {
        $seller = $this->seller();
        $this->submitListing($seller->user, ['name_en' => '123', 'description_en' => 'ok', 'price' => '0', 'images' => []])
            ->assertHasErrors(['name_en', 'description_en', 'price']);
        $this->submitListing($seller->user, ['images' => []])->assertHasErrors('images');
        $this->assertSame(0, Product::count());
    }

    public function test_a_restricted_seller_cannot_publish_new_products(): void
    {
        $seller = $this->seller();
        app(AccountModeration::class)->restrictSelling($seller, 'negative_reviews', 'Three strikes from negative reviews.', null);

        $this->submitListing($seller->user)->assertHasErrors('name_en');
        $this->assertSame(0, Product::count());
    }

    public function test_listings_go_live_immediately_when_review_is_turned_off(): void
    {
        SiteSetting::current()->update(['listing_review_enabled' => false]);
        $this->submitListing($this->seller()->user)->assertHasNoErrors();

        $this->assertSame('approved', Product::firstOrFail()->listing_status);
    }

    public function test_quality_checks_flag_listings_that_break_the_rules(): void
    {
        $seller = $this->seller();
        $bad = $this->product($seller, ['name_en' => 'x1', 'description_en' => null, 'price' => 250000, 'thumbnail' => null]);
        $this->product($seller, ['name_en' => 'Twin']);
        $this->product($seller, ['name_en' => 'twin']);

        $this->assertEqualsCanonicalizing(['no_photo', 'short_description', 'price', 'name'], ListingReview::qualityIssues($bad));
        $twin = Product::where('name_en', 'Twin')->first();
        $this->assertContains('duplicate', ListingReview::qualityIssues($twin, ListingReview::duplicateNames()));
    }

    // ── Duplicate account detection ─────────────────────────────────────

    public function test_registration_blocks_the_same_phone_in_another_format_and_the_same_inbox(): void
    {
        $this->buyer(['phone' => '09171234567', 'email' => 'juan.delacruz@gmail.com']);

        $errors = DuplicateAccountDetector::registrationErrors(
            ['phone' => '+63 917 123 4567', 'email' => 'JuanDelaCruz+shop@gmail.com'], 'buyer'
        );

        $this->assertArrayHasKey('phone', $errors);
        $this->assertArrayHasKey('email', $errors);
    }

    public function test_the_same_id_number_is_blocked_for_the_same_role_but_allowed_for_the_other(): void
    {
        $buyer = $this->buyer(['id_number' => '1234-5678-9012']);
        $buyer->forceFill(['id_number_normalized' => '123456789012'])->save();

        $this->assertArrayHasKey('id_number', DuplicateAccountDetector::registrationErrors(['id_number' => '1234 5678 9012'], 'buyer'));
        // One buyer and one seller account per person is allowed (they're different roles).
        $this->assertArrayNotHasKey('id_number', DuplicateAccountDetector::registrationErrors(['id_number' => '123456789012'], 'seller'));
    }

    public function test_the_same_name_in_the_same_town_is_flagged_for_the_admin(): void
    {
        $this->buyer(['name' => 'Maria Clara Santos', 'municipality' => 'Madrid']);
        $new = $this->buyer(['name' => 'maria clara  santos', 'municipality' => 'Madrid']);

        $this->assertSame(1, DuplicateAccountDetector::scan($new));
        $this->assertDatabaseHas('account_duplicate_flags', ['user_id' => $new->id, 'reason' => 'same_name_town']);
    }

    public function test_a_face_mismatch_at_registration_needs_the_manual_review_box(): void
    {
        $payload = [
            'role' => 'buyer', 'name' => 'Ana Reyes', 'phone' => '09170000111', 'email' => 'ana.reyes@example.com',
            'password' => 'Secret#123', 'password_confirmation' => 'Secret#123',
            'id_type' => 'national_id', 'id_number' => '5555-6666-7777',
            'id_document' => UploadedFile::fake()->image('id.jpg'), 'id_document_back' => UploadedFile::fake()->image('back.jpg'),
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
            ...LiveScan::fields(),
            'purok' => 'Purok 1', 'barangay' => 'Magosilom (Pob.)', 'municipality' => 'Cantilan',
            'face_match_status' => 'mismatch', 'face_match_score' => '12.5', 'face_descriptor' => '',
        ];

        $this->post(route('register.post'), $payload)->assertSessionHasErrors('face_override');
        $this->assertGuest();

        $this->post(route('register.post'), $payload + ['face_override' => '1'])->assertSessionHasNoErrors();
        $user = User::where('email', 'ana.reyes@example.com')->firstOrFail();
        $this->assertSame('mismatch', $user->face_match_status);
        $this->assertSame('registration', $user->face_match_source);
        $this->assertSame('555566667777', $user->id_number_normalized);
        $this->assertNotNull($user->selfie_hash);
    }

    // ── Admin identity check (face recognition result) ──────────────────

    public function test_the_admin_face_check_is_saved_and_spots_the_same_face_on_another_account(): void
    {
        $face = array_map(fn ($i) => round(sin($i) / 10, 6), range(1, 128));
        $existing = $this->buyer();
        $existing->forceFill(['face_descriptor' => json_encode($face)])->save();
        $new = $this->buyer(['id_document_path' => 'id-documents/a.jpg', 'selfie_path' => 'selfies/a.jpg']);

        Livewire::actingAs($this->admin())->test(AdminIdentityCheck::class, ['userId' => $new->id])
            ->call('saveFaceResult', 'match', 91.4, array_map(fn ($v) => $v + 0.001, $face))
            ->assertDispatched('toast');

        $new->refresh();
        $this->assertSame('match', $new->face_match_status);
        $this->assertSame('admin', $new->face_match_source);
        $this->assertSame('91.40', $new->face_match_score);
        $this->assertTrue(AccountDuplicateFlag::open()->where('user_id', $new->id)->where('reason', 'same_face')->exists());
        $this->assertStringContainsString('possible duplicate', (string) $new->identityWarning());
    }

    public function test_a_malformed_face_descriptor_is_ignored(): void
    {
        $this->assertNull(DuplicateAccountDetector::parseDescriptor('[1,2,3]'));
        $this->assertNull(DuplicateAccountDetector::parseDescriptor(array_fill(0, 128, 'x')));
        $this->assertCount(128, DuplicateAccountDetector::parseDescriptor(array_fill(0, 128, 0.1)));
    }

    // ── PWA and manual ──────────────────────────────────────────────────

    public function test_the_service_worker_keeps_visited_pages_and_the_manifest_is_installable(): void
    {
        $sw = file_get_contents(public_path('serviceworker.js'));
        $this->assertStringContainsString('smart-market-pages-v1', $sw);
        $this->assertStringContainsString("'clear-pages'", $sw);

        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertNotEmpty(collect($manifest['icons'])->firstWhere('sizes', '512x512'));
    }

    public function test_every_layout_shows_the_offline_banner_and_the_settings_offer_install(): void
    {
        $buyer = $this->buyer();
        $this->get(route('login'))->assertSee('connectionStatus()', false);
        $this->actingAs($buyer)->get(route('buyer.settings'))->assertSee('installApp()', false)->assertSee('connectionStatus()', false);
    }

    public function test_a_low_confidence_face_match_needs_a_stated_reason_to_approve(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer(['id_document_path' => 'id-documents/a.jpg', 'selfie_path' => 'selfies/a.jpg']);
        $buyer->forceFill(['id_verification_status' => 'pending', 'face_match_status' => 'match', 'face_match_score' => 58])->save();
        $this->assertStringContainsString('low-confidence (58%)', (string) $buyer->fresh()->identityWarning());

        $page = Livewire::actingAs($admin)->test(\App\Livewire\AdminBuyers::class)
            ->call('verify', $buyer->id)->assertHasErrors('approvalNote');
        $this->assertSame('pending', $buyer->fresh()->id_verification_status);

        $page->set('approvalNote', 'Checked the ID against the person at the municipal hall.')->call('verify', $buyer->id)->assertHasNoErrors();
        $buyer->refresh();
        $this->assertSame('verified', $buyer->id_verification_status);
        $this->assertSame('Checked the ID against the person at the municipal hall.', $buyer->id_review_note);
        $this->assertDatabaseHas('audit_logs', ['action' => 'buyer.id_verified']);

        // A clean, confident match needs no reason.
        $clean = $this->buyer(['id_document_path' => 'id-documents/b.jpg', 'selfie_path' => 'selfies/b.jpg']);
        $clean->forceFill(['id_verification_status' => 'pending', 'face_match_status' => 'match', 'face_match_score' => 91, 'liveness_status' => 'passed'])->save();
        $this->assertNull($clean->fresh()->identityWarning(), (string) $clean->fresh()->identityWarning());
        Livewire::actingAs($admin)->test(\App\Livewire\AdminBuyers::class)->call('verify', $clean->id)->assertHasNoErrors();
        $this->assertSame('verified', $clean->fresh()->id_verification_status);
    }

    public function test_checkout_and_payment_are_switched_off_while_offline(): void
    {
        $buyer = $this->buyer();
        $product = $this->product($this->seller());
        \App\Models\CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 1]);

        // The cart's Checkout and Place Order buttons follow the connection.
        Livewire::actingAs($buyer)->test(\App\Livewire\BuyerCart::class)
            ->assertSeeHtml('x-bind:disabled="!online')
            ->call('proceedToCheckout')
            ->assertSeeHtml('data-offline-checkout')
            ->assertSee(__('buyer.offline_checkout'));

        // An unpaid GCash order's Pay Now link does nothing offline.
        $order = $this->completedOrder($product, $buyer, 1, null, 'pending');
        $order->forceFill(['payment_method' => 'gcash', 'payment_status' => 'pending'])->save();
        $this->actingAs($buyer)->get(route('buyer.order-detail', $order))->assertOk()
            ->assertSee('data-pay-link', false)->assertSee('if (! online) $event.preventDefault()', false);
    }

    public function test_the_user_and_admin_manuals_open(): void
    {
        $this->get(route('help'))->assertOk()->assertSee('User Manual')->assertSee('Selling (sellers)');
        $this->actingAs($this->buyer())->get(route('admin.manual'))->assertForbidden();
        $this->actingAs($this->admin())->get(route('admin.manual'))->assertOk()->assertSee('Account Actions');
    }
}
