<?php

namespace Tests\Feature;

use App\Livewire\AdminRiders;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Regression test: toggleRider() used to unconditionally flip is_rider off,
 * even for a rider currently carrying an in-flight delivery. That instantly
 * locked them out of /rider/dashboard (RiderMiddleware checks isRider()),
 * but left the order's rider_id/delivery_status untouched — nothing else in
 * the app (the seller "assign a rider" UI only shows once rider_id is null)
 * could ever move that order again. It's now blocked instead.
 */
class AdminRiderRevocationGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_cannot_revoke_rider_access_with_an_active_delivery_in_progress(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);
        $buyer = User::factory()->create(['role' => 'buyer']);

        Order::create([
            'buyer_id' => $buyer->id, 'status' => 'ready', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'delivery', 'rider_id' => $rider->id, 'delivery_status' => 'out_for_delivery',
        ]);

        Livewire::actingAs($admin)
            ->test(AdminRiders::class)
            ->call('toggleRider', $rider->id);

        $this->assertTrue($rider->fresh()->is_rider, 'Rider access must not be revoked while a delivery is still in progress.');
    }

    public function test_can_revoke_rider_access_once_all_deliveries_are_finished(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);
        $buyer = User::factory()->create(['role' => 'buyer']);

        Order::create([
            'buyer_id' => $buyer->id, 'status' => 'completed', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'delivery', 'rider_id' => $rider->id, 'delivery_status' => 'delivered',
        ]);

        Livewire::actingAs($admin)
            ->test(AdminRiders::class)
            ->call('toggleRider', $rider->id);

        $this->assertFalse($rider->fresh()->is_rider);
    }

    public function test_can_still_enable_rider_status_on_a_regular_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['role' => 'buyer', 'is_rider' => false]);

        Livewire::actingAs($admin)
            ->test(AdminRiders::class)
            ->call('toggleRider', $buyer->id);

        $this->assertTrue($buyer->fresh()->is_rider);
    }
}
