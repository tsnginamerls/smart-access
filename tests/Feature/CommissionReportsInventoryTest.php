<?php

namespace Tests\Feature;

use App\Livewire\AdminCommission;
use App\Models\OrderItem;
use App\Models\SiteSetting;
use App\Services\Commission;
use App\Services\Inventory;
use App\Services\SalesReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\MarketplaceFixtures;
use Tests\TestCase;

/** Commission management, the Reports module and the Inventory register. */
class CommissionReportsInventoryTest extends TestCase
{
    use MarketplaceFixtures, RefreshDatabase;

    // ── Commission ──────────────────────────────────────────────────────

    public function test_the_rate_in_force_is_copied_onto_each_order_item(): void
    {
        SiteSetting::current()->update(['commission_rate' => 5]);
        $seller = $this->seller();
        $special = $this->seller();
        $special->forceFill(['commission_rate' => 3])->save(); // admin-only, not mass-assignable
        $buyer = $this->buyer();

        $this->completedOrder($this->product($seller, ['price' => 200]), $buyer, 2);
        $this->completedOrder($this->product($special, ['price' => 100]), $buyer, 1);

        $this->assertSame(['5.00', '20.00'], [OrderItem::where('seller_id', $seller->id)->value('commission_rate'), OrderItem::where('seller_id', $seller->id)->value('commission_amount')]);
        $this->assertSame('3.00', OrderItem::where('seller_id', $special->id)->value('commission_amount'));

        // Changing the rate later never rewrites the past.
        SiteSetting::current()->update(['commission_rate' => 10]);
        $this->assertSame('20.00', OrderItem::where('seller_id', $seller->id)->value('commission_amount'));
    }

    public function test_the_ledger_counts_completed_orders_only_and_subtracts_settlements(): void
    {
        SiteSetting::current()->update(['commission_rate' => 10]);
        $seller = $this->seller();
        $product = $this->product($seller, ['price' => 500]);
        $buyer = $this->buyer();
        $this->completedOrder($product, $buyer, 2);                    // ₱1,000 → ₱100
        $this->completedOrder($product, $buyer, 1, null, 'pending');   // not earned yet
        $this->completedOrder($product, $buyer, 1, null, 'cancelled'); // never counts

        Commission::recordSettlement($seller, 40, 'gcash', now(), 'REF123', null, $this->admin());

        $row = Commission::ledger(null, null, $seller)->first();
        $this->assertSame(1000.0, $row['gross']);
        $this->assertSame(100.0, $row['commission']);
        $this->assertSame(900.0, $row['net']);
        $this->assertSame(60.0, $row['balance']);
    }

    public function test_the_admin_sets_rates_and_records_settlements(): void
    {
        $admin = $this->admin();
        $seller = $this->seller();
        $this->completedOrder($this->product($seller, ['price' => 1000]), $this->buyer());

        Livewire::actingAs($admin)->test(AdminCommission::class)
            ->set('defaultRate', '60')->call('saveDefaultRate')->assertHasErrors('defaultRate')
            ->set('defaultRate', '8')->call('saveDefaultRate')->assertHasNoErrors()
            ->set('rateSellerId', (string) $seller->id)->set('sellerRate', '4')->call('saveSellerRate')->assertHasNoErrors()
            ->call('startSettlement', $seller->id, 50.0)
            ->assertSet('amount', '50.00')
            ->set('method', 'cash')
            ->call('saveSettlement')
            ->assertHasNoErrors();

        $this->assertSame(8.0, Commission::defaultRate());
        $this->assertSame(4.0, Commission::rateFor($seller->fresh()));
        $this->assertDatabaseHas('commission_settlements', ['seller_id' => $seller->id, 'amount' => 50, 'recorded_by' => $admin->id]);
        $this->actingAs($admin)->get(route('admin.commission'))->assertOk()->assertSee($seller->business_name);
    }

    public function test_older_items_get_a_rate_only_when_the_admin_applies_it(): void
    {
        $seller = $this->seller();
        $this->completedOrder($this->product($seller, ['price' => 100]), $this->buyer());
        OrderItem::query()->update(['commission_rate' => null, 'commission_amount' => null]); // placed before the module

        $this->assertSame(1, Commission::itemsWithoutRate());
        Commission::applyToPastItems($this->admin());

        $this->assertSame(0, Commission::itemsWithoutRate());
        $this->assertSame('5.00', OrderItem::value('commission_amount'));
    }

