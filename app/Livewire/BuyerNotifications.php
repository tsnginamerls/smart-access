<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Feeds the bottom-nav "Notifications" tab (mobile/tablet app-style
 * navigation in layouts.app) — a merged, most-recent-first feed of two
 * things a buyer cares about: unread seller messages, and orders a seller
 * has confirmed. Not a persisted notifications table; both halves are
 * derived live from data that already exists (Message.read_at,
 * Order.status), so there's nothing new to keep in sync.
 */
class BuyerNotifications extends Component
{
    public function render()
    {
        $user = Auth::user();

        // One entry per conversation with at least one unread message from
        // the seller — naturally drops off this feed once read, same as any
        // notification list.
        $messages = Conversation::where('buyer_id', $user->id)
            ->with(['seller.user', 'latestMessage'])
            ->get()
            ->map(fn (Conversation $c) => [
                'type'         => 'message',
                'conversation' => $c,
                'unread'       => $c->unreadCountFor($user),
                'at'           => $c->latestMessage?->created_at ?? $c->last_message_at ?? $c->created_at,
            ])
            ->filter(fn (array $row) => $row['unread'] > 0);

        // Orders every seller on them has confirmed (Order::status flips to
        // 'confirmed' in SellerOrderFulfillmentService::propagateOrderStatus()
        // once all their items are). No separate "seen" flag for these —
        // updated_at is when that status change actually happened.
        $confirmedOrders = Order::where('buyer_id', $user->id)
            ->where('status', 'confirmed')
            ->with('items.product')
            ->latest('updated_at')
            ->limit(15)
            ->get()
            ->map(fn (Order $o) => [
                'type'  => 'order_confirmed',
                'order' => $o,
                'at'    => $o->updated_at,
            ]);

        $items = $messages->values()->concat($confirmedOrders)
            ->sortByDesc('at')
            ->values();

        return view('livewire.buyer-notifications', compact('items'));
    }
}
