<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Feeds the seller bottom-nav "Notifications" tab (mobile/tablet app-style
 * navigation in layouts.dashboard, mirroring BuyerNotifications) — a merged,
 * most-recent-first feed of three things a seller needs to act on: new
 * orders awaiting confirmation, unread buyer messages, and products running
 * low on stock. All three are derived live from data that already exists
 * (OrderItem.seller_status, Message.read_at, Product.stock), not a
 * persisted notifications table.
 */
class SellerNotifications extends Component
{
    public function render()
    {
        $seller = Auth::user()->seller;

        // One entry per order still awaiting this seller's confirmation —
        // a buyer's single checkout can span several line items from the
        // same seller (BuyerCart::checkout()), so this is deduplicated by
        // order, not one row per item.
        $newOrders = OrderItem::where('seller_id', $seller->id)
            ->where('seller_status', 'pending')
            // Skip items whose order no longer exists (would crash the page)
            // or was cancelled (no longer waiting for this seller).
            ->whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->with(['order.buyer', 'order.items.product'])
            ->latest()
            ->get()
            ->unique('order_id')
            ->map(fn (OrderItem $item) => [
                'type'  => 'new_order',
                'order' => $item->order,
                'at'    => $item->created_at,
            ]);

        // One entry per conversation with at least one unread message from
        // the buyer — naturally drops off this feed once read.
        $messages = Conversation::where('seller_id', $seller->id)
            ->with(['buyer', 'latestMessage'])
            ->get()
            ->map(fn (Conversation $c) => [
                'type'         => 'message',
                'conversation' => $c,
                'unread'       => $c->unreadCountFor(Auth::user()),
                'at'           => $c->latestMessage?->created_at ?? $c->last_message_at ?? $c->created_at,
            ])
            ->filter(fn (array $row) => $row['unread'] > 0);

        // Products at or below the same low-stock threshold SellerDashboard
        // already warns about (>0 and <=5 — 0 is "sold out", a different,
        // already-visible state on the product list itself).
        $lowStock = Product::where('seller_id', $seller->id)
            ->where('active', true)
            ->where('stock', '>', 0)
            ->where('stock', '<=', 5)
            ->latest('updated_at')
            ->limit(15)
            ->get()
            ->map(fn (Product $p) => [
                'type'    => 'low_stock',
                'product' => $p,
                'at'      => $p->updated_at,
            ]);

        $items = $newOrders->values()->concat($messages->values())->concat($lowStock)
            ->sortByDesc('at')
            ->values();

        return view('livewire.seller-notifications', compact('items'));
    }
}