    // ── Reports ─────────────────────────────────────────────────────────

    public function test_the_sales_report_totals_match_and_respect_the_period(): void
    {
        SiteSetting::current()->update(['commission_rate' => 5]);
        $seller = $this->seller();
        $product = $this->product($seller, ['price' => 100]);
        $buyer = $this->buyer();
        $this->completedOrder($product, $buyer, 3, now());
        $this->completedOrder($product, $buyer, 1, now()->subMonths(3));

        $report = new SalesReport(now()->startOfMonth(), now(), $seller);
        $summary = $report->summary();

        $this->assertSame(1, $summary['orders']);
        $this->assertSame(300.0, $summary['gross']);
        $this->assertSame(15.0, $summary['commission']);
        $this->assertSame(285.0, $summary['net']);
        $this->assertSame(285.0, $report->table('earnings', admin: false)['totals']['net']);
        $this->assertSame(3, $report->table('products', admin: false)['rows']->first()['units']);
    }

    public function test_a_seller_only_ever_sees_their_own_sales(): void
    {
        $mine = $this->seller();
        $other = $this->seller();
        $buyer = $this->buyer();
        $this->completedOrder($this->product($mine, ['name_en' => 'My Suman']), $buyer);
        $this->completedOrder($this->product($other, ['name_en' => 'Their Puto']), $buyer);

        $this->actingAs($mine->user)->get(route('seller.reports', ['type' => 'products']))
            ->assertOk()->assertSee('My Suman')->assertDontSee('Their Puto');
        // The marketplace-wide sellers report isn't offered to sellers.
        $this->assertSame('sales', (new SalesReport(null, now(), $mine))->table('sellers', admin: false)['type']);
    }

    public function test_reports_print_and_download_as_csv(): void
    {
        $admin = $this->admin();
        $seller = $this->seller(['business_name' => 'Tindahan ni Lola']);
        $this->completedOrder($this->product($seller, ['price' => 250]), $this->buyer(), 2);

        $this->actingAs($admin)->get(route('admin.reports.print', ['type' => 'sellers', 'period' => 'all']))
            ->assertOk()->assertSee('Seller Performance Report')->assertSee('Tindahan ni Lola')->assertSee('₱500.00');

        $csv = $this->actingAs($admin)->get(route('admin.reports.export', ['type' => 'sales', 'period' => 'all']));
        $csv->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $body = $csv->streamedContent();
        $this->assertStringContainsString('Sales Report', $body);
        $this->assertStringContainsString('Tindahan ni Lola', $body);
        $this->assertStringContainsString('500', $body);

        $this->actingAs($seller->user)->get(route('seller.reports.print', ['period' => 'all']))->assertOk();
        $this->actingAs($seller->user)->get(route('seller.reports.export', ['period' => 'all']))->assertOk();
        $this->actingAs($seller->user)->get(route('admin.reports'))->assertForbidden();
    }

    // ── Inventory ───────────────────────────────────────────────────────

    public function test_the_inventory_register_shows_documents_and_stock(): void
    {
        $seller = $this->seller(['business_name' => 'Abaca Crafts', 'dti_cert_path' => 'sellers/docs/dti.pdf']);
        $this->product($seller, ['stock' => 3]);
        $this->product($seller, ['stock' => 0, 'name_en' => 'Sold out mat']);

        $record = Inventory::sellerRecords()->firstWhere('seller.id', $seller->id);
        $this->assertTrue($record['documents']['DTI certificate']);
        $this->assertFalse($record['documents']['Sanitary permit']);
        $this->assertFalse($record['documents_complete']);
        $this->assertSame(3, $record['stock_units']);
        $this->assertSame(1, $record['low_stock']);
        $this->assertSame(1, $record['out_of_stock']);
        $this->assertTrue(Inventory::sellerRecords('incomplete')->contains('seller.id', $seller->id));

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.inventory'))->assertOk()->assertSee('Abaca Crafts')->assertSee('Sanitary permit — missing');
        $this->actingAs($admin)->get(route('admin.inventory.print'))->assertOk()->assertSee('Seller Verification &amp; Accreditation Records', false);
    }
}
