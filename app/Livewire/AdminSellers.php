<?php

namespace App\Livewire;

use App\Models\Seller;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class AdminSellers extends Component
{
    use WithPagination;

    public string $filter    = 'all';
    public string $search    = '';
    public ?int   $viewingId = null;

    public function updatedFilter(): void { $this->resetPage(); }
    public function updatedSearch(): void { $this->resetPage(); }

    public function viewSeller(int $id): void
    {
        $this->viewingId = $id;
    }

    public function closeView(): void
    {
        $this->viewingId = null;
    }

    public function verify(int $sellerId): void
    {
        $seller = Seller::with('user')->findOrFail($sellerId);
        $seller->update(['lgu_verified' => true, 'verified_by' => Auth::id(), 'verified_at' => now()]);
        $this->dispatch('toast', message: "✓ {$seller->user->name} has been approved.", type: 'success');
    }

    public function unverify(int $sellerId): void
    {
        $seller = Seller::with('user')->findOrFail($sellerId);
        $seller->update(['lgu_verified' => false, 'verified_by' => null, 'verified_at' => null]);
        $this->dispatch('toast', message: "{$seller->user->name}'s approval has been revoked.", type: 'error');
    }

    public function render()
    {
        $sellers = Seller::with(['user.barangay', 'verifier'])
            ->when($this->filter === 'verified', fn ($q) => $q->where('lgu_verified', true))
            ->when($this->filter === 'pending',  fn ($q) => $q->where('lgu_verified', false))
            ->when($this->search, function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($inner) use ($term) {
                    $inner->whereHas('user', fn ($u) => $u->where('name', 'like', $term)
                                ->orWhere('phone', 'like', $term))
                          ->orWhere('business_name', 'like', $term);
                });
            })
            ->latest()
            ->paginate(15);

        $viewingSeller = $this->viewingId
            ? Seller::with(['user.barangay', 'verifier'])->find($this->viewingId)
            : null;

        return view('livewire.admin-sellers', compact('sellers', 'viewingSeller'));
    }
}
