<?php

namespace App\Livewire;

use App\Services\SystemHealthService;
use Livewire\Component;

class AdminSystemHealth extends Component
{
    public function refresh(): void
    {
        // No-op — render() re-runs every check. This just gives the button
        // something to wire:click so the UI shows a visible refresh action.
        $this->dispatch('toast', message: 'Health checks refreshed.', type: 'info');
    }

    public function render()
    {
        $checks = SystemHealthService::checks();
        $overall = SystemHealthService::overallStatus($checks);

        return view('livewire.admin-system-health', [
            'checks'  => $checks,
            'overall' => $overall,
        ]);
    }
}
