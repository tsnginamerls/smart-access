<?php

namespace App\Livewire;

use App\Models\Seller;
use App\Services\AuditService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class AdminSellers extends Component
{
    use WithPagination;

    public string $filter    = 'all';
    public string $search    = '';
    public ?int   $viewingId = null;

    public string $rejectionReason = '';
    public bool   $showRejectForm  = false;
    public ?int   $rejectingId     = null;

    public function updatedFilter(): void { $this->resetPage(); }
    public function updatedSearch(): void { $this->resetPage(); }

    public function viewSeller(int $id): void
    {
        $this->viewingId       = $id;
        $this->showRejectForm  = false;
        $this->rejectionReason = '';
    }

    public function closeView(): void
    {
        $this->viewingId       = null;
        $this->showRejectForm  = false;
        $this->rejectionReason = '';
        $this->rejectingId     = null;
    }

    public function verify(int $sellerId): void
    {
        $seller = Seller::with('user')->findOrFail($sellerId);
        $seller->update([
            'lgu_verified'     => true,
            'verified_by'      => Auth::id(),
            'verified_at'      => now(),
            'rejection_reason' => null,
        ]);

        // Approving the seller also confirms the government ID they
        // submitted at registration — one review action covers both.
        // forceFill(): these id_* review fields are deliberately excluded
        // from $fillable (a registrant must never be able to self-verify),
        // so admin-side writes have to bypass that guard explicitly.
        $seller->user->forceFill([
            'id_verification_status' => 'verified',
            'id_verified_at'         => now(),
            'id_verified_by'         => Auth::id(),
            'id_rejection_reason'    => null,
        ])->save();

        AuditService::log(
            'seller.approved',
            "Admin approved seller: {$seller->user->name} (#{$seller->id})",
            $seller,
            ['seller_id' => $seller->id, 'seller_name' => $seller->user->name]
        );

        $this->dispatch('toast', message: "✓ {$seller->user->name} has been approved.", type: 'success');
    }

    public function unverify(int $sellerId): void
    {
        $seller = Seller::with('user')->findOrFail($sellerId);
        $seller->update(['lgu_verified' => false, 'verified_by' => null, 'verified_at' => null]);

        AuditService::log(
            'seller.revoked',
            "Admin revoked approval for seller: {$seller->user->name} (#{$seller->id})",
            $seller,
            ['seller_id' => $seller->id]
        );

        $this->dispatch('toast', message: "{$seller->user->name}'s approval has been revoked.", type: 'error');
    }

    public function openRejectForm(int $sellerId): void
    {
        $this->rejectingId     = $sellerId;
        $this->showRejectForm  = true;
        $this->rejectionReason = '';
    }

    public function submitRejection(): void
    {
        $this->validate(['rejectionReason' => 'required|string|min:10|max:500']);

        $seller = Seller::with('user')->findOrFail($this->rejectingId);
        $seller->update([
            'lgu_verified'     => false,
            'rejection_reason' => $this->rejectionReason,
        ]);

        $seller->user->forceFill([
            'id_verification_status' => 'rejected',
            'id_rejection_reason'    => $this->rejectionReason,
        ])->save();

        AuditService::log(
            'seller.rejected',
            "Admin rejected seller: {$seller->user->name} (#{$seller->id}). Reason: {$this->rejectionReason}",
            $seller,
            ['seller_id' => $seller->id, 'reason' => $this->rejectionReason]
        );

        $this->showRejectForm  = false;
        $this->rejectionReason = '';
        $this->rejectingId     = null;
        $this->dispatch('toast', message: "Rejection recorded.", type: 'warning');
    }

    public function render()
    {
        $sellers = Seller::with(['user', 'verifier'])
            ->when($this->filter === 'verified', fn ($q) => $q->where('lgu_verified', true))
            ->when($this->filter === 'pending',  fn ($q) => $q->where('lgu_verified', false)->whereNull('rejection_reason'))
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
            ? Seller::with(['user', 'verifier'])->find($this->viewingId)
            : null;

        return view('livewire.admin-sellers', compact('sellers', 'viewingSeller'));
    }
}
