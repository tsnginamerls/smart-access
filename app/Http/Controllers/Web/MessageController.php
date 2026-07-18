<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    /**
     * Start or resume a conversation between the current user and another user.
     * Figures out who is buyer / seller automatically.
     */
    public function start(Request $request, User $user): \Illuminate\Http\RedirectResponse
    {
        $current = $request->user();

        if ($current->id === $user->id) {
            return back()->with('error', 'You cannot message yourself.');
        }

        // Determine buyer_id and seller_id
        if ($current->isBuyer() && $user->isSeller()) {
            $buyerId  = $current->id;
            $sellerId = $user->seller->id;
        } elseif ($current->isSeller() && $user->isBuyer()) {
            $buyerId  = $user->id;
            $sellerId = $current->seller->id;
        } else {
            return back()->with('error', 'Messaging is only available between buyers and sellers.');
        }

        $conversation = Conversation::firstOrCreate(
            ['buyer_id' => $buyerId, 'seller_id' => $sellerId],
            ['last_message_at' => now()]
        );

        return redirect()->route('messages.show', $conversation);
    }
}
