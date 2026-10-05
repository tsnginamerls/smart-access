<?php

namespace App\Livewire;

use App\Services\SellerAnalytics;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Seller Analytics (/seller/trends). All figures come from SellerAnalytics,
 * which documents exactly how each one is calculated.
 */
class SellerTrends extends Component
{
    // URL-bound so a chosen period survives a refresh and can be shared.
    #[Url(except: '30d')]
    public string $range = '30d';

    public function setRange(string $range): void
    {
        $this->range = in_array($range, SellerAnalytics::RANGES, true) ? $range : '30d';
    }

    public function render()
    {
        $report = (new SellerAnalytics(Auth::user()->seller, $this->range))->report();

        return view('livewire.seller-trends', ['r' => $report]);
    }
}
