<?php

namespace App\Livewire;

use App\Models\Seller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin management surface for riders (panel feedback items 10-11 extras).
 * Riders are admin-managed only — there's no public rider signup. A rider is
 * a dedicated, delivery-only account the admin creates here (createRider());
 * it can't shop (NotRiderMiddleware + the cart/checkout guards), so a rider
 * who also wants to buy uses a separate buyer account. Each rider gets a
 * municipality so the seller-side auto-suggest (findBestAvailableRider() in
 * SellerOrders) can match them to sellers in the same town.
 */
class AdminRiders extends Component
{
    use WithPagination;

    public string $municipalityFilter  = 'all';
    public string $search = '';
    public ?int $editingId = null;
    public string $editingMunicipality = '';

    // A rider's email — where their sign-in code is sent (RiderSignInCode).
    public ?int $editingEmailId = null;
    public string $editingEmail = '';

    // "Create rider account" modal
    public bool $showCreate = false;
    public string $newName = '';
    public string $newPhone = '';
    public string $newEmail = '';
    public string $newPassword = '';
    public string $newMunicipality = '';
    public string $newVehicleType = 'motorcycle';

    public function updatedMunicipalityFilter(): void { $this->resetPage(); }
    public function updatedSearch(): void { $this->resetPage(); }

    public function openCreate(): void
    {
        $this->reset('newName', 'newPhone', 'newEmail', 'newPassword', 'newMunicipality', 'newVehicleType');
        $this->resetErrorBag();
        $this->showCreate = true;
    }

    public function closeCreate(): void
    {
        $this->showCreate = false;
        $this->reset('newPassword');
    }

    public function createRider(): void
    {
        $data = $this->validate([
            'newName'         => 'required|string|max:255',
            'newPhone'        => 'required|string|max:20|unique:users,phone',
            'newEmail'        => 'required|email|max:255|unique:users,email', // sign-in codes are emailed (RiderSignInCode)
            'newPassword'     => 'required|string|min:8',
            'newMunicipality' => 'required|in:' . implode(',', Seller::MUNICIPALITIES),
            'newVehicleType'  => 'required|in:' . implode(',', User::VEHICLE_TYPES),
        ], [], [
            'newName' => 'name', 'newPhone' => 'phone', 'newEmail' => 'email',
            'newPassword' => 'password', 'newMunicipality' => 'municipality', 'newVehicleType' => 'vehicle type',
        ]);

        $rider = User::create([
            'name'         => $data['newName'],
            'phone'        => $data['newPhone'],
            'email'        => $data['newEmail'] ?: null,
            'password'     => $data['newPassword'],
            'role'         => 'buyer',
            'municipality' => $data['newMunicipality'],
            'vehicle_type' => $data['newVehicleType'],
            'rider_status' => 'offline',
        ]);

        // Admin-only fields (excluded from $fillable). The admin creating the
        // account in person is the identity check, so it starts verified.
        $rider->forceFill([
            'is_rider'               => true,
            'id_verification_status' => 'verified',
            'id_verified_at'         => now(),
            'id_verified_by'         => auth()->id(),
        ])->save();

        AuditService::log('user.rider_created', "Created rider account {$rider->name} (#{$rider->id}) for {$rider->municipality}", $rider);

        $this->closeCreate();
        $this->dispatch('toast', message: "Rider account for {$rider->name} created. Share the login phone and password with them.", type: 'success');
    }

