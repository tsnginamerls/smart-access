<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Services\SmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SellerOrderController extends Controller
{
    public function __construct(private SmsService $sms) {}

    public function index(Request $request): JsonResponse
    {
        $items = OrderItem::with(['order.buyer', 'product'])
            ->where('seller_id', $request->user()->seller->id)
            ->when($request->status, fn ($q) => $q->where('seller_status', $request->status))
            ->latest()
            ->paginate(20);

        return response()->json($items);
    }

    public function updateStatus(Request $request, OrderItem $orderItem): JsonResponse
    {
        if ($orderItem->seller_id !== $request->user()->seller->id) {
            abort(403);
        }

        $data = $request->validate([
            'seller_status' => 'required|in:pending,confirmed,ready',
        ]);

        $orderItem->update($data);

        $allReady = $orderItem->order->items()
            ->where('seller_status', '!=', 'ready')
            ->doesntExist();

        if ($allReady) {
            $orderItem->order->update(['status' => 'ready']);
        }

        // Notify buyer via SMS on every status change
        $buyer = $orderItem->order->buyer;
        if ($buyer?->phone) {
            $statusMessages = [
                'confirmed' => "Magandang balita! Ang iyong order #{$orderItem->order->order_number} ay kinumpirma na ng seller. Ihahanda namin ito para sa inyong.",
                'ready'     => "Ang iyong order #{$orderItem->order->order_number} ay handa na para i-pick up! Pumunta sa inyong pickup point para kunin ito. — SmartMarket",
            ];
            if (isset($statusMessages[$data['seller_status']])) {
                $this->sms->send($buyer->phone, $statusMessages[$data['seller_status']]);
            }
        }

        return response()->json($orderItem->fresh());
    }
}
