<?php

namespace App\Livewire;

use App\Models\Barangay;
use Livewire\Component;

class BarangayMap extends Component
{
    public ?int $selected = null;

    public function select(int $id): void
    {
        $this->selected = $id === $this->selected ? null : $id;
    }

    public function render()
    {
        $barangays = Barangay::withCount(['products' => fn ($q) => $q->where('active', true)])->get();
        $selectedBarangay = $this->selected ? Barangay::with(['products.images'])->find($this->selected) : null;

        return view('livewire.barangay-map', compact('barangays', 'selectedBarangay'));
    }
}
