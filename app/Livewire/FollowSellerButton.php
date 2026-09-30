<?php

namespace App\Livewire;

use App\Models\Seller;
use App\Models\SellerFollow;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class FollowSellerButton extends Component
{
    #[Locked]
    public int $sellerId;

    public bool $following = false;
    public int $followersCount = 0;

    public function mount(Seller $seller): void
    {
        $this->sellerId = $seller->id;
        $this->followersCount = $seller->followersCount();
        $this->following = Auth::check() && Auth::user()->isFollowing($seller);
    }

    public function toggle(): void
    {
        $user = Auth::user();

        if ($this->following) {
            SellerFollow::where('buyer_id', $user->id)->where('seller_id', $this->sellerId)->delete();
            $this->following = false;
            $this->followersCount = max(0, $this->followersCount - 1);
        } else {
            SellerFollow::firstOrCreate(['buyer_id' => $user->id, 'seller_id' => $this->sellerId]);
            $this->following = true;
            $this->followersCount++;
        }
    }

    public function render()
    {
        return view('livewire.follow-seller-button');
    }
}
