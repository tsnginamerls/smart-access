<?php

namespace App\Livewire;

use App\Models\OrderDispute;
use App\Services\AuditService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class AdminDisputes extends Component
{
    use WithPagination;

    public string $filter    = 'all';
    public string $search    = '';
    public ?int   $viewingId = null;

    public string $resolutionNote = '';
    public ?string $pendingAction = null; // 'resolve' | 'dismiss'

    public function updatedFilter(): void { $this->resetPage(); }
    public function updatedSearch(): void { $this->resetPage(); }

    public function viewDispute(int $id): void
    {
        $this->viewingId     = $id;
        $this->pendingAction = null;
        $this->resolutionNote = '';
    }

    public function closeView(): void
    {
        $this->viewingId      = null;
        $this->pendingAction  = null;
        $this->resolutionNote = '';
    }

    public function startResolution(string $action): void
    {
        $this->pendingAction  = $action;
        $this->resolutionNote = '';
    }

    public function submitResolution(): void
    {
        $this->validate([
            'resolutionNote' => 'required|string|min:5|max:500',
        ]);

        $dispute = OrderDispute::where('status', OrderDispute::STATUS_OPEN)->findOrFail($this->viewingId);
        $status  = $this->pendingAction === 'resolve' ? OrderDispute::STATUS_RESOLVED : OrderDispute::STATUS_DISMISSED;

        $dispute->update([
            'status'          => $status,
            'resolution_note' => $this->resolutionNote,
            'resolved_by'     => Auth::id(),
            'resolved_at'     => now(),
        ]);

        AuditService::log(
            'dispute.' . $status,
            "Admin marked dispute #{$dispute->id} (order {$dispute->order->order_number}) as {$status}",
            $dispute,
            ['resolution_note' => $this->resolutionNote]
        );

        $this->pendingAction   = null;
        $this->resolutionNote  = '';
        $this->dispatch('toast', message: 'Dispute ' . $status . '.', type: $status === OrderDispute::STATUS_RESOLVED ? 'success' : 'warning');
    }

    public function render()
    {
        $disputes = OrderDispute::with(['order.buyer', 'raisedBy'])
            ->when($this->filter !== 'all', fn ($q) => $q->where('status', $this->filter))
            ->when($this->search, function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('reason', 'like', $term)
                          ->orWhereHas('order', fn ($oq) => $oq->where('order_number', 'like', $term))
                          ->orWhereHas('raisedBy', fn ($uq) => $uq->where('name', 'like', $term)->orWhere('email', 'like', $term));
                });
            })
            ->latest()
            ->paginate(15);

        $viewingDispute = $this->viewingId
            ? OrderDispute::with(['order.buyer', 'order.items.product.seller.user', 'raisedBy', 'resolvedBy'])->find($this->viewingId)
            : null;

        return view('livewire.admin-disputes', compact('disputes', 'viewingDispute'));
    }
}
