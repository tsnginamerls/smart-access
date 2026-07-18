<?php

namespace App\Livewire;

use App\Models\Conversation;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ConversationList extends Component
{
    public function render()
    {
        $user = Auth::user();

        if ($user->isBuyer()) {
            $conversations = Conversation::with(['seller.user', 'latestMessage', 'product'])
                ->where('buyer_id', $user->id)
                ->orderByDesc('last_message_at')
                ->get();
        } else {
            $conversations = Conversation::with(['buyer', 'latestMessage', 'product'])
                ->where('seller_id', $user->seller?->id)
                ->orderByDesc('last_message_at')
                ->get();
        }

        return view('livewire.conversation-list', compact('conversations'));
    }
}