    public function toggleRider(int $userId): void
    {
        $user = User::findOrFail($userId);

        // Rider accounts are delivery-only, so an account that already shops
        // (orders or a cart) is never converted — the admin creates a separate
        // rider account instead, keeping the person's buyer history intact.
        if (! $user->is_rider && ($user->orders()->exists() || $user->cartItems()->exists())) {
            $this->dispatch('toast', message: "{$user->name} already uses this account for shopping. Create a separate rider account instead.", type: 'error');
            return;
        }

        // Disabling is_rider immediately 403s them out of /rider routes
        // (RiderMiddleware checks User::isRider()), but doesn't touch any
        // order they're currently carrying — rider_id/delivery_status are
        // left pointing at someone who can no longer act on it, and nothing
        // else in the app (seller UI only offers "assign a rider" while
        // rider_id is still null) can ever move that order again. Block the
        // revoke instead of silently stranding it; the admin needs to wait
        // for the delivery to finish first.
        if ($user->is_rider) {
            $activeDeliveries = $user->deliveries()->whereNotIn('delivery_status', ['delivered', 'failed'])->count();

            if ($activeDeliveries > 0) {
                $this->dispatch('toast', message: "{$user->name} has {$activeDeliveries} active " . Str::plural('delivery', $activeDeliveries) . " in progress — can't remove rider access until " . ($activeDeliveries === 1 ? 'it' : 'they') . " finish.", type: 'error');
                return;
            }
        }

        $user->forceFill(['is_rider' => ! $user->is_rider])->save();

        AuditService::log(
            $user->is_rider ? 'user.rider_enabled' : 'user.rider_disabled',
            ($user->is_rider ? 'Enabled' : 'Disabled') . " rider status for {$user->name} (#{$user->id})",
            $user
        );

        $this->dispatch('toast', message: $user->is_rider ? "{$user->name} is now a rider." : "{$user->name} is no longer a rider.", type: 'success');
    }

    public function editMunicipality(int $userId): void
    {
        $user = User::findOrFail($userId);
        $this->editingId = $userId;
        $this->editingMunicipality = $user->municipality ?? '';
    }

    public function saveMunicipality(): void
    {
        $this->validate([
            'editingMunicipality' => 'nullable|in:' . implode(',', Seller::MUNICIPALITIES),
        ]);

        $user = User::findOrFail($this->editingId);
        $user->update(['municipality' => $this->editingMunicipality ?: null]);

        AuditService::log('user.rider_municipality_updated', "Set {$user->name}'s municipality to " . ($this->editingMunicipality ?: '—'), $user);

        $this->editingId = null;
        $this->dispatch('toast', message: 'Municipality updated.', type: 'success');
    }

    public function editEmail(int $userId): void
    {
        $user = User::where('is_rider', true)->findOrFail($userId);
        $this->resetErrorBag('editingEmail');
        $this->editingEmailId = $user->id;
        $this->editingEmail = $user->email ?? '';
    }

    public function saveEmail(): void
    {
        $user = User::where('is_rider', true)->findOrFail($this->editingEmailId);
        $this->validate(['editingEmail' => 'required|email|max:255|unique:users,email,' . $user->id], [], ['editingEmail' => 'email']);

        $old = $user->email;
        $user->forceFill(['email' => mb_strtolower(trim($this->editingEmail))])->save();
        AuditService::log('user.rider_email_updated', "Set rider {$user->name}'s sign-in email" . ($old ? " (was {$old})" : ''), $user);

        $this->editingEmailId = null;
        $this->dispatch('toast', message: 'Email saved — sign-in codes go there now.', type: 'success');
    }

    public function cancelEditEmail(): void
    {
        $this->editingEmailId = null;
        $this->editingEmail = '';
    }

    public function cancelEditMunicipality(): void
    {
        $this->editingId = null;
        $this->editingMunicipality = '';
    }

    public function render()
    {
        $riders = User::where('is_rider', true)
            ->when($this->municipalityFilter !== 'all', fn ($q) => $q->where('municipality', $this->municipalityFilter))
            ->when($this->search, function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(fn ($inner) => $inner->where('name', 'like', $term)->orWhere('phone', 'like', $term));
            })
            ->withCount([
                'deliveries as active_deliveries_count' => fn ($q) => $q->whereNotIn('delivery_status', ['delivered', 'failed']),
                'deliveries as delivered_count' => fn ($q) => $q->where('delivery_status', 'delivered'),
                'deliveries as failed_count' => fn ($q) => $q->where('delivery_status', 'failed'),
            ])
            ->orderBy('name')
            ->paginate(15);

        // Riders who aren't assigned to any municipality yet (they'll still
        // show, but the auto-suggest on the seller side can't match them).
        $unassignedCount = User::where('is_rider', true)->whereNull('municipality')->count();

        return view('livewire.admin-riders', [
            'riders' => $riders,
            'municipalities' => Seller::MUNICIPALITIES,
            'unassignedCount' => $unassignedCount,
        ]);
    }
}
