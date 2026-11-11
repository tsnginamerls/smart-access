<?php

namespace Tests\Feature;

use App\Models\AccountDuplicateFlag;
use App\Models\Category;
use App\Models\CommissionRate;
use App\Models\HarvestCalendar;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Services\SellerReputation;
use Database\Seeders\PanelDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Concerns\MarketplaceFixtures;
use Tests\TestCase;

/**
 * Second panel revision, items 13–14: the re-demonstration sample data
 * (PanelDemoSeeder) and the test-data finder (catalog:find-test-data).
 */
class PanelDemoDataTest extends TestCase
{
    use MarketplaceFixtures, RefreshDatabase;

    private function baseData(): void
    {
        foreach (['delicacies', 'handicrafts'] as $slug) {
            Category::create(['name_en' => ucfirst($slug), 'slug' => $slug, 'active' => true, 'icon' => '🍯']);
        }
        $this->admin();
        $this->buyer(['email' => 'buyer@smartmarket.ph', 'name' => 'Maria Santos', 'municipality' => 'Carrascal']);
        $seller = $this->seller([], ['email' => 'seller@smartmarket.ph']);
        $this->product($seller, ['name_en' => 'Bibingka Rice Cake', 'price' => 65]);
    }

    public function test_the_demo_seeder_sets_up_every_panel_scenario_without_sending_anything(): void
    {
        Mail::fake();
        $this->baseData();

        $this->seed(PanelDemoSeeder::class);

        // A rider account.
        $rider = User::where('email', 'rider@smartmarket.ph')->firstOrFail();
        $this->assertTrue((bool) $rider->is_rider);

        // A suspended seller whose products are hidden.
        $suspended = User::where('email', 'nonoy.suspended@smartmarket.ph')->firstOrFail();
        $this->assertTrue($suspended->isSuspended());
        $this->assertFalse(Product::where('seller_id', $suspended->seller->id)->listed()->exists());
        $this->assertDatabaseHas('account_sanctions', ['user_id' => $suspended->id, 'action' => 'suspend']);

        // A seller one negative review away from the limit.
        $near = Seller::whereHas('user', fn ($q) => $q->where('email', 'inday.reputation@smartmarket.ph'))->firstOrFail();
        $rep = SellerReputation::for($near)->summary();
        $this->assertSame(2, $rep['strikes']);
        $this->assertSame('at_risk', $rep['status']);
        $this->assertSame(3, $rep['progress']);

        // Commission history (two dated rates) with a settlement.
        $demoSeller = Seller::whereHas('user', fn ($q) => $q->where('email', 'seller@smartmarket.ph'))->firstOrFail();
        $this->assertSame(2, CommissionRate::where('scope', 'seller')->where('seller_id', $demoSeller->id)->count());
        $this->assertDatabaseHas('commission_settlements', ['seller_id' => $demoSeller->id]);

        // A duplicate-flagged registration.
        $this->assertTrue(AccountDuplicateFlag::open()->whereHas('user', fn ($q) => $q->where('email', 'duplicate.buyer@smartmarket.ph'))->exists());

        Mail::assertNothingSent();

        // Running it again adds nothing twice.
        $counts = [User::count(), CommissionRate::count(), AccountDuplicateFlag::count(), HarvestCalendar::count()];
        $this->seed(PanelDemoSeeder::class);
        $this->assertSame($counts, [User::count(), CommissionRate::count(), AccountDuplicateFlag::count(), HarvestCalendar::count()]);

        // Every demo page renders.
        $admin = User::where('role', 'admin')->first();
        foreach (['admin.accounts', 'admin.commission', 'admin.inventory', 'admin.reviews', 'admin.terms'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
        $this->actingAs($admin)->get(route('admin.accounts', ['tab' => 'duplicates']))->assertOk()->assertSee('duplicate.buyer@smartmarket.ph');
    }

    public function test_the_test_data_finder_lists_first_and_only_changes_with_apply(): void
    {
        $seller = $this->seller();
        $test = $this->product($seller, ['name_en' => 'Test product', 'description_en' => 'Lorem ipsum dolor sit amet']);
        $real = $this->product($seller, ['name_en' => 'Ube Halaya (350g jar)', 'description_en' => 'Purple yam jam cooked slowly in coconut milk.']);
        $old = $this->seller(['business_name' => 'joviewow'], ['email' => 'jovie@gmail.com']);

        $this->artisan('catalog:find-test-data')->expectsOutputToContain('Products that look like test data: 1')->assertSuccessful();
        $this->assertTrue($test->fresh()->active);
        $this->assertNull($old->user->fresh()->deleted_at);

        $this->artisan('catalog:find-test-data', ['--apply' => true])->assertSuccessful();
        $this->assertFalse($test->fresh()->active);
        $this->assertTrue($real->fresh()->active);
        $this->assertSoftDeleted('users', ['id' => $old->user_id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'catalog.test_data_hidden']);
    }
}
