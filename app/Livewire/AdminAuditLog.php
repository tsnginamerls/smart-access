<?php

namespace App\Livewire;

use App\Models\AuditLog;
use Livewire\Component;
use Livewire\WithPagination;

class AdminAuditLog extends Component
{
    use WithPagination;

    public string $search    = '';
    public string $action    = '';
    public string $dateFrom  = '';
    public string $dateTo    = '';

    public function updatedSearch(): void  { $this->resetPage(); }
    public function updatedAction(): void  { $this->resetPage(); }
    public function updatedDateFrom(): void { $this->resetPage(); }
    public function updatedDateTo(): void   { $this->resetPage(); }

    public function render()
    {
        $logs = AuditLog::with('user')
            ->when($this->search, function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('description', 'like', $term)
                          ->orWhere('ip_address', 'like', $term)
                          ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term));
                });
            })
            ->when($this->action, fn ($q) => $q->where('action', $this->action))
            ->when($this->dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo,   fn ($q) => $q->whereDate('created_at', '<=', $this->dateTo))
            ->latest()
            ->paginate(25);

        $actions = AuditLog::select('action')->distinct()->orderBy('action')->pluck('action');

        return view('livewire.admin-audit-log', compact('logs', 'actions'));
    }
}
