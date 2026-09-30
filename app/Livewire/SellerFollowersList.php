<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class SellerFollowersList extends Component
{
    public function render()
    {
        $seller = Auth::user()->seller;

        $followers = $seller->followers()->latest('seller_follows.created_at')->get();

        return view('livewire.seller-followers-list', [
            'followers' => $followers,
            'count' => $followers->count(),
        ]);
    }
}
