<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\SmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function __construct(private SmsService $sms) {}

    public function index(Request $request): JsonResponse
    {
        $orders = Order::with(['items.product', 'pickupPoint'])
            ->where('buyer_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return response()->json($orders);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        if ($order->buyer_id !== $request->user()->id) {
            abort(403);
        }
        return response()->json($order->load(['items.product.seller.user', 'pickupPoint', 'buyer']));
    }

    public function cancel(Request $request, Order $order): JsonResponse
    {
        if ($order->buyer_id !== $request->user()->id) {
            abort(403);
        }

        if (! in_array($order->status, ['pending', 'confirmed'])) {
            return response()->json(['message' => 'Only pending or confirmed orders can be cancelled.'], 422);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($order) {
            // Restore stock for each item — to the variant, if it was one,
            // not the product-level bucket (which would desync from the sum
            // of the product's variant stocks).
            foreach ($order->items as $item) {
                if ($item->variant_id) {
                    $item->variant?->increment('stock', $item->qty);
                } else {
                    $item->product->increment('stock', $item->qty);
                }
            }
            $order->update(['status' => 'cancelled']);
        });

        // Notify buyer
        if ($request->user()->phone) {
            $this->sms->sendLater(
                $request->user()->phone,
                "Ang iyong order #{$order->order_number} ay nakansela na. Ang stock ay na-restore. — SariLikha"
            );
        }

        return response()->json(['message' => 'Order cancelled.', 'order' => $order->fresh()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'payment_method'      => 'required|in:gcash,cod,bank_transfer',
            'pickup_point_id'     => 'nullable|exists:pickup_points,id',
            'scheduled_pickup_at' => 'nullable|date',
            'notes'               => 'nullable|string|max:500',
        ]);

        $cartItems = CartItem::with(['product.seller', 'variant'])
            ->withProduct()
            ->where('user_id', $request->user()->id)
            ->get();

        if ($cartItems->isEmpty()) {
            return response()->json(['message' => 'Cart is empty.'], 422);
        }

        $subtotal = $cartItems->sum(fn ($item) => $item->effectivePrice() * $item->qty);

        $order = DB::transaction(function () use ($request, $data, $cartItems, $subtotal) {
            $order = Order::create([
                'buyer_id'            => $request->user()->id,
                'pickup_point_id'     => $data['pickup_point_id'] ?? null,
                'payment_method'      => $data['payment_method'],
                'scheduled_pickup_at' => $data['scheduled_pickup_at'] ?? null,
                'notes'               => $data['notes'] ?? null,
                'subtotal'            => $subtotal,
                'total'               => $subtotal,
            ]);

            $sellerPhones = [];

            foreach ($cartItems as $cartItem) {
                $product = $cartItem->product;
                $price = $cartItem->effectivePrice();

                OrderItem::create([
                    'order_id'      => $order->id,
                    'product_id'    => $product->id,
                    'variant_id'    => $cartItem->variant_id,
                    'variant_label' => $cartItem->variant?->label,
                    'seller_id'     => $product->seller_id,
                    'qty'           => $cartItem->qty,
                    'unit_price'    => $price,
                    'subtotal'      => $price * $cartItem->qty,
                ]);

                // Decrement the variant's own stock, not the product-level
                // aggregate, so it doesn't drift from the sum of variants.
                if ($cartItem->variant_id) {
                    $cartItem->variant->decrement('stock', $cartItem->qty);
                } else {
                    $product->decrement('stock', $cartItem->qty);
                }
                $product->refresh();

                // Alert seller immediately if stock drops to ≤5
                if ($product->stock <= 5 && $product->stock > 0) {
                    $sellerPhone = $product->seller->user->phone;
                    if ($sellerPhone) {
                        app(\App\Services\SmsService::class)->sendLater(
                            $sellerPhone,
                            "⚠️ Low stock: {$product->name_en} only has {$product->stock} unit(s) left. Restock soon! — SariLikha"
                        );
                    }
                }

                $sellerPhone = $product->seller->user->phone;
                if ($sellerPhone && ! in_array($sellerPhone, $sellerPhones)) {
                    $sellerPhones[] = $sellerPhone;
                }
            }

            CartItem::where('user_id', $request->user()->id)->delete();

            return ['order' => $order, 'sellerPhones' => $sellerPhones];
        });

        // Notify each seller
        foreach ($order['sellerPhones'] as $phone) {
            $this->sms->sendLater($phone, "Bagong order #{$order['order']->order_number}. Bisita ang SariLikha para makita ang detalye.");
        }

        // Confirm to buyer
        $buyer = $request->user();
        if ($buyer->phone) {
            $this->sms->sendLater(
                $buyer->phone,
                "Salamat sa iyong order! Order #{$order['order']->order_number} natanggap na. " .
                "Halaga: ₱" . number_format($order['order']->total, 2) . ". Abisuhan ka namin kapag handa na. — SariLikha"
            );
        }

        return response()->json($order['order']->load(['items.product', 'pickupPoint']), 201);
    }
}
