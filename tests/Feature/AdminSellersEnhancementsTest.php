<?php

namespace Tests\Feature;

use App\Livewire\AdminSellers;
use App\Mail\AdminTwoFactorCodeMail;
use App\Models\Seller;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Covers the enhancements added to the LGU seller-verification screen:
 * SMS notification on approve/reject/revoke, the document-completeness
 * helper, bulk approve (skipping incomplete applications), CSV export,
 * and the pending tab's oldest-first review-queue ordering.
 */
class AdminSellersEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private function makeSeller(array $sellerAttrs = [], array $userAttrs = []): Seller
    {
        $user = User::factory()->create(array_merge(['role' => 'seller', 'phone' => '0917' . rand(1000000, 9999999)], $userAttrs));

        return Seller::create(array_merge(['user_id' => $user->id, 'business_name' => 'Test Shop'], $sellerAttrs));
    }

    // ---- Document completeness ----

    public function test_a_seller_with_no_documents_has_zero_submitted(): void
    {
        $seller = $this->makeSeller();

        $this->assertSame(0, $seller->verificationDocumentsSubmittedCount());
        $this->assertFalse($seller->hasAllVerificationDocuments());
    }

    public function test_a_seller_with_all_four_documents_is_complete(): void
    {
        $seller = $this->makeSeller([
            'dti_cert_path' => 'docs/dti.jpg',
            'sanitary_permit_path' => 'docs/sanitary.jpg',
            'barangay_clearance_path' => 'docs/brgy.jpg',
        ], [
            'id_document_path' => 'id-documents/gov-id.jpg',
        ]);

        $this->assertSame(4, $seller->verificationDocumentsSubmittedCount());
        $this->assertTrue($seller->hasAllVerificationDocuments());
    }

    // ---- SMS notifications ----

    public function test_approving_a_seller_sends_an_sms(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = $this->makeSeller([], ['locale' => 'en']);

        $this->mock(SmsService::class, function ($mock) use ($seller) {
            $mock->shouldReceive('sendLater')
                ->once()
                ->with($seller->user->phone, \Mockery::pattern('/approved/i'))
                ->andReturn(true);
        });

        Livewire::actingAs($admin)->test(AdminSellers::class)->call('verify', $seller->id);
    }

    public function test_rejecting_a_seller_sends_an_sms_with_the_reason(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = $this->makeSeller();

        $this->mock(SmsService::class, function ($mock) use ($seller) {
            $mock->shouldReceive('sendLater')
                ->once()
                ->with($seller->user->phone, \Mockery::pattern('/Blurry ID photo/'))
                ->andReturn(true);
        });

        Livewire::actingAs($admin)
            ->test(AdminSellers::class)
            ->call('openRejectForm', $seller->id)
            ->set('rejectionReason', 'Blurry ID photo, please resubmit a clearer copy.')
            ->call('submitRejection');
    }

    public function test_revoking_a_seller_sends_an_sms(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = $this->makeSeller(['lgu_verified' => true, 'verified_at' => now(), 'verified_by' => $admin->id], ['locale' => 'en']);

        $this->mock(SmsService::class, function ($mock) use ($seller) {
            $mock->shouldReceive('sendLater')
                ->once()
                ->with($seller->user->phone, \Mockery::pattern('/revoked/i'))
                ->andReturn(true);
        });

        Livewire::actingAs($admin)->test(AdminSellers::class)->call('unverify', $seller->id);
    }

    public function test_no_sms_is_attempted_when_the_seller_has_no_phone_on_file(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = $this->makeSeller([], ['phone' => null]);

        $this->mock(SmsService::class, function ($mock) {
            $mock->shouldNotReceive('sendLater');
        });

        Livewire::actingAs($admin)->test(AdminSellers::class)->call('verify', $seller->id);
    }

    // ---- Bulk approve ----

    public function test_bulk_approve_approves_only_sellers_with_complete_documents(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $complete = $this->makeSeller([
            'dti_cert_path' => 'a.jpg', 'sanitary_permit_path' => 'b.jpg', 'barangay_clearance_path' => 'c.jpg',
        ], ['id_document_path' => 'd.jpg']);

        $incomplete = $this->makeSeller();

        $this->mock(SmsService::class, function ($mock) {
            $mock->shouldReceive('sendLater')->once()->andReturn(true);
        });

        Livewire::actingAs($admin)
            ->test(AdminSellers::class)
            ->set('filter', 'pending')
            ->set('selected', [$complete->id, $incomplete->id])
            ->call('bulkApprove');

        $this->assertTrue($complete->fresh()->lgu_verified);
        $this->assertFalse($incomplete->fresh()->lgu_verified);
    }

    public function test_bulk_approve_clears_the_selection_afterward(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = $this->makeSeller([
            'dti_cert_path' => 'a.jpg', 'sanitary_permit_path' => 'b.jpg', 'barangay_clearance_path' => 'c.jpg',
        ], ['id_document_path' => 'd.jpg']);

        $component = Livewire::actingAs($admin)
            ->test(AdminSellers::class)
            ->set('selected', [$seller->id])
            ->call('bulkApprove');

        $this->assertSame([], $component->get('selected'));
    }

    public function test_changing_the_filter_clears_any_selection(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $component = Livewire::actingAs($admin)
            ->test(AdminSellers::class)
            ->set('selected', [1, 2, 3])
            ->set('filter', 'verified');

        $this->assertSame([], $component->get('selected'));
    }

    // ---- Pending tab ordering ----

    public function test_the_pending_tab_lists_the_oldest_application_first(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $older = $this->makeSeller();
        $older->forceFill(['created_at' => now()->subDays(5)])->save();

        $newer = $this->makeSeller();
        $newer->forceFill(['created_at' => now()->subDay()])->save();

        $sellers = Livewire::actingAs($admin)
            ->test(AdminSellers::class)
            ->set('filter', 'pending')
            ->viewData('sellers');

        $this->assertSame($older->id, $sellers->first()->id);
    }

    public function test_the_verified_tab_still_lists_newest_first(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $older = $this->makeSeller(['lgu_verified' => true]);
        $older->forceFill(['created_at' => now()->subDays(5)])->save();

        $newer = $this->makeSeller(['lgu_verified' => true]);
        $newer->forceFill(['created_at' => now()->subDay()])->save();

        $sellers = Livewire::actingAs($admin)
            ->test(AdminSellers::class)
            ->set('filter', 'verified')
            ->viewData('sellers');

        $this->assertSame($newer->id, $sellers->first()->id);
    }

    // ---- CSV export ----

    public function test_export_csv_streams_a_downloadable_file(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->makeSeller(['business_name' => 'Export Test Shop']);

        Livewire::actingAs($admin)
            ->test(AdminSellers::class)
            ->call('exportCsv')
            ->assertFileDownloaded();
    }
}
