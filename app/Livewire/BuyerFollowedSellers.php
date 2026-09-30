<?php

namespace App\Livewire;

use App\Models\SellerFollow;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class BuyerFollowedSellers extends Component
{
    public function unfollow(int $sellerId): void
    {
        SellerFollow::where('buyer_id', Auth::id())->where('seller_id', $sellerId)->delete();
    }

    public function render()
    {
        $sellers = Auth::user()->followedSellers()->with('user')->latest('seller_follows.created_at')->get();

        return view('livewire.buyer-followed-sellers', ['sellers' => $sellers]);
    }
}
