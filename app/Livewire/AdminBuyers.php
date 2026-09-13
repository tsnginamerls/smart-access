<?php

namespace App\Livewire;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class AdminBuyers extends Component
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

    public function viewBuyer(int $id): void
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

    public function verify(int $userId): void
    {
        $buyer = User::where('role', 'buyer')->findOrFail($userId);
        // forceFill(): these id_* review fields are deliberately excluded
        // from $fillable (a registrant must never be able to self-verify).
        $buyer->forceFill([
            'id_verification_status' => 'verified',
            'id_verified_at'         => now(),
            'id_verified_by'         => Auth::id(),
            'id_rejection_reason'    => null,
        ])->save();

        AuditService::log(
            'buyer.id_verified',
            "Admin verified buyer ID: {$buyer->name} (#{$buyer->id})",
            $buyer,
            ['user_id' => $buyer->id]
        );

        $this->dispatch('toast', message: "✓ {$buyer->name}'s ID has been verified.", type: 'success');
    }

    public function openRejectForm(int $userId): void
    {
        $this->rejectingId     = $userId;
        $this->showRejectForm  = true;
        $this->rejectionReason = '';
    }

    public function submitRejection(): void
    {
        $this->validate(['rejectionReason' => 'required|string|min:10|max:500']);

        $buyer = User::where('role', 'buyer')->findOrFail($this->rejectingId);
        $buyer->forceFill([
            'id_verification_status' => 'rejected',
            'id_rejection_reason'    => $this->rejectionReason,
        ])->save();

        AuditService::log(
            'buyer.id_rejected',
            "Admin rejected buyer ID: {$buyer->name} (#{$buyer->id}). Reason: {$this->rejectionReason}",
            $buyer,
            ['user_id' => $buyer->id, 'reason' => $this->rejectionReason]
        );

        $this->showRejectForm  = false;
        $this->rejectionReason = '';
        $this->rejectingId     = null;
        $this->dispatch('toast', message: 'Rejection recorded.', type: 'warning');
    }

    /**
     * Rider is a flag on top of an existing account (admin-assigned only —
     * panel feedback items 10-11), not something a buyer can request. Uses
     * forceFill() for the same reason as the id_verification fields above:
     * is_rider is deliberately excluded from User::$fillable.
     */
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

    public function render()
    {
        $buyers = User::where('role', 'buyer')
            ->with('idVerifier')
            ->when($this->filter !== 'all', fn ($q) => $q->where('id_verification_status', $this->filter))
            ->when($this->search, function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                          ->orWhere('phone', 'like', $term)
                          ->orWhere('email', 'like', $term)
                          ->orWhere('id_number', 'like', $term);
                });
            })
            ->latest()
            ->paginate(15);

        $viewingBuyer = $this->viewingId
            ? User::where('role', 'buyer')->with('idVerifier')->find($this->viewingId)
            : null;

        return view('livewire.admin-buyers', compact('buyers', 'viewingBuyer'));
    }
}
