<?php

namespace App\Livewire;

use App\Models\Seller;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class AdminSellers extends Component
{
    use WithPagination;

    public string $filter = 'all';

    public function verify(int $sellerId): void
    {
        $seller = Seller::with('user')->findOrFail($sellerId);

        $seller->update([
            'lgu_verified' => true,
            'verified_by'  => Auth::id(),
            'verified_at'  => now(),
        ]);

        $this->dispatch('toast', message: "✓ {$seller->user->name} has been approved.", type: 'success');
    }

    public function unverify(int $sellerId): void
    {
        $seller = Seller::with('user')->findOrFail($sellerId);

        $seller->update([
            'lgu_verified' => false,
            'verified_by'  => null,
            'verified_at'  => null,
        ]);

        $this->dispatch('toast', message: "{$seller->user->name}'s approval has been revoked.", type: 'error');
    }

    public function render()
    {
        $sellers = Seller::with(['user.barangay', 'verifier'])
            ->when($this->filter === 'verified', fn ($q) => $q->where('lgu_verified', true))
            ->when($this->filter === 'pending', fn ($q) => $q->where('lgu_verified', false))
            ->latest()
            ->paginate(20);

        return view('livewire.admin-sellers', compact('sellers'));
    }
}
