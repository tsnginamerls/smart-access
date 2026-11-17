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
            ->set('rateValue', '60')->set('rateNote', 'Too high')->call('saveRate')->assertHasErrors('rateValue')
            ->set('rateValue', '8')->set('rateNote', '')->call('saveRate')->assertHasErrors('rateNote')
            ->set('rateValue', '8')->set('rateNote', 'New marketplace default')->call('saveRate')->assertHasNoErrors()
            ->set('rateScope', 'seller')->set('rateTargetId', (string) $seller->id)->set('rateValue', '4')->set('rateNote', 'Startup support')->call('saveRate')->assertHasNoErrors()
            ->call('startSettlement', $seller->id, 50.0)
            ->assertSet('amount', '50.00')
            ->set('method', 'cash')
            ->call('saveSettlement')
            ->assertHasNoErrors();

        $this->assertSame(8.0, Commission::defaultRate());
        $this->assertSame(4.0, Commission::rateFor($seller->fresh()));
        $this->assertSame('8.00', (string) SiteSetting::current()->commission_rate); // kept in step
        $this->assertSame('4.00', (string) $seller->fresh()->commission_rate);
        $this->assertDatabaseHas('commission_rates', ['scope' => 'seller', 'seller_id' => $seller->id, 'rate' => 4, 'created_by' => $admin->id, 'note' => 'Startup support']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'commission.rate_changed']);
        $this->assertDatabaseHas('commission_settlements', ['seller_id' => $seller->id, 'amount' => 50, 'recorded_by' => $admin->id]);
        $this->actingAs($admin)->get(route('admin.commission'))->assertOk()->assertSee($seller->business_name);
    }

    public function test_a_category_rate_applies_unless_the_seller_has_their_own(): void
    {
        $admin = $this->admin();
        SiteSetting::current()->update(['commission_rate' => 5]);
        $seller = $this->seller();
        $special = $this->seller();
        $product = $this->product($seller, ['price' => 100]);
        Commission::setRate('category', $product->category_id, 2, now(), 'Lower rate for handicrafts', $admin);
        Commission::setRate('seller', $special->id, 7, now(), 'Seller agreement', $admin);

        $this->completedOrder($product, $this->buyer());
        $this->completedOrder($this->product($special, ['price' => 100, 'category_id' => $product->category_id]), $this->buyer());

        $this->assertSame('2.00', OrderItem::where('seller_id', $seller->id)->value('commission_rate'));
        $this->assertSame('7.00', OrderItem::where('seller_id', $special->id)->value('commission_rate'));
    }

    public function test_a_scheduled_rate_starts_on_its_date_and_the_history_keeps_every_change(): void
    {
        $admin = $this->admin();
        Commission::setRate('default', null, 5, now(), 'Opening rate', $admin);
        Commission::setRate('default', null, 9, now()->addDays(10), 'Approved increase', $admin);

        $this->assertSame(5.0, Commission::defaultRate());
        $this->assertSame(9.0, Commission::defaultRate(now()->addDays(10)));
        $this->assertSame('5.00', (string) SiteSetting::current()->commission_rate); // not before its date

        $this->travel(10)->days();
        $this->artisan('commission:sync-rates')->assertSuccessful();
        $this->assertSame('9.00', (string) SiteSetting::current()->commission_rate);

        // Earnings open first, with today's default rate in sight; the history is on the Rates tab.
        $this->actingAs($admin)->get(route('admin.commission'))->assertOk()
            ->assertSee('Commission ledger')->assertSee('data-current-rate', false)->assertDontSee('Rate change history');
        $this->actingAs($admin)->get(route('admin.commission', ['tab' => 'rates']))->assertOk()
            ->assertSee('Rate change history')->assertSee('Approved increase')->assertSee('Opening rate');
    }

    public function test_removing_a_seller_override_falls_back_to_the_default(): void
    {
        $admin = $this->admin();
        SiteSetting::current()->update(['commission_rate' => 5]);
        $seller = $this->seller();
        Commission::setRate('seller', $seller->id, 3, now(), 'Promo', $admin);
        $this->assertSame(3.0, Commission::rateFor($seller->fresh()));

        Livewire::actingAs($admin)->test(AdminCommission::class)->call('removeOverride', 'seller', $seller->id);

        $this->assertSame(5.0, Commission::rateFor($seller->fresh()));
        $this->assertNull($seller->fresh()->commission_rate);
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

    public function test_reports_download_as_pdf_for_admins_and_sellers(): void
    {
        $admin = $this->admin();
        $seller = $this->seller(['business_name' => 'Tindahan ni Lola']);
        $this->completedOrder($this->product($seller, ['price' => 250]), $this->buyer(), 2);

        $pdf = $this->actingAs($admin)->get(route('admin.reports.pdf', ['type' => 'municipalities', 'period' => 'all']));
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->actingAs($seller->user)->get(route('seller.reports.pdf', ['type' => 'order_list', 'period' => 'all']))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($seller->user)->get(route('admin.reports.pdf'))->assertForbidden();
    }

    public function test_reports_filter_by_product_and_order_status(): void
    {
        $seller = $this->seller();
        $suman = $this->product($seller, ['name_en' => 'Suman', 'price' => 100]);
        $puto = $this->product($seller, ['name_en' => 'Puto', 'price' => 50]);
        $buyer = $this->buyer();
        $this->completedOrder($suman, $buyer, 2);
        $this->completedOrder($puto, $buyer, 1);
        $this->completedOrder($suman, $buyer, 1, null, 'pending');
        $this->completedOrder($puto, $buyer, 3, null, 'cancelled');

        $onlySuman = new SalesReport(null, now(), $seller, null, $suman->id);
        $this->assertSame(200.0, $onlySuman->summary()['gross']);

        $list = (new SalesReport(null, now(), $seller))->table('order_list', admin: false);
        $this->assertCount(4, $list['rows']);
        $pending = (new SalesReport(null, now(), $seller, null, null, 'pending'))->table('order_list', admin: false);
        $this->assertSame(['pending'], $pending['rows']->pluck('status')->all());
        $cancelledPuto = (new SalesReport(null, now(), $seller, null, $puto->id, 'cancelled'))->table('orders', admin: false);
        $this->assertSame([['status' => 'cancelled', 'orders' => 1, 'units' => 3, 'value' => 150.0]], $cancelledPuto['rows']->all());

        // A seller can't filter by someone else's product.
        $other = $this->product($this->seller(), ['name_en' => 'Not mine']);
        $this->actingAs($seller->user)->get(route('seller.reports.print', ['type' => 'sales', 'period' => 'all', 'product_id' => $other->id]))
            ->assertOk()->assertSee('Suman')->assertDontSee('Not mine');
        $this->actingAs($seller->user)->get(route('seller.reports', ['type' => 'order_list', 'status' => 'pending']))->assertOk();
    }

    public function test_the_admin_sees_sales_and_orders_by_municipality(): void
    {
        SiteSetting::current()->update(['commission_rate' => 10]);
        $buyer = $this->buyer();
        $cantilan = $this->seller(['municipality' => 'Cantilan']);
        $lanuza = $this->seller(['municipality' => 'Lanuza']);
        $this->completedOrder($this->product($cantilan, ['price' => 100]), $buyer, 2);
        $this->completedOrder($this->product($lanuza, ['price' => 300]), $buyer, 1);
        $this->completedOrder($this->product($lanuza, ['price' => 50]), $buyer, 1, null, 'cancelled');

        $rows = (new SalesReport(null, now()))->table('municipalities', admin: true)['rows']->keyBy('town');
        $this->assertSame(\App\Models\Seller::MUNICIPALITIES, $rows->keys()->all());
        $this->assertSame(200.0, $rows['Cantilan']['gross']);
        $this->assertSame(20.0, $rows['Cantilan']['commission']);
        $this->assertSame(2, $rows['Lanuza']['placed']);
        $this->assertSame(1, $rows['Lanuza']['cancelled']);
        $this->assertSame(1, $rows['Lanuza']['orders']);
        $this->assertSame(0, $rows['Madrid']['orders']);

        $this->actingAs($this->admin())->get(route('admin.reports', ['type' => 'municipalities', 'period' => 'all']))
            ->assertOk()->assertSee('Sales and Orders by Municipality')->assertSee('Carrascal');
    }

    // ── Inventory ───────────────────────────────────────────────────────

    public function test_staff_record_document_expiry_dates_and_expiring_documents_are_flagged(): void
    {
        $admin = $this->admin();
        $seller = $this->seller(['business_name' => 'Lanuza Weavers', 'dti_cert_path' => 'docs/dti.jpg', 'sanitary_permit_path' => 'docs/san.jpg', 'barangay_clearance_path' => 'docs/brgy.jpg']);

        Livewire::actingAs($admin)->test(\App\Livewire\AdminInventory::class)
            ->call('editExpiries', $seller->id)
            ->set('expiries.dti_cert_expires_at', now()->addYear()->toDateString())
            ->set('expiries.sanitary_permit_expires_at', now()->addDays(10)->toDateString())
            ->set('expiries.barangay_clearance_expires_at', now()->subDay()->toDateString())
            ->call('saveExpiries')->assertHasNoErrors();

        $record = Inventory::sellerRecords()->firstWhere('seller.id', $seller->id);
        $this->assertSame(['valid', 'expiring', 'expired'], array_column($record['accreditation'], 'status'));
        $this->assertTrue(Inventory::sellerRecords('expiring')->contains('seller.id', $seller->id));
        $this->assertDatabaseHas('audit_logs', ['action' => 'inventory.expiry_updated']);

        $this->actingAs($admin)->get(route('admin.inventory', ['status' => 'expiring']))->assertOk()->assertSee('Lanuza Weavers')->assertSee('Expired');
        $this->actingAs($admin)->get(route('admin.inventory.print', ['search' => 'weavers']))->assertOk()->assertSee('Lanuza Weavers')->assertSee('EXPIRED');
    }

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
        $this->actingAs($admin)->get(route('admin.inventory'))->assertOk()->assertSee('Abaca Crafts')->assertSee('Sanitary permit')->assertSee('Missing');
        $this->actingAs($admin)->get(route('admin.inventory.print'))->assertOk()->assertSee('Seller Verification &amp; Accreditation Records', false);
    }
}
