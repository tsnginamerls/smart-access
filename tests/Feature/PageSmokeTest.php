<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\Seller;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Opens every page as each kind of visitor (guest, buyer, seller, admin,
 * rider) in both languages, with orders in every stage on file, and fails on
 * a server error or a raw translation key (e.g. "seller.save_button") leaking
 * into the page — the two ways a page silently breaks after a refactor.
 */
class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $buyer;
    private User $sellerUser;
    private User $rider;
    private Product $product;
    /** @var array<string, Order> */
    private array $orders = [];
    private Conversation $conversation;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->seed([CategorySeeder::class, UserSeeder::class, ProductSeeder::class]);

        $this->admin = User::where('role', 'admin')->firstOrFail();
        $this->buyer = User::where('email', 'buyer@smartmarket.ph')->firstOrFail();
        $this->sellerUser = User::where('email', 'seller@smartmarket.ph')->firstOrFail();
        $seller = $this->sellerUser->seller;
        $this->product = Product::where('seller_id', $seller->id)->firstOrFail();

        $this->rider = User::factory()->create(['role' => 'buyer', 'municipality' => 'Cantilan']);
        $this->rider->forceFill([
            'is_rider' => true, 'id_verification_status' => 'verified',
            'rider_guidelines_accepted_at' => now(), 'rider_status' => 'available',
        ])->save();

        $stages = [
            'pending' => ['status' => 'pending'],
            'confirmed' => ['status' => 'confirmed', 'seller_confirmed_at' => now()],
            'ready_pickup' => ['status' => 'ready', 'seller_confirmed_at' => now()],
            'gcash_unpaid' => ['status' => 'pending', 'payment_method' => 'gcash', 'payment_status' => 'unpaid'],
            'delivery_assigned' => [
                'status' => 'ready', 'fulfillment_method' => 'delivery', 'delivery_status' => 'assigned',
                'rider_id' => $this->rider->id, 'delivery_address' => 'Purok 1, Magosilom, Cantilan',
                'delivery_fee' => 30, 'seller_confirmed_at' => now(), 'assigned_at' => now(),
            ],
            'delivery_waiting' => [
                'status' => 'ready', 'fulfillment_method' => 'delivery', 'delivery_address' => 'Purok 2, Lininti-an, Cantilan',
                'delivery_fee' => 30, 'seller_confirmed_at' => now(),
            ],
            'completed' => ['status' => 'completed', 'seller_confirmed_at' => now()->subDay(), 'completed_at' => now()],
            'delivered' => [
                'status' => 'completed', 'fulfillment_method' => 'delivery', 'delivery_status' => 'delivered',
                'rider_id' => $this->rider->id, 'delivery_address' => 'Purok 3, Pag-antayan, Cantilan', 'delivery_fee' => 30,
                'seller_confirmed_at' => now()->subDays(2), 'assigned_at' => now()->subDays(2), 'picked_up_at' => now()->subDays(2),
                'out_for_delivery_at' => now()->subDay(), 'delivered_at' => now()->subDay(), 'completed_at' => now()->subDay(),
            ],
            'cancelled' => ['status' => 'cancelled'],
        ];

        foreach ($stages as $key => $attrs) {
            $order = Order::create(array_merge([
                'buyer_id' => $this->buyer->id, 'payment_method' => 'cod', 'subtotal' => 200, 'total' => 200,
                'fulfillment_method' => 'pickup',
            ], $attrs));
            OrderItem::create([
                'order_id' => $order->id, 'product_id' => $this->product->id, 'seller_id' => $seller->id,
                'qty' => 2, 'unit_price' => 100, 'subtotal' => 200,
                // order_items.seller_status is only pending/confirmed/ready (PostgreSQL enforces it).
                'seller_status' => match ($attrs['status']) {
                    'pending' => 'pending', 'confirmed' => 'confirmed', default => 'ready',
                },
            ]);
            $this->orders[$key] = $order;
        }

        Review::create([
            'product_id' => $this->product->id, 'user_id' => $this->buyer->id, 'order_id' => $this->orders['completed']->id,
            'rating' => 5, 'body' => 'Lami kaayo!', 'approved' => true,
        ]);

        $this->conversation = Conversation::create([
            'buyer_id' => $this->buyer->id, 'seller_id' => $seller->id, 'product_id' => $this->product->id, 'last_message_at' => now(),
        ]);
        Message::create(['conversation_id' => $this->conversation->id, 'sender_id' => $this->buyer->id, 'body' => 'Naa pa ba?', 'type' => 'text']);
        Message::create(['conversation_id' => $this->conversation->id, 'sender_id' => $this->sellerUser->id, 'body' => 'Naa pa!', 'type' => 'text']);
    }

    public function test_every_page_opens_without_errors_or_raw_translation_keys(): void
    {
        $sellerId = $this->sellerUser->seller->id;
        $public = [
            '/', '/products', '/products?municipality=Cantilan', '/products?search=kakanin',
            "/products/{$this->product->id}", "/sellers/{$sellerId}", '/harvest-calendar', '/marketplace/map',
            '/login', '/register', '/register/seller', '/forgot-password', '/terms', '/help',
        ];

        $pages = [
            'guest' => [null, $public],
            'buyer' => [$this->buyer, array_merge($public, [
                '/dashboard', '/cart', '/orders', '/notifications', '/settings', '/messages',
                "/messages/{$this->conversation->id}",
                ...array_map(fn ($tab) => "/orders?filter={$tab}", array_keys(Order::BUYER_TABS)),
                ...array_map(fn (Order $o) => "/orders/{$o->id}", $this->orders),
            ])],
            'seller' => [$this->sellerUser, [
                '/seller/dashboard', '/seller/products', '/seller/products/create',
                "/seller/products/{$this->product->id}/edit", '/seller/orders', '/seller/notifications',
                '/seller/profile', '/seller/trends', '/seller/trends?range=12m', '/messages',
                "/messages/{$this->conversation->id}", "/products/{$this->product->id}", '/',
                // Panel revision pages
                '/seller/reviews', '/seller/reviews?range=all', '/seller/reports', '/seller/reports?type=earnings',
                '/seller/reports?type=products', '/seller/reports?type=orders&period=all', '/seller/reports/print?type=sales',
                '/seller/terms', '/help', '/seller/reports/monthly',
                '/seller/reports/monthly?month=' . now()->subMonth()->format('Y-m'),
            ]],
            'admin' => [$this->admin, [
                '/admin/dashboard', '/admin/analytics', '/admin/audit-log', '/admin/backups', '/admin/buyers',
                '/admin/disputes', '/admin/error-logs', '/admin/products', '/admin/riders', '/admin/sellers',
                '/admin/settings', '/admin/system-health', '/', "/products/{$this->product->id}",
                // Panel revision pages
                '/admin/accounts', '/admin/accounts?tab=duplicates', '/admin/accounts?tab=history',
                '/admin/reviews', '/admin/reviews?range=all', '/admin/reviews?tab=reviews', '/admin/reviews?tab=rules', '/admin/reviews?tab=nope',
                '/admin/commission', '/admin/commission?tab=rates', '/admin/terms', '/admin/commission?period=all',
                '/admin/inventory', '/admin/inventory?status=incomplete', '/admin/inventory/print',
                '/admin/reports', '/admin/reports?type=sellers&period=all', '/admin/reports?type=orders',
                '/admin/reports?type=products&period=custom&from=2020-01-01&to=2030-01-01', '/admin/reports/print?type=earnings&period=all',
                '/admin/products?listing=flagged', '/admin/products?listing=pending&stock=low', '/admin/manual',
            ]],
            'rider' => [$this->rider, ['/rider/dashboard', '/']],
        ];

        $problems = [];
        foreach (['bsy', 'en'] as $locale) {
            foreach ($pages as $who => [$user, $urls]) {
                foreach ($urls as $url) {
                    $this->flushSession();
                    $user ? $this->actingAs($user) : auth()->logout();
                    $response = $this->withSession(['locale' => $locale])->get($url);
                    $problems = array_merge($problems, $this->problemsIn($response, "{$who} {$locale} {$url}"));
                }
            }
        }

        $this->assertSame([], $problems, implode("\n", $problems));
    }

    /** @return list<string> */
    private function problemsIn(TestResponse $response, string $label): array
    {
        $status = $response->getStatusCode();
        if ($status >= 500) {
            return ["{$label}: HTTP {$status} " . mb_substr(strip_tags((string) $response->exception?->getMessage()), 0, 200)];
        }
        if ($status !== 200 || str_contains($label, '/admin/error-logs')) {
            // Redirects/forbidden have their own tests; the error-log viewer
            // shows raw log lines, which may legitimately contain keys.
            return [];
        }

        // Only visible text: drop scripts/styles and tag attributes first.
        $html = preg_replace('#<(script|style)\b.*?</\1>#si', '', (string) $response->getContent());
        $text = html_entity_decode(strip_tags($html));
        $files = implode('|', array_map(fn ($f) => basename($f, '.php'), glob(lang_path('en/*.php'))));
        preg_match_all('/\b(?:' . $files . ')\.[a-z][a-z0-9_]+\b/', $text, $m);

        return array_map(fn ($key) => "{$label}: raw translation key '{$key}'", array_values(array_unique($m[0])));
    }
}
