<?php

namespace App\Livewire;

use App\Models\Seller;
use App\Models\User;
use App\Services\AuditService;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin management surface for riders (panel feedback items 10-11 extras).
 * Riders are admin-managed only — there's no public rider signup; an admin
 * flips is_rider on an existing account (the "Make Rider" shortcut, also
 * available inline in the Buyers review modal via the same toggleRider
 * method), then optionally assigns it a municipality here so the seller-side
 * auto-suggest (findBestAvailableRider() in SellerOrders) can match it.
 */
class AdminRiders extends Component
{
    use WithPagination;

    public string $municipalityFilter  = 'all';
    public string $search = '';
    public ?int $editingId = null;
    public string $editingMunicipality = '';

    public function updatedMunicipalityFilter(): void { $this->resetPage(); }
    public function updatedSearch(): void { $this->resetPage(); }

    public function toggleRider(int $userId): void
    {
        $user = User::findOrFail($userId);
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
