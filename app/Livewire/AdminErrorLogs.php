<?php

namespace App\Livewire;

use App\Services\AuditService;
use App\Services\LogViewerService;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Component;
use Livewire\WithPagination;

class AdminErrorLogs extends Component
{
    use WithPagination;

    public string $search = '';
    public string $level = '';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedLevel(): void { $this->resetPage(); }

    public function clearLog(): void
    {
        LogViewerService::clear();
        AuditService::log('system.log_cleared', 'Admin cleared the application error log file.');
        $this->resetPage();
        $this->dispatch('toast', message: 'Log file cleared.', type: 'warning');
    }

    public function render()
    {
        $all = collect(LogViewerService::entries());

        $levelCounts = $all->countBy('level');

        $filtered = $all
            ->when($this->level, fn ($c) => $c->where('level', $this->level))
            ->when($this->search !== '', function ($c) {
                $term = strtolower($this->search);
                return $c->filter(fn ($e) => str_contains(strtolower($e['message'] . ' ' . $e['trace']), $term));
            })
            ->values();

        $perPage = 20;
        $page = $this->getPage();
        $items = $filtered->slice(($page - 1) * $perPage, $perPage)->values();

        $entries = new LengthAwarePaginator(
            $items,
            $filtered->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'pageName' => 'page']
        );

        return view('livewire.admin-error-logs', [
            'entries'     => $entries,
            'levelCounts' => $levelCounts,
            'logExists'   => LogViewerService::exists(),
            'logSizeKb'   => round(LogViewerService::sizeBytes() / 1024, 1),
        ]);
    }
}
