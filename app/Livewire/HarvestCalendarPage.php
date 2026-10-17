<?php

namespace App\Livewire;

use App\Models\HarvestAlert;
use App\Models\HarvestCalendar;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class HarvestCalendarPage extends Component
{
    public int $selectedMonth;
    public string $search = '';

    public function mount(): void
    {
        $this->selectedMonth = (int) now()->month;
    }

    public function toggleAlert(int $productId): void
    {
        if (! Auth::check()) {
            $this->redirect(route('login'));
            return;
        }

        $existing = HarvestAlert::where('product_id', $productId)
            ->where('user_id', Auth::id())
            ->first();

        if ($existing) {
            $existing->delete();
            $this->dispatch('toast', message: __('harvest.toast_removed'), type: 'info');
        } else {
            HarvestAlert::create([
                'product_id' => $productId,
                'user_id'    => Auth::id(),
            ]);
            $this->dispatch('toast', message: __('harvest.toast_added'), type: 'success', icon: 'bell');
        }
    }

    public function render()
    {
        $months = __('harvest.months_short');

        $products = Product::with(['harvestCalendar', 'seller.user', 'images', 'category'])
            ->whereHas('harvestCalendar')
            ->where('active', true)
            // Same search as the catalog: Bisaya/English/Filipino names, stall, category.
            ->when(trim($this->search) !== '', fn ($q) => $q->search($this->search))
            ->get();

        // Filter to products that have in_season or limited in selected month
        $inSeason = $products->filter(function ($product) {
            $entry = $product->harvestCalendar->firstWhere('month', $this->selectedMonth);
            return $entry && in_array($entry->availability, ['in_season', 'limited']);
        });

        $alertedIds = Auth::check()
            ? HarvestAlert::where('user_id', Auth::id())->pluck('product_id')->toArray()
            : [];

        return view('livewire.harvest-calendar', compact('months', 'products', 'inSeason', 'alertedIds'));
    }
}
