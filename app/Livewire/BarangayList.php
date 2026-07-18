<?php

namespace App\Livewire;

use App\Models\Barangay;
use Livewire\Component;

class BarangayList extends Component
{
    public function render()
    {
        $order = ['Carrascal', 'Cantilan', 'Madrid', 'Carmen', 'Lanuza'];

        $grouped = Barangay::withCount(['products' => fn ($q) => $q->where('active', true)])
            ->orderBy('name')
            ->get()
            ->groupBy('municipality')
            ->sortBy(fn ($_, $key) => array_search($key, $order));

        return view('livewire.barangay-list', compact('grouped'));
    }
}