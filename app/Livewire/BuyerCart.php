<?php

namespace App\Livewire;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\PickupPoint;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class BuyerCart extends Component
{
    public string $paymentMethod = 'cod';
    public ?int $pickupPointId = null;
    public string $notes = '';
    public string $message = '';
    public string $scheduledDate = '';
    public string $scheduledSlot = '';

    public function updateQty(int $itemId, int $qty): void
    {
        if ($qty < 1) {
            CartItem::where('id', $itemId)->where('user_id', Auth::id())->delete();
            return;
        }
        CartItem::where('id', $itemId)->where('user_id', Auth::id())->update(['qty' => $qty]);
    }

    public function remove(int $itemId): void
    {
        CartItem::where('id', $itemId)->where('user_id', Auth::id())->delete();
    }

    public function checkout(): void
    {
        $items = CartItem::with(['product.seller', 'variant'])->where('user_id', Auth::id())->get();

        if ($items->isEmpty()) {
            $this->message = 'Your cart is empty.';
            return;
        }

        $subtotal = $items->sum(fn ($i) => $i->effectivePrice() * $i->qty);

        try {
        $order = DB::transaction(function () use ($items, $subtotal) {
            // Guard stock under concurrency — lock rows before checking
            foreach ($items as $item) {
                if ($item->variant_id) {
                    $stock = \App\Models\ProductVariant::lockForUpdate()->find($item->variant_id)?->stock ?? 0;
                } else {
                    $stock = \App\Models\Product::lockForUpdate()->find($item->product_id)?->stock ?? 0;
                }

                if ($stock < $item->qty) {
                    throw new \RuntimeException("Sorry, \"{$item->product->name_en}\" only has {$stock} unit(s) left in stock.");
                }
            }

            $scheduledAt = null;
            if ($this->scheduledDate && $this->scheduledSlot) {
                $scheduledAt = Carbon::parse("{$this->scheduledDate} {$this->scheduledSlot}");
            }

            $order = Order::create([
                'buyer_id'            => Auth::id(),
                'pickup_point_id'     => $this->pickupPointId ?: null,
                'payment_method'      => $this->paymentMethod,
                'notes'               => $this->notes,
                'scheduled_pickup_at' => $scheduledAt,
                'subtotal'            => $subtotal,
                'total'               => $subtotal,
            ]);

            foreach ($items as $item) {
                $price = $item->effectivePrice();
                $order->items()->create([
                    'product_id'    => $item->product_id,
                    'variant_id'    => $item->variant_id,
                    'variant_label' => $item->variant?->label,
                    'seller_id'     => $item->product->seller_id,
                    'qty'           => $item->qty,
                    'unit_price'    => $price,
                    'subtotal'      => $price * $item->qty,
                ]);

                if ($item->variant_id) {
                    $item->variant->decrement('stock', $item->qty);
                } else {
                    $item->product->decrement('stock', $item->qty);
                }
            }

            CartItem::where('user_id', Auth::id())->delete();

            return $order;
        });

        } catch (\RuntimeException $e) {
            $this->message = $e->getMessage();
            return;
        }

        // Online payments go straight to the PayMongo checkout page
        if ($this->paymentMethod === 'gcash') {
            $this->redirect(route('buyer.pay', $order));
        } else {
            $this->redirect(route('buyer.order-detail', $order));
        }
    }

    public function render()
    {
        $items = CartItem::with(['product.seller.user', 'product.images', 'variant'])
            ->where('user_id', Auth::id())
            ->get();

        $total = $items->sum(fn ($i) => $i->effectivePrice() * $i->qty);
        $pickupPoints = PickupPoint::where('active', true)->get();

        return view('livewire.buyer-cart', compact('items', 'total', 'pickupPoints'));
    }
}
