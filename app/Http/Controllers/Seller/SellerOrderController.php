<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Services\AuditService;
use App\Services\RiderAssignmentService;
use App\Services\SmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SellerOrderController extends Controller
{
    public function __construct(private SmsService $sms, private RiderAssignmentService $riders) {}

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

        // Same rule as the website: confirm an order before marking it ready.
        if ($data['seller_status'] === 'ready' && $orderItem->seller_status === 'pending') {
            return response()->json(['message' => __('seller.confirm_first_toast')], 422);
        }

        $orderItem->update($data);

        $order = $orderItem->order;
        $order->recordSellerConfirmation();
        $allReady = $order->items()
            ->where('seller_status', '!=', 'ready')
            ->doesntExist();

        if ($allReady) {
            $order->update(['status' => 'ready']);
            $order->refresh();

            // Same as the web (Livewire) flow's markOrderReady(): a delivery
            // order skips the pickup OTP and gets a rider auto-assigned
            // instead, falling back to "assign manually" only when no rider
            // is available anywhere right now.
            if ($order->isDelivery()) {
                $bestRider = $this->riders->findBestAvailableRider($request->user()->seller->municipality, $request->user()->seller);
                if ($bestRider) {
                    $this->riders->assignRider($order, $bestRider, true);
                }
            } elseif (! $order->delivery_otp) {
                $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $order->update([
                    'delivery_otp'            => $otp,
                    'delivery_otp_expires_at' => now()->addHours(24),
                ]);

                $buyer = $order->buyer;
                if ($buyer?->phone) {
                    $this->sms->sendLater(
                        $buyer->phone,
                        "Smart Market: Your order {$order->order_number} is READY for pickup. "
                        . "Your pickup OTP is: {$otp}. Show this to the seller to confirm delivery. "
                        . "Valid for 24 hours."
                    );
                }

                AuditService::log(
                    'order.ready',
                    "Order {$order->order_number} marked ready; delivery OTP sent to buyer.",
                    $order
                );
            }
        }

        // Notify buyer via SMS on every status change (the 'ready' delivery/
        // pickup messages above already cover that case more specifically).
        $buyer = $order->buyer;
        if ($buyer?->phone) {
            $statusMessages = [
                'confirmed' => "Magandang balita! Ang iyong order #{$order->order_number} ay kinumpirma na ng seller. Ihahanda namin ito para sa inyong.",
            ];
            if (isset($statusMessages[$data['seller_status']])) {
                $this->sms->sendLater($buyer->phone, $statusMessages[$data['seller_status']]);
            }
        }

        return response()->json($orderItem->fresh()->load('order'));
    }
}
