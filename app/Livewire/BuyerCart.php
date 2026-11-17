<?php

namespace App\Livewire;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\DeliveryFeeCalculator;
use App\Support\Locations;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class BuyerCart extends Component
{
    // Sentinel id for the synthetic, never-persisted "Buy Now" line item —
    // negative so it can never collide with a real cart_items auto-increment id.
    private const BUY_NOW_ID = -1;

    // 'cart' = selectable item list; 'checkout' = pickup/payment/place-order
    public string $step = 'cart';

    /** @var int[] */
    public array $selectedItemIds = [];

    // True when this page load came from a product page's "Buy Now" button —
    // the saved cart is never touched in this mode.
    public bool $buyNowMode = false;
    public ?int $buyNowProductId = null;
    public ?int $buyNowVariantId = null;
    public int $buyNowQty = 1;

    public string $paymentMethod = 'cod';
    // Delivery simulation (panel feedback items 10-11) — 'pickup' keeps the
    // existing, unmodified pick-up + OTP flow. 'delivery' is additive.
    public string $fulfillmentMethod = 'pickup';
    // Structured delivery address (TikTok-Shop-style checkout block) —
    // defaults to the buyer's own saved address in mount() below, but is
    // freely editable per order, not forced to match their profile.
    public string $deliveryPurok = '';
    public string $deliveryStreet = '';
    public string $deliveryBarangay = '';
    public string $deliveryMunicipality = '';
    public string $deliveryLandmark = '';
    // Optional map pin for the drop-off (pre-filled from the account's pin).
    public ?float $deliveryLat = null;
    public ?float $deliveryLng = null;
    public string $notes = '';
    public string $message = '';
    public string $scheduledDate = '';
    public string $scheduledSlot = '';

    /** New town → its barangay list; a barangay from another town is cleared. */
    public function updatedDeliveryMunicipality(string $value): void
    {
        if (! Locations::isBarangayOf($this->deliveryBarangay, $value)) {
            $this->deliveryBarangay = '';
        }
        $this->dispatch('sm-town-changed', town: $value);
    }

    public function mount(): void
    {
        $buyer = Auth::user();
        $this->deliveryPurok       = $buyer->purok ?? '';
        $this->deliveryStreet      = $buyer->street ?? '';
        $this->deliveryMunicipality = $buyer->municipality ?? '';
        // Older accounts typed their barangay freely; only pre-fill it when
        // it's one of the chosen town's barangays (config/locations.php).
        $this->deliveryBarangay    = Locations::isBarangayOf($buyer->barangay, $this->deliveryMunicipality) ? $buyer->barangay : '';
        $this->deliveryLandmark    = $buyer->landmark ?? '';
        $this->deliveryLat         = $buyer->latitude !== null ? (float) $buyer->latitude : null;
        $this->deliveryLng         = $buyer->longitude !== null ? (float) $buyer->longitude : null;

        if ($payload = session()->pull('buy_now')) {
            $this->buyNowMode       = true;
            $this->buyNowProductId  = $payload['product_id'];
            $this->buyNowVariantId  = $payload['variant_id'];
            $this->buyNowQty        = $payload['qty'];
            $this->selectedItemIds  = [self::BUY_NOW_ID];
            $this->step              = 'checkout';
            return;
        }

        // Default to everything selected, matching typical cart UX.
        $this->selectedItemIds = CartItem::withProduct()->where('user_id', Auth::id())->pluck('id')->all();
    }

    /**
     * The items this page is working with — real CartItem rows for a normal
     * checkout, or one unsaved, in-memory CartItem for Buy Now (never
     * written to cart_items, so the buyer's saved cart stays untouched).
     */
    private function resolveItems(): \Illuminate\Support\Collection
    {
        if ($this->buyNowMode) {
            $item = new CartItem([
                'user_id'    => Auth::id(),
                'product_id' => $this->buyNowProductId,
                'variant_id' => $this->buyNowVariantId,
                'qty'        => $this->buyNowQty,
            ]);
            $item->id = self::BUY_NOW_ID;
            $item->setRelation('product', Product::with(['seller.user', 'category', 'images'])->find($this->buyNowProductId));
            $item->setRelation('variant', $this->buyNowVariantId ? ProductVariant::find($this->buyNowVariantId) : null);

            return $item->product ? collect([$item]) : collect();
        }

        return CartItem::with(['product.seller.user', 'product.category', 'product.images', 'variant'])
            ->withProduct()
            ->where('user_id', Auth::id())
            ->get();
    }

    public function updateQty(int $itemId, int $qty): void
    {
        if ($qty < 1) {
            CartItem::where('id', $itemId)->where('user_id', Auth::id())->delete();
            $this->selectedItemIds = array_values(array_diff($this->selectedItemIds, [$itemId]));
            $this->dispatch('cart-updated');
            return;
        }

        $item = CartItem::with(['product', 'variant'])->withProduct()->where('id', $itemId)->where('user_id', Auth::id())->first();
        if (! $item) {
            return;
        }

        // Don't let the stepper go below the seller's stated minimum order,
        // or above what's actually in stock — previously uncapped, so a
        // buyer could set any quantity here and only find out it didn't fit
        // once they hit "Place Order" (BuyerCart::checkout()'s stock lock).
        $minOrder = $item->product->min_order ?? 1;
        $stock = $item->variant?->stock ?? $item->product->stock;
        $item->update(['qty' => min(max($qty, $minOrder), max($minOrder, $stock))]);
        $this->dispatch('cart-updated');
    }

    public function remove(int $itemId): void
    {
        CartItem::where('id', $itemId)->where('user_id', Auth::id())->delete();
        $this->selectedItemIds = array_values(array_diff($this->selectedItemIds, [$itemId]));
        $this->dispatch('cart-updated');
    }

    /** Check/uncheck every item belonging to one seller. */
    public function toggleSeller(array $sellerItemIds): void
    {
        $allSelected = empty(array_diff($sellerItemIds, $this->selectedItemIds));

        $this->selectedItemIds = $allSelected
            ? array_values(array_diff($this->selectedItemIds, $sellerItemIds))
            : array_values(array_unique([...$this->selectedItemIds, ...$sellerItemIds]));
    }

    /** The global "All" checkbox in the sticky bar. */
    public function toggleAll(): void
    {
        $allIds = CartItem::withProduct()->where('user_id', Auth::id())->pluck('id')->all();
        $allSelected = empty(array_diff($allIds, $this->selectedItemIds));

        $this->selectedItemIds = $allSelected ? [] : $allIds;
    }

    public function proceedToCheckout(): void
    {
        if (empty($this->selectedItemIds)) {
            $this->message = __('buyer.select_at_least_one_item');
            return;
        }
        $this->message = '';
        $this->step = 'checkout';
    }

    public function backToCart(): void
    {
        // Buy Now has no real cart selection to go back to — send them shopping instead.
        if ($this->buyNowMode) {
            $this->redirect(route('catalog'));
            return;
        }
        $this->step = 'cart';
        $this->message = '';
    }

    public function checkout(): void
    {
        // The /cart route already bounces non-buyers (role:buyer + not_rider),
        // but Livewire actions post to /livewire/update, not the page route.
        if (! Auth::user()->canShop()) {
            $this->message = Auth::user()->cannotShopMessage();
            return;
        }

        $items = $this->buyNowMode
            ? $this->resolveItems()
            : CartItem::with(['product.seller', 'variant'])
                ->withProduct()
                ->where('user_id', Auth::id())
                ->whereIn('id', $this->selectedItemIds)
                ->get();

        if ($items->isEmpty()) {
            $this->message = __('buyer.select_at_least_one_item');
            $this->step = 'cart';
            return;
        }

        $composedDeliveryAddress = null;
        if ($this->fulfillmentMethod === 'delivery') {
            if (trim($this->deliveryPurok) === '' || trim($this->deliveryBarangay) === '' || trim($this->deliveryMunicipality) === '') {
                $this->message = __('buyer.fill_delivery_fields');
                return;
            }

            if (! Locations::isBarangayOf($this->deliveryBarangay, $this->deliveryMunicipality)) {
                $this->message = __('location.barangay_invalid', ['municipality' => $this->deliveryMunicipality]);
                return;
            }

            $composedDeliveryAddress = \App\Support\AddressFormatter::compose(
                $this->deliveryPurok, $this->deliveryStreet, $this->deliveryBarangay,
                $this->deliveryMunicipality, $this->deliveryLandmark
            );
        }
        // Pickup needs no location choice: each order is collected at its
        // seller's own location (Seller::pickupAddress()), shown at checkout.

        if (! in_array($this->paymentMethod, ['cod', 'gcash', 'bank_transfer'], true)) {
            $this->message = __('buyer.select_payment_method_required');
            return;
        }

        // A pin outside the service area (or half a pin) is dropped, never saved.
        $pinValid = $this->deliveryLat !== null && $this->deliveryLng !== null
            && $this->deliveryLat >= 8.5 && $this->deliveryLat <= 10.5
            && $this->deliveryLng >= 125.5 && $this->deliveryLng <= 126.6;
        $pin = ['lat' => $pinValid ? $this->deliveryLat : null, 'lng' => $pinValid ? $this->deliveryLng : null];

        try {
            $orders = DB::transaction(function () use ($items, $composedDeliveryAddress, $pin) {
                // Guard stock under concurrency — lock rows before checking
                foreach ($items as $item) {
                    // A listing hidden since it was added to the cart (seller
                    // suspended, listing rejected…) can't be bought.
                    if (! $item->product->isListed()) {
                        throw new \RuntimeException(__('account.product_unavailable', ['product' => $item->product->localized_name]));
                    }

                    if ($item->variant_id) {
                        $stock = ProductVariant::lockForUpdate()->find($item->variant_id)?->stock ?? 0;
                    } else {
                        $stock = Product::lockForUpdate()->find($item->product_id)?->stock ?? 0;
                    }

                    if ($stock < $item->qty) {
                        throw new \RuntimeException(__('buyer.insufficient_stock', ['product' => $item->product->name_en, 'stock' => $stock]));
                    }
                }

                $scheduledAt = null;
                if ($this->fulfillmentMethod === 'pickup' && $this->scheduledDate && $this->scheduledSlot) {
                    $scheduledAt = Carbon::parse("{$this->scheduledDate} {$this->scheduledSlot}");
                }

                // One order per seller — the buyer may have selected items
                // from several shops in a single checkout.
                $bySeller = $items->groupBy(fn ($i) => $i->product->seller_id);
                $createdOrders = collect();

                foreach ($bySeller as $sellerId => $sellerItems) {
                    $subtotal = $sellerItems->sum(fn ($i) => $i->effectivePrice() * $i->qty);

                    $deliveryFee = $this->fulfillmentMethod === 'delivery'
                        ? DeliveryFeeCalculator::estimate($sellerItems->first()->product->seller->municipality, $this->deliveryMunicipality)
                        : 0.0;

                    $order = Order::create([
                        'buyer_id'            => Auth::id(),
                        'pickup_point_id'     => null,
                        'payment_method'      => $this->paymentMethod,
                        'notes'               => $this->notes,
                        'scheduled_pickup_at' => $scheduledAt,
                        'subtotal'            => $subtotal,
                        'delivery_fee'        => $deliveryFee,
                        'total'               => $subtotal + $deliveryFee,
                        'fulfillment_method'  => $this->fulfillmentMethod,
                        'delivery_address'    => $this->fulfillmentMethod === 'delivery' ? $composedDeliveryAddress : null,
                        'delivery_latitude'   => $this->fulfillmentMethod === 'delivery' ? $pin['lat'] : null,
                        'delivery_longitude'  => $this->fulfillmentMethod === 'delivery' ? $pin['lng'] : null,
                    ]);

                    foreach ($sellerItems as $item) {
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

                    $createdOrders->push($order);
                }

                // Link sub-orders together when the checkout spans multiple sellers
                if ($createdOrders->count() > 1) {
                    $rootId = $createdOrders->first()->id;
                    Order::whereIn('id', $createdOrders->pluck('id'))
                        ->update(['is_group_order' => true, 'group_order_id' => $rootId]);
                }

                // Remove exactly the cart rows that were just purchased — items the
                // buyer left unselected stay in the cart. Inside the transaction, so
                // a failed checkout (e.g. out of stock) leaves the cart untouched.
                // GCash orders clear here too: the pending order already holds the
                // items and can be paid again from Order Details. Buy Now never
                // wrote to cart_items, so there's nothing to remove for it.
                if (! $this->buyNowMode) {
                    CartItem::where('user_id', Auth::id())
                        ->whereIn('id', $items->pluck('id'))
                        ->delete();
                }

                return $createdOrders;
            });
        } catch (\RuntimeException $e) {
            $this->message = $e->getMessage();
            return;
        } catch (\Throwable $e) {
            // Never a 500 page at checkout: log the real error (Admin → Error
            // Logs / host logs) and tell the buyer. The transaction rolled back,
            // so no order was created and the cart is untouched.
            report($e);
            $this->message = __('buyer.checkout_failed');
            return;
        }

        $rootOrder = $orders->first();

        $this->selectedItemIds = [];
        $this->dispatch('cart-updated'); // refresh CartBadge right away

        // Online payments go straight to the PayMongo checkout page (one payment covers the whole group).
        // Their "new order" texts go out once the payment succeeds (PaymentController), not now.
        if ($this->paymentMethod === 'gcash') {
            $this->redirect(route('buyer.pay', $rootOrder));
            return;
        }

        // The order is already saved — a notification problem must not turn
        // that into an error page.
        try {
            app(\App\Services\OrderNotifier::class)->orderPlaced($orders);
        } catch (\Throwable $e) {
            report($e);
        }

        $message = $orders->count() > 1
            ? __('buyer.orders_placed_multi', ['count' => $orders->count()])
            : __('buyer.order_placed_single', ['order' => $rootOrder->order_number]);

        session()->flash('status', $message);
        $this->redirect(route('buyer.order-detail', $rootOrder));
    }

    public function render()
    {
        $items = $this->resolveItems();

        $selectedItems = $this->buyNowMode ? $items : $items->whereIn('id', $this->selectedItemIds);
        $total = $selectedItems->sum(fn ($i) => $i->effectivePrice() * $i->qty);

        // Group ALL cart items by seller for the selectable cart view
        $itemsBySeller = $items->groupBy(fn ($i) => $i->product->seller_id)
            ->map(function ($group) {
                $ids = $group->pluck('id')->all();
                $selectedCount = count(array_intersect($ids, $this->selectedItemIds));

                return [
                    'seller'        => $group->first()->product->seller,
                    'items'         => $group,
                    'itemIds'       => $ids,
                    'allSelected'   => $selectedCount === count($ids),
                    'someSelected'  => $selectedCount > 0 && $selectedCount < count($ids),
                ];
            });

        $allItemIds = $items->pluck('id')->all();
        $allSelected = count($this->selectedItemIds) > 0 && empty(array_diff($allItemIds, $this->selectedItemIds));
        $someSelected = count($this->selectedItemIds) > 0 && ! $allSelected;

        // Only used once we've moved to the checkout step
        $checkoutItemsBySeller = $selectedItems->groupBy(fn ($i) => $i->product->seller_id)
            ->map(fn ($group) => [
                'seller' => $group->first()->product->seller,
                'items'  => $group,
                'total'  => $group->sum(fn ($i) => $i->effectivePrice() * $i->qty),
            ]);

        // Estimated only — the real, persisted fee is computed the same way
        // inside checkout() once the order actually exists. Always 0 for
        // pickup, which has no delivery leg to estimate.
        $estimatedDeliveryFee = $this->fulfillmentMethod === 'delivery'
            ? $checkoutItemsBySeller->sum(fn ($group) => DeliveryFeeCalculator::estimate($group['seller']->municipality, $this->deliveryMunicipality))
            : 0.0;
        $grandTotal = $total + $estimatedDeliveryFee;

        return view('livewire.buyer-cart', compact(
            'items', 'total',
            'itemsBySeller', 'allSelected', 'someSelected', 'checkoutItemsBySeller',
            'estimatedDeliveryFee', 'grandTotal'
        ));
    }
}
