<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\Seller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Dedicated admin management surface for riders (panel feedback items
 * 10-11 extras) — mirrors AdminBuyers' list+filter+toggle pattern. The
 * quick on/off toggle already lived inside the Buyers review modal before
 * this; that stays working (same toggleRider method, unchanged), this is
 * the richer, purpose-built view: municipality, availability, and delivery
 * counts at a glance, plus a municipality-only filter.
 */
class AdminRiders extends Component
{
    use WithPagination;

    public string $municipalityFilter  = 'all';
    public string $applicationFilter   = 'all'; // all | pending_review | active | rejected | none (admin-toggled, never applied)
    public string $search = '';
    public ?int $editingId = null;
    public string $editingMunicipality = '';

    // Application review modal (mirrors AdminSellers' viewingId pattern)
    public ?int   $viewingId       = null;
    public string $rejectionReason = '';
    public bool   $showRejectForm  = false;
    public ?int   $rejectingId     = null;

    public function updatedMunicipalityFilter(): void { $this->resetPage(); }
    public function updatedApplicationFilter(): void { $this->resetPage(); }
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

    public function viewApplication(int $userId): void
    {
        $this->viewingId       = $userId;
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

    /**
     * Approves a self-service rider application — this is the only place
     * is_rider ever flips true for an account that came through
     * /register/rider (the admin "Make Rider" shortcut sets is_rider
     * directly via toggleRider() above and never touches these columns).
     */
    public function approveApplication(int $userId): void
    {
        $user = User::findOrFail($userId);
        $user->forceFill([
            'is_rider'                            => true,
            'rider_application_status'            => 'active',
            'rider_application_rejection_reason'  => null,
            'rider_application_reviewed_by'       => Auth::id(),
            'rider_application_reviewed_at'       => now(),
        ])->save();

        AuditService::log(
            'rider_application.approved',
            "Admin approved rider application: {$user->name} (#{$user->id})",
            $user
        );

        $this->dispatch('toast', message: "{$user->name}'s rider application has been approved.", type: 'success');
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

        $user = User::findOrFail($this->rejectingId);
        $user->forceFill([
            'is_rider'                           => false,
            'rider_application_status'           => 'rejected',
            'rider_application_rejection_reason' => $this->rejectionReason,
            'rider_application_reviewed_by'      => Auth::id(),
            'rider_application_reviewed_at'      => now(),
        ])->save();

        AuditService::log(
            'rider_application.rejected',
            "Admin rejected rider application: {$user->name} (#{$user->id}). Reason: {$this->rejectionReason}",
            $user,
            ['reason' => $this->rejectionReason]
        );

        $this->showRejectForm  = false;
        $this->rejectionReason = '';
        $this->rejectingId     = null;
        $this->dispatch('toast', message: 'Rejection recorded.', type: 'warning');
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
        // Anyone with is_rider=true (active, however they got it) OR a
        // pending/rejected self-service application — a pending applicant
        // has is_rider=false, so the old is_rider-only query would hide
        // them from admin entirely.
        $riders = User::where(fn ($q) => $q->where('is_rider', true)->orWhereNotNull('rider_application_status'))
            ->when($this->municipalityFilter !== 'all', fn ($q) => $q->where('municipality', $this->municipalityFilter))
            ->when($this->applicationFilter === 'none', fn ($q) => $q->whereNull('rider_application_status'))
            ->when(in_array($this->applicationFilter, ['pending_review', 'active', 'rejected'], true),
                fn ($q) => $q->where('rider_application_status', $this->applicationFilter))
            ->when($this->search, function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(fn ($inner) => $inner->where('name', 'like', $term)->orWhere('phone', 'like', $term));
            })
            ->withCount([
                'deliveries as active_deliveries_count' => fn ($q) => $q->whereNotIn('delivery_status', ['delivered', 'failed']),
                'deliveries as delivered_count' => fn ($q) => $q->where('delivery_status', 'delivered'),
                'deliveries as failed_count' => fn ($q) => $q->where('delivery_status', 'failed'),
            ])
            ->orderByRaw("CASE WHEN rider_application_status = 'pending_review' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->paginate(15);

        // Riders who aren't assigned to any municipality yet (they'll still
        // show, but the auto-suggest on the seller side can't match them).
        $unassignedCount = User::where('is_rider', true)->whereNull('municipality')->count();
        $pendingCount    = User::where('rider_application_status', 'pending_review')->count();

        $viewingApplicant = $this->viewingId ? User::with('riderApplicationReviewer')->find($this->viewingId) : null;

        return view('livewire.admin-riders', [
            'riders' => $riders,
            'municipalities' => Seller::MUNICIPALITIES,
            'unassignedCount' => $unassignedCount,
            'pendingCount' => $pendingCount,
            'viewingApplicant' => $viewingApplicant,
        ]);
    }
}