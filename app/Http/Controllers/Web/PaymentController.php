<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    private string $secretKey;
    private string $baseUrl = 'https://api.paymongo.com/v1';

    public function __construct()
    {
        $this->secretKey = config('services.paymongo.secret_key', '');
    }

    /**
     * Create a PayMongo Checkout Session (GCash) and redirect buyer to it.
     */
    public function pay(Request $request, Order $order): RedirectResponse
    {
        abort_if($order->buyer_id !== $request->user()->id, 403);

        // A checkout split across sellers produces one Order per seller,
        // linked via group_order_id — one payment covers the whole group.
        $groupOrders = $order->is_group_order
            ? Order::where('group_order_id', $order->group_order_id)->get()
            : collect([$order]);

        if ($groupOrders->every(fn ($o) => $o->payment_status === 'paid')) {
            return redirect()->route('buyer.order-detail', $order)
                ->with('status', 'This order is already paid.');
        }

        $groupTotal = $groupOrders->sum('total');

        // Demo/sandbox fallback when no key is configured
        if (empty($this->secretKey)) {
            $this->markPaid($groupOrders, ['payment_status' => 'paid']);
            return redirect()->route('buyer.order-detail', $order)
                ->with('status', 'Payment recorded (demo mode — add PAYMONGO_SECRET_KEY to .env for real GCash checkout).');
        }

        try {
            $buyer = $request->user();
            $label = $groupOrders->count() > 1
                ? "Orders " . $groupOrders->pluck('order_number')->implode(', ')
                : "Order #{$order->order_number}";

            $response = Http::withBasicAuth($this->secretKey, '')
                ->post("{$this->baseUrl}/checkout_sessions", [
                    'data' => [
                        'attributes' => [
                            'billing' => [
                                'name'    => $buyer->name,
                                'email'   => $buyer->email,
                                'phone'   => $buyer->phone ?? '',
                            ],
                            'line_items' => [
                                [
                                    'currency' => 'PHP',
                                    'amount'   => (int) round($groupTotal * 100),
                                    'name'     => "Smart Market — {$label}",
                                    'quantity' => 1,
                                ],
                            ],
                            'payment_method_types' => ['gcash', 'card'],
                            'success_url'          => route('buyer.payment.callback', $order),
                            'cancel_url'           => route('buyer.order-detail', $order) . '?payment=cancelled',
                            'description'          => "{$label} via Smart Market",
                            'statement_descriptor' => 'SMART MARKET',
                            'metadata'             => [
                                'order_id'     => (string) $order->id,
                                'order_number' => $order->order_number,
                            ],
                        ],
                    ],
                ]);

            if (! $response->successful()) {
                Log::error('PayMongo checkout session failed', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
                return back()->with('error', 'Payment gateway error. Please try again or choose COD.');
            }

            $sessionId   = $response->json('data.id');
            $checkoutUrl = $response->json('data.attributes.checkout_url');

            // Same session id on every order in the group, so the webhook's
            // existing "update all orders matching this session" logic
            // naturally marks the whole group paid at once.
            Order::whereIn('id', $groupOrders->pluck('id'))->update(['paymongo_payment_intent_id' => $sessionId]);

            return redirect()->away($checkoutUrl);

        } catch (\Throwable $e) {
            Log::error('PayMongo exception: ' . $e->getMessage());
            return back()->with('error', 'Could not connect to the payment gateway. Please try again.');
        }
    }

    /**
     * PayMongo redirects buyer here after checkout (success or cancel).
     * We verify the session status directly via API to mark the order paid.
     */
    public function callback(Request $request, Order $order): RedirectResponse
    {
        abort_if($order->buyer_id !== $request->user()->id, 403);

        $groupOrders = $order->is_group_order
            ? Order::where('group_order_id', $order->group_order_id)->get()
            : collect([$order]);

        // Already confirmed (webhook may have arrived first)
        if ($order->payment_status === 'paid') {
            return redirect()->route('buyer.order-detail', $order)
                ->with('status', 'Payment successful! Your order is confirmed.');
        }

        if (! empty($this->secretKey) && $order->paymongo_payment_intent_id) {
            try {
                $response = Http::withBasicAuth($this->secretKey, '')
                    ->get("{$this->baseUrl}/checkout_sessions/{$order->paymongo_payment_intent_id}");

                if ($response->successful()) {
                    $sessionStatus  = $response->json('data.attributes.status');
                    $paymentStatus  = $response->json('data.attributes.payment_intent.attributes.status');

                    if ($sessionStatus === 'completed' || $paymentStatus === 'succeeded') {
                        $this->markPaid($groupOrders, [
                            'payment_status' => 'paid',
                            'status'         => 'confirmed',
                            'confirmed_at'   => now(),
                        ]);
                        return redirect()->route('buyer.order-detail', $order)
                            ->with('status', 'Payment successful! Your order is confirmed.');
                    }
                }
            } catch (\Throwable $e) {
                Log::error('PayMongo callback verification failed: ' . $e->getMessage());
            }
        }

        return redirect()->route('buyer.order-detail', $order)
            ->with('status', 'Payment submitted! It will be confirmed shortly.');
    }

    /**
     * PayMongo webhook — listens for payment confirmation events.
     */
    public function webhook(Request $request): Response
    {
        $payload   = $request->getContent();
        $signature = $request->header('Paymongo-Signature');
        $secret    = config('services.paymongo.webhook_secret', '');

        // Once a webhook secret is configured, EVERY request must carry a
        // valid signature — a missing header is rejected, not silently
        // allowed through (that was the bug: it only checked when both a
        // secret AND a signature happened to be present).
        if ($secret) {
            if (! $signature) {
                return response('Unauthorized', 401);
            }

            // PayMongo always sends BOTH a test (te=) and live (li=)
            // signature in the same header, comma-separated alongside the
            // timestamp — which one to actually check against is determined
            // by which mode YOUR secret key is in, never by which of the two
            // happens to be present (both always are). Previously this used
            // te= whenever truthy and only fell back to li= if it wasn't —
            // since PayMongo always sends a real te= value regardless of
            // mode, live-mode webhooks (verified with a live secret) would
            // always be checked against the wrong (test) signature and
            // rejected. See PayMongo's own webhook best-practices docs:
            // "use te for test mode events and li for live mode events."
            [$timestamp, $testSig, $liveSig] = array_pad(explode(',', $signature, 3), 3, '');
            $t = str_replace('t=', '', $timestamp);
            $isLiveMode = str_starts_with(config('services.paymongo.secret_key', ''), 'sk_live_');
            $sig = $isLiveMode
                ? str_replace('li=', '', $liveSig)
                : str_replace('te=', '', $testSig);
            $expected = hash_hmac('sha256', "{$t}.{$payload}", $secret);

            if (! hash_equals($expected, $sig)) {
                return response('Unauthorized', 401);
            }
        }

        $event = $request->json('data.attributes.type');
        $data  = $request->json('data.attributes.data');

        match ($event) {
            // Checkout Sessions (current flow)
            'checkout_session.payment.paid' => $this->markPaidBySession($data['id'] ?? null),

            // Payment Links (legacy fallback)
            'link.payment.paid' => $this->markPaidBySession($data['attributes']['link_id'] ?? null),

            // Direct payment (Sources flow)
            'payment.paid' => $this->markPaidBySession($data['attributes']['source']['id'] ?? null),

            default => null,
        };

        return response('OK', 200);
    }

    private function markPaidBySession(?string $id): void
    {
        if ($id) {
            $this->markPaid(Order::where('paymongo_payment_intent_id', $id)->get(), [
                'payment_status' => 'paid',
                'status'         => 'confirmed',
                'confirmed_at'   => now(),
            ]);
        }
    }

    /**
     * Marks a checkout's orders paid and sends the "new order / payment
     * received" texts. The browser callback and PayMongo's webhook can both
     * arrive for one payment: the `!= paid` guard makes only the first one
     * update the rows, and only that one sends the texts, so nobody gets
     * them twice.
     *
     * @param  \Illuminate\Support\Collection<int, Order>  $orders
     */
    private function markPaid(\Illuminate\Support\Collection $orders, array $attributes): void
    {
        $unpaid = $orders->where('payment_status', '!=', 'paid');
        if ($unpaid->isEmpty()) {
            return;
        }

        $updated = Order::whereIn('id', $unpaid->pluck('id'))
            ->where('payment_status', '!=', 'paid')
            ->update($attributes);

        if ($updated > 0) {
            app(\App\Services\OrderNotifier::class)->orderPlaced($unpaid->values(), paidOnline: true);
        }
    }
}
