<?php

namespace Tests\Feature;

use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Concerns\LiveScan;
use Tests\TestCase;

class IdVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_registration_requires_a_government_id(): void
    {
        $response = $this->post(route('register.post'), [
            'name'                  => 'Juan Buyer',
            'phone'                 => '09111110001',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role'                  => 'buyer',
        ]);

        $response->assertSessionHasErrors(['id_type', 'id_number', 'id_document', 'id_document_back', 'selfie']);
        $this->assertDatabaseMissing('users', ['phone' => '09111110001']);
    }

    public function test_buyer_registration_succeeds_with_a_valid_id_and_stores_it_privately(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $response = $this->post(route('register.post'), [
            'name'                  => 'Juan Buyer',
            'phone'                 => '09111110002',
            'email'                 => 'juan0002@example.com',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role'                  => 'buyer',
            'id_type'               => 'national_id',
            'id_number'             => '1234-5678-9012',
            'id_document'           => UploadedFile::fake()->image('id.jpg'),
            'id_document_back'      => UploadedFile::fake()->image('id-back.jpg'),
            'selfie'                => UploadedFile::fake()->image('selfie.jpg'),
            ...LiveScan::fields(),
            'purok'                 => 'Purok 3',
            'barangay'              => 'Magosilom (Pob.)',
            'municipality'          => 'Cantilan',
        ]);

        $response->assertSessionDoesntHaveErrors();

        $user = User::where('phone', '09111110002')->firstOrFail();
        $this->assertSame('national_id', $user->id_type);
        $this->assertSame('1234-5678-9012', $user->id_number);
        $this->assertSame('pending', $user->id_verification_status);
        $this->assertNotNull($user->id_document_path);
        $this->assertNotNull($user->id_document_back_path);
        $this->assertNotNull($user->selfie_path);
        $this->assertSame('Purok 3', $user->purok);
        $this->assertSame('Magosilom (Pob.)', $user->barangay);
        $this->assertSame('Cantilan', $user->municipality);

        // Stored on the private disk, not the public one — never reachable
        // by a guessable /storage/... URL.
        Storage::disk('local')->assertExists($user->id_document_path);
        Storage::disk('local')->assertExists($user->id_document_back_path);
        Storage::disk('local')->assertExists($user->selfie_path);
        Storage::disk('public')->assertMissing($user->id_document_path);
    }

    public function test_seller_registration_requires_a_government_id(): void
    {
        $response = $this->post(route('register.seller.post'), [
            'name'                  => 'Maria Seller',
            'phone'                 => '09111110003',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
            'business_name'         => 'Maria Store',
            'bio'                   => 'Selling local goods.',
            'latitude'              => 9.23,
            'longitude'             => 125.97,
        ]);

        $response->assertSessionHasErrors(['id_type', 'id_number', 'id_document', 'id_document_back', 'selfie']);
        $this->assertDatabaseMissing('users', ['phone' => '09111110003']);
    }

    public function test_id_document_route_is_admin_only(): void
    {
        Storage::fake('local');

        $buyer = User::factory()->create([
            'role'              => 'buyer',
            'id_document_path'  => 'id-documents/fake.jpg',
        ]);
        Storage::disk('local')->put('id-documents/fake.jpg', 'fake-image-bytes');

        $url = route('admin.users.id-document', $buyer);

        // Guest: redirected to log in.
        $this->get($url)->assertRedirect(route('login'));

        // Logged-in buyer (not admin): forbidden.
        $this->actingAs($buyer)->get($url)->assertForbidden();

        // Admin: can view it.
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get($url)->assertOk();
    }

    public function test_id_document_back_and_selfie_routes_are_admin_only(): void
    {
        Storage::fake('local');

        $buyer = User::factory()->create([
            'role'                   => 'buyer',
            'id_document_back_path'  => 'id-documents/fake-back.jpg',
            'selfie_path'            => 'selfies/fake-selfie.jpg',
        ]);
        Storage::disk('local')->put('id-documents/fake-back.jpg', 'fake-image-bytes');
        Storage::disk('local')->put('selfies/fake-selfie.jpg', 'fake-image-bytes');

        $backUrl = route('admin.users.id-document-back', $buyer);
        $selfieUrl = route('admin.users.selfie', $buyer);

        $this->get($backUrl)->assertRedirect(route('login'));
        $this->get($selfieUrl)->assertRedirect(route('login'));

        $this->actingAs($buyer)->get($backUrl)->assertForbidden();
        $this->actingAs($buyer)->get($selfieUrl)->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get($backUrl)->assertOk();
        $this->actingAs($admin)->get($selfieUrl)->assertOk();
    }

    public function test_admin_can_verify_a_buyers_id(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create([
            'role'                    => 'buyer',
            'id_type'                 => 'national_id',
            'id_number'               => '1111-2222-3333',
            'id_document_path'        => 'id-documents/buyer.jpg',
            'id_verification_status'  => 'pending',
        ]);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\AdminBuyers::class)
            ->call('verify', $buyer->id);

        $buyer->refresh();
        $this->assertSame('verified', $buyer->id_verification_status);
        $this->assertSame($admin->id, $buyer->id_verified_by);
        $this->assertNotNull($buyer->id_verified_at);
    }

    public function test_admin_can_revoke_a_verified_buyers_id(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create([
            'role'                   => 'buyer',
            'id_document_path'       => 'id-documents/buyer.jpg',
            'id_verification_status' => 'verified',
            'id_verified_at'         => now(),
            'id_verified_by'         => $admin->id,
        ]);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\AdminBuyers::class)
            ->call('unverify', $buyer->id);

        $buyer->refresh();
        $this->assertSame('pending', $buyer->id_verification_status);
        $this->assertNull($buyer->id_verified_at);
        $this->assertNull($buyer->id_verified_by);
    }

    public function test_admin_rejecting_a_seller_also_rejects_their_id(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $sellerUser = User::factory()->create([
            'role'                   => 'seller',
            'id_document_path'       => 'id-documents/seller.jpg',
            'id_verification_status' => 'pending',
        ]);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Shop']);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\AdminSellers::class)
            ->call('openRejectForm', $seller->id)
            ->set('rejectionReason', 'ID photo is unreadable, please resubmit.')
            ->call('submitRejection');

        $sellerUser->refresh();
        $this->assertSame('rejected', $sellerUser->id_verification_status);
        $this->assertSame('ID photo is unreadable, please resubmit.', $sellerUser->id_rejection_reason);
    }

    public function test_admin_approving_a_seller_also_verifies_their_id(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $sellerUser = User::factory()->create([
            'role'                   => 'seller',
            'id_document_path'       => 'id-documents/seller.jpg',
            'id_verification_status' => 'pending',
        ]);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Shop']);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\AdminSellers::class)
            ->call('verify', $seller->id);

        $sellerUser->refresh();
        $this->assertSame('verified', $sellerUser->id_verification_status);
        $this->assertSame($admin->id, $sellerUser->id_verified_by);
    }
}
