<?php

namespace Tests\Feature;

use App\Livewire\SellerResubmitDocuments;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * A rejected seller previously had no in-app way back — re-registering
 * failed (phone/email still taken by the rejected account), and there was
 * no document-resubmission UI anywhere. This lets them fix and resubmit on
 * their EXISTING account instead, sidestepping the whole
 * reuse-vs-delete-the-old-account policy question entirely.
 */
class SellerResubmitDocumentsTest extends TestCase
{
    use RefreshDatabase;

    private function makeRejectedSeller(): array
    {
        $sellerUser = User::factory()->create([
            'role' => 'seller',
            'id_type' => 'national_id',
            'id_number' => '1234-5678',
            'id_document_path' => 'id-documents/old-id.jpg',
            'id_document_back_path' => 'id-documents/old-id-back.jpg',
            'selfie_path' => 'selfies/old-selfie.jpg',
        ]);
        $sellerUser->forceFill([
            'id_verification_status' => 'rejected',
            'id_rejection_reason' => 'Blurry photo',
        ])->save();

        $seller = Seller::create([
            'user_id' => $sellerUser->id,
            'business_name' => 'Test Seller Co',
            'lgu_verified' => false,
            'rejection_reason' => 'Blurry photo of the sanitary permit.',
            // Registration requires all three accreditation documents.
            'dti_cert_path' => 'sellers/docs/old-dti.pdf',
            'sanitary_permit_path' => 'sellers/docs/old-sanitary.pdf',
            'barangay_clearance_path' => 'sellers/docs/old-clearance.pdf',
        ]);

        return [$sellerUser, $seller];
    }

    public function test_resubmitting_clears_the_rejection_and_sets_status_back_to_pending(): void
    {
        Storage::fake(config('filesystems.private_disk'));
        Storage::fake(config('filesystems.public_disk'));
        [$sellerUser, $seller] = $this->makeRejectedSeller();

        Livewire::actingAs($sellerUser)
            ->test(SellerResubmitDocuments::class)
            ->set('id_type', 'national_id')
            ->set('id_number', '1234-5678')
            ->set('sanitary_permit', UploadedFile::fake()->create('permit.pdf', 100, 'application/pdf'))
            ->call('resubmit')
            ->assertRedirect(route('seller.pending'));

        $seller->refresh();
        $sellerUser->refresh();

        $this->assertNull($seller->rejection_reason);
        $this->assertSame('pending', $sellerUser->id_verification_status);
        $this->assertNull($sellerUser->id_rejection_reason);
        $this->assertNotNull($seller->sanitary_permit_path);
    }

    public function test_documents_left_blank_keep_their_existing_path(): void
    {
        Storage::fake(config('filesystems.private_disk'));
        Storage::fake(config('filesystems.public_disk'));
        [$sellerUser, $seller] = $this->makeRejectedSeller();
        $seller->update(['dti_cert_path' => 'sellers/docs/original-dti.pdf']);

        Livewire::actingAs($sellerUser)
            ->test(SellerResubmitDocuments::class)
            ->set('id_type', 'national_id')
            ->set('id_number', '1234-5678')
            ->set('sanitary_permit', UploadedFile::fake()->create('permit.pdf', 100, 'application/pdf'))
            ->call('resubmit');

        // Only sanitary_permit was re-uploaded — the untouched dti_cert_path
        // and the original id_document_path/back/selfie must survive unchanged.
        $this->assertSame('sellers/docs/original-dti.pdf', $seller->fresh()->dti_cert_path);
        $this->assertSame('id-documents/old-id.jpg', $sellerUser->fresh()->id_document_path);
        $this->assertSame('id-documents/old-id-back.jpg', $sellerUser->fresh()->id_document_back_path);
        $this->assertSame('selfies/old-selfie.jpg', $sellerUser->fresh()->selfie_path);
    }

    public function test_the_id_back_and_selfie_can_each_be_resubmitted_independently(): void
    {
        Storage::fake(config('filesystems.private_disk'));
        Storage::fake(config('filesystems.public_disk'));
        [$sellerUser] = $this->makeRejectedSeller();

        Livewire::actingAs($sellerUser)
            ->test(SellerResubmitDocuments::class)
            ->set('id_type', 'national_id')
            ->set('id_number', '1234-5678')
            ->set('id_document_back', UploadedFile::fake()->image('new-back.jpg'))
            // A new selfie comes only from the live face scan, with its step photos.
            ->set('selfie', UploadedFile::fake()->image('new-selfie.jpg'))
            ->set('liveness_frames', [UploadedFile::fake()->image('liveness-blink.jpg'), UploadedFile::fake()->image('liveness-smile.jpg')])
            ->set('liveness_result', json_encode(['method' => 'live', 'steps' => ['blink', 'smile'], 'passed' => ['blink', 'smile']]))
            ->set('face_scan_consent', true)
            ->call('resubmit')
            ->assertRedirect(route('seller.pending'));

        $sellerUser->refresh();

        $this->assertSame('passed', $sellerUser->liveness_status);
        $this->assertCount(2, $sellerUser->selfie_liveness_frames);
        $this->assertNotSame('id-documents/old-id-back.jpg', $sellerUser->id_document_back_path);
        $this->assertNotSame('selfies/old-selfie.jpg', $sellerUser->selfie_path);
        $this->assertSame('id-documents/old-id.jpg', $sellerUser->id_document_path);
    }

    public function test_after_resubmitting_the_pending_page_shows_the_waiting_state_again(): void
    {
        Storage::fake(config('filesystems.private_disk'));
        Storage::fake(config('filesystems.public_disk'));
        [$sellerUser, $seller] = $this->makeRejectedSeller();

        Livewire::actingAs($sellerUser)
            ->test(SellerResubmitDocuments::class)
            ->set('id_type', 'national_id')
            ->set('id_number', '1234-5678')
            ->call('resubmit');

        $response = $this->actingAs($sellerUser)->get(route('seller.pending'));

        $response->assertOk();
        $response->assertSee(__('seller.pending_heading'));
        $response->assertDontSee(__('seller.rejected_heading'));
    }

    public function test_a_genuinely_pending_seller_never_sees_the_resubmit_form(): void
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co', 'lgu_verified' => false]);

        $response = $this->actingAs($sellerUser)->get(route('seller.pending'));

        $response->assertOk();
        $response->assertDontSee(__('seller.resubmit_heading'));
    }
}
