# Feature Implementation Guide

**Companion to:** [`panel-feedback-feature-roadmap.md`](panel-feedback-feature-roadmap.md)
**Purpose:** A build-order, low-risk implementation plan for the features listed in the roadmap — written so each feature can be added cleanly, without breaking what already works.

---

## 0. Ground Rules (read this first)

These are the conventions already established in this codebase. Following them is what keeps a new feature from introducing bugs into old ones.

1. **One feature, one branch.** Branch off `main`, build, test, then merge/PR. Never build two unrelated features on the same branch — it makes a broken migration or a bad merge much harder to isolate.
2. **Migrations are additive, never destructive.** Add nullable columns or new tables. Don't rename or drop a column another feature already depends on. If in doubt, add a new column instead of repurposing an old one.
3. **Write the test before you call it done.** Every feature below lists the minimum tests it needs. `php artisan test` must stay green — a feature that breaks an existing test is not finished, it's broken.
4. **Match the existing pattern, don't invent a new one.** This app already has working patterns for the exact kind of thing most of these features need:
   - An admin review screen with list + filter + modal + verify/reject → copy `AdminBuyers.php` / `admin-buyers.blade.php`.
   - A new user-facing setting stored per-session → copy the `SetLocale` middleware + `/locale/{locale}` route pattern used for the EN/BSY toggle.
   - Sensitive file uploads → private `local` disk + an admin-only streaming route, like `AdminDocumentController`. Never the public disk for anything personally identifying.
   - Outbound SMS → `App\Services\SmsService::send()`, already wired to Semaphore.
   - Any admin action that changes state → log it with `AuditService::log()`.
5. **Every new UI string ships with a translation.** This app defaults to Bisaya. Add the key to both `lang/en/<file>.php` and `lang/bsy/<file>.php` in the same commit as the UI — retrofitting translations later is exactly how strings get missed (see: three separate follow-up requests to translate pages that shipped English-only).
6. **New tables get a factory-friendly nullable default.** If a feature adds a column to `users`, `products`, or `orders`, make sure existing seeders/factories/tests still pass without setting it — see [`§0.1`](#01-a-note-on-order-fulfillment-model) for why this matters for the rider feature specifically.
7. **Rebuild assets if you touch JS.** `npm run build` before committing anything under `resources/js/`. Verify with a local `php artisan serve` smoke test, not just "it compiled."

### 0.1 A note on order fulfillment model

Before touching orders: **Smart Market's orders are pickup-based today**, not delivery-based. The `orders` table has `pickup_point_id` and a `status` enum of `pending → confirmed → ready → completed / cancelled` — "ready" means "ready for the buyer to pick up," not "out for delivery." There is no rider, courier, or delivery-address concept anywhere in the schema yet.

This matters because the panel's "simulate the order to rider" ask (items 10–11) is a **new, optional fulfillment path**, not a replacement for pickup. Build it as an addition (a `fulfillment_method` choice at checkout, `pickup` or `delivery`) rather than repurposing the existing `status` enum — changing that enum's meaning would silently break the seller order UI, the buyer order UI, and the SMS templates in `SellerOrderController`, all of which already branch on its exact values.

---

## 1. Build Order

Ordered by risk and dependency — each phase is independently shippable, and later phases don't block on earlier ones except where noted.

| Phase | Feature | Risk | Depends on |
|---|---|---|---|
| 1 | Text-size accessibility toggle (item 8) | Low | — |
| 2 | Recently viewed + frequently bought together (items 7, 9) | Low–Medium | — |
| 3 | Data-driven "Trending" featured products (item 9) | Low | Phase 2's view-tracking table |
| 4 | Seller reputation score + trust badges | Medium | — |
| 5 | Rider role + order-to-delivery simulation (items 10, 11) | Medium–High | — |
| 6 | Login/logout security hardening (item 6) | Medium | — |
| 7 | Lightweight dispute/report flow | Medium | Phase 5 recommended first (disputes often relate to delivery) |

Start with Phase 1 and 2 — they're the fastest wins with the least chance of regressions, and they build confidence in the pattern before tackling the riskier Phase 5.

---

## 2. Phase 1 — Text-Size Accessibility Toggle

**Goal:** Let older users bump up text size platform-wide, addressing item 8 directly.

**Data model:** None — this is a session preference, exactly like the locale toggle.

**Backend:**
- New middleware `App\Http\Middleware\SetTextSize`, modeled on `SetLocale`: reads `session('text_size', 'normal')`, shares it with views via `View::share('textSize', ...)` or a Blade `@once` helper.
- New `TextSizeController::switch(string $size)` — validate `in:normal,large`, store in session, redirect back. Same shape as `LocaleController`.
- Register the route next to `/locale/{locale}`: `Route::get('/text-size/{size}', ...)`.

**Frontend:**
- Add a toggle next to the EN/BSY switcher in the navbar (desktop pill + mobile menu), same visual treatment.
- In `app.blade.php`'s `<body>` tag, add a conditional class: `class="{{ $textSize === 'large' ? 'text-size-large' : '' }}"`.
- In `resources/css/app.css`, add a `.text-size-large` scope that bumps base font size (e.g., `1.125rem` instead of `1rem`) and increases line-height slightly. Prefer scaling via a CSS custom property (`--base-font-size`) referenced by Tailwind's `text-*` utilities where feasible, so it doesn't require rewriting every template.

**i18n:** Two new keys in `lang/en/nav.php` / `lang/bsy/nav.php`: `text_size_normal`, `text_size_large`.

**Tests:**
- Feature test: hitting `/text-size/large` sets the session value and redirects back.
- Feature test: a page rendered after switching contains the `text-size-large` class.

**Rollout:** No migration, no data risk. Safe to ship straight to `main` once tested, same as the locale toggle was.

---

## 3. Phase 2 — Recently Viewed & Frequently Bought Together

**Goal:** Items 7 and 9 — recommend based on what buyers actually look at, not a static list.

**Data model:**
```php
// migration: create_product_views_table
Schema::create('product_views', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete(); // null = guest
    $table->foreignId('product_id')->constrained()->cascadeOnDelete();
    $table->string('session_id')->nullable(); // fallback identity for guests
    $table->timestamp('viewed_at');
});
$table->index(['user_id', 'viewed_at']);
```
Keep this table lean and append-only — no `updated_at`, no soft deletes. It will grow quickly; a scheduled command to prune rows older than ~90 days is worth adding once it's live (`php artisan make:command PruneOldProductViews`, scheduled monthly like `impact:aggregate` used to be).

**Backend:**
- In `ProductDetail.php` (Livewire) and the API `ProductController::show()`, insert a `ProductView` row on each view — guard against double-counting rapid repeat views from the same user within a short window (e.g., skip if the same user viewed the same product in the last 10 minutes).
- New query helpers on `Product`: `scopeRecentlyViewedBy($query, $userId)` and a static `frequentlyBoughtWith(Product $product)` that queries `order_items` for products co-occurring in the same `order_id`, grouped and ordered by count, limited to 4–6.

**Frontend:**
- "Recently Viewed" rail on the homepage (buyers only, hidden for guests with no history) — same card partial used in `product-grid.blade.php`, reused rather than rebuilt.
- "Frequently Bought Together" block on the product detail page, near the existing recommendations section in `product-detail.blade.php`.

**i18n:** New keys in `lang/en/home.php` / `bsy`: `recently_viewed`, `frequently_bought_together`.

**Tests:**
- A product view is recorded when a buyer visits a product page.
- Recently-viewed query returns products in most-recent-first order, deduplicated.
- Frequently-bought-together returns products that share at least one completed order, excluding the product itself.

**Rollout risk:** Low. New table, no changes to existing ones. The only care point is the "insert on every view" — make sure it's a cheap, indexed write that doesn't slow down the product page (fire-and-forget via a `dispatch(fn () => ...)` `afterResponse` or queue it if traffic ever becomes a concern; for this app's scale, a plain synchronous insert is fine).

---

## 4. Phase 3 — Data-Driven "Trending" Products

**Goal:** The more literal reading of item 9 — replace/augment the admin-toggled `featured` flag with something computed from real activity.

**Data model:** None new — this reads from `product_views` (Phase 2) and `order_items`, both of which already exist by this point.

**Backend:**
- A `Product::scopeTrending($query, int $days = 7)` that ranks by a weighted score (e.g., `views * 1 + orders * 5`) over a rolling window. Cache the result for a short TTL (e.g., 15 minutes) with `Cache::remember()` — this query touches two tables and shouldn't run on every homepage load.

**Frontend:**
- Keep the existing admin-curated "Featured Products" section as-is (admins may want manual control for promotions). Add a **second**, separate "Trending Now" section below it, clearly data-driven.
- Don't remove the `featured` boolean or the admin toggle in `AdminProducts.php` — this is additive, not a replacement, so nothing else that reads `featured` breaks.

**i18n:** `trending_now`, `trending_subtitle` in `lang/en/home.php` / `bsy`.

**Tests:**
- Trending scope returns products ordered by the weighted score, respecting the day window.
- Cache is actually hit on a second call within the TTL (assert the query count doesn't double).

**Rollout risk:** Low — purely additive read-side feature.

---

## 5. Phase 4 — Seller Reputation & Trust Badges

**Goal:** Extend trust signals beyond per-product reviews, per the trust-and-safety research in the roadmap.

**Data model:** None new required for a first pass — `Seller` already has `growthScore()`. Add a `Seller::trustScore()` accessor computed from: `lgu_verified`, the owning user's `id_verification_status`, completed-order count, and average rating across all their products.

**Backend:**
- `Seller::trustScore(): int` — keep the formula simple and documented inline (this will get questions at defense; a simple weighted sum is easier to explain than a black-box score).

**Frontend:**
- Badge row on the seller profile page (`sellers/profile.blade.php`) and on seller cards in the marketplace map / product listings: "LGU-Verified", "ID-Verified", "X+ Orders Completed" — only show a badge when its condition is true, never show an empty/zero state badge.

**i18n:** Badge labels in `lang/en/nav.php` or a new `lang/*/trust.php`.

**Tests:**
- Trust score reflects each contributing factor (verified vs. not, order count thresholds).
- Badges render conditionally — a seller with `lgu_verified = false` never shows the LGU badge.

**Rollout risk:** Low. Read-only, no schema change.

---

## 6. Phase 5 — Rider Role & Order-to-Delivery Simulation (Items 10–11)

**This is the largest phase — read [§0.1](#01-a-note-on-order-fulfillment-model) again before starting.**

**Data model:**
```php
// migration: add fulfillment_method + delivery fields to orders
Schema::table('orders', function (Blueprint $table) {
    $table->string('fulfillment_method')->default('pickup')->after('pickup_point_id'); // pickup | delivery
    $table->string('delivery_status')->nullable()->after('status'); // assigned | picked_up | out_for_delivery | delivered
    $table->foreignId('rider_id')->nullable()->after('delivery_status')->constrained('users')->nullOnDelete();
    $table->string('delivery_address')->nullable();
});

// migration: add 'rider' to the users.role enum (or, safer: keep role as-is
// and add a boolean users.is_rider — see note below)
```
> **Safer alternative to touching the `role` enum:** `users.role` is already a hard-coded `enum('buyer','seller','admin')` referenced throughout the app's `role:` middleware, `isBuyer()/isSeller()/isAdmin()` helpers, and registration forms. Adding `'rider'` to that enum means auditing every place that assumes only three roles exist. **Prefer adding `is_rider` (boolean) to `users` instead**, alongside the existing role — a rider can simply be a buyer-role account with `is_rider = true`, sidestepping a much larger blast radius. Only widen the `role` enum itself if the defense specifically requires "Rider" as a first-class role distinct from buyer/seller.

**Backend:**
- `RiderMiddleware` or reuse `RoleMiddleware`-style check against `is_rider`.
- `SellerOrderController` (or a new `RiderOrderController`) gets an `advanceDelivery(Order $order)` action that steps `delivery_status` forward one stage at a time — mirrors the existing `updateStatus()` pattern in `SellerOrderController.php:26`.
- SMS notification per stage transition, reusing `SmsService`, in the same style as the existing `confirmed`/`ready` messages in `SellerOrderController.php:50-51`.
- Log every transition with `AuditService::log('order.delivery_status_changed', ...)`.

**Frontend:**
- A minimal rider dashboard: list of orders assigned to them, one button to advance to the next stage. Keep it as simple as `AdminSellers`' verify/reject buttons — this doesn't need real-time GPS to satisfy "simulate."
- A buyer-facing tracking section on `buyer.order-detail`, showing the current `delivery_status` as a simple stepper (four dots/stages), only rendered when `fulfillment_method === 'delivery'`.

**i18n:** New `lang/*/delivery.php` — stage labels, buyer-facing tracking copy.

**Tests:**
- An order with `fulfillment_method = delivery` can be advanced stage-by-stage and rejects skipping stages out of order.
- A `pickup` order never shows the delivery tracker.
- SMS is sent (mock `SmsService`) on each stage transition.
- A non-rider user cannot call the advance-stage action (403).

**Rollout risk:** Medium–high — this is the only phase that touches the `orders` table, which many existing features already read. Mitigate by:
- Making every new column nullable with safe defaults, so every existing order row and every existing test that creates an `Order::create([...])` without these fields keeps working unchanged.
- Running the **full** existing test suite (not just new tests) before merging — `CheckoutFlowTest`, `GroupOrderPaymentTest`, `BuyNowTest`, `CartSelectionTest`, and `SellerDashboardTest` all construct/read orders and are the ones most likely to catch a regression here.

---

## 7. Phase 6 — Login/Logout Security Hardening (Item 6)

**Goal:** Go beyond what's already in place (rate limiting, session regeneration on login, full invalidation + token rotation on logout — see `WebAuthController::loginPost`/`logout`).

**Data model:**
```php
Schema::create('login_events', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->string('ip_address', 45)->nullable();
    $table->string('user_agent', 300)->nullable();
    $table->boolean('successful');
    $table->timestamp('created_at');
});
```

**Backend:**
- Log every login attempt (success and failure) to `login_events` from `WebAuthController::loginPost` — this is separate from `AuditService`, which already logs successful logins but not failed attempts or device/IP detail.
- "New device" detection: if a login succeeds from an IP/user-agent combination not seen for that user in the last N `login_events`, fire an SMS via `SmsService` ("New sign-in to your Smart Market account from a new device").
- An "Active sessions" panel is a bigger lift (requires switching off the current cookie-only session driver in production, per `docker/start.sh`'s `SESSION_DRIVER=cookie` override for Render's ephemeral filesystem) — **flag this as a known constraint** rather than attempting it: a durable multi-session store needs a persistent session driver (database/redis with real disk), which the current Render free-tier deployment deliberately avoids. Worth noting in the defense as a "requires infrastructure upgrade" item rather than a code gap.

**Frontend:**
- A simple "Recent sign-in activity" list on a new buyer/seller account-settings page, reading from `login_events`.

**i18n:** New keys for the new-device SMS copy and the activity list labels.

**Tests:**
- A failed login is recorded in `login_events` with `successful = false`.
- A successful login from a known device does not trigger the SMS alert; one from an unseen IP/UA does.

**Rollout risk:** Medium. No changes to existing auth logic — this is additive logging plus one new notification path. The main risk is over-notifying (false positives on "new device" for users on shared/rotating mobile IPs) — start the "unseen IP" window generously (e.g., last 20 events, not last 1) to avoid alert fatigue.

---

## 8. Phase 7 — Lightweight Dispute / Report Flow

**Goal:** Close the last piece of the trust-and-safety list from the roadmap.

**Data model:**
```php
Schema::create('order_disputes', function (Blueprint $table) {
    $table->id();
    $table->foreignId('order_id')->constrained()->cascadeOnDelete();
    $table->foreignId('raised_by')->constrained('users')->cascadeOnDelete();
    $table->string('reason', 500);
    $table->string('status')->default('open'); // open | resolved | dismissed
    $table->string('resolution_note', 500)->nullable();
    $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamp('resolved_at')->nullable();
    $table->timestamps();
});
```

**Backend:** A `DisputeController` for buyers to file one against a completed/cancelled order, plus an `AdminDisputes` Livewire screen — copy the `AdminBuyers` list+filter+modal pattern exactly (open/resolved/dismissed tabs instead of pending/verified/rejected).

**Frontend:** "Report an issue" button on `buyer.order-detail` for eligible order states; a new sidebar entry across all 8 admin pages, same as when `Buyers` was added (§ nav array update pattern).

**i18n:** `lang/*/disputes.php`.

**Tests:** A buyer can file one dispute per order (not duplicates); admin can resolve/dismiss; only the buyer who placed the order can file against it (authorization check, same shape as the existing order-ownership checks in `OrderController`).

**Rollout risk:** Low — fully new table, no existing code paths touched.

---

## 9. Master Pre-Merge Checklist

Copy this into each feature's PR description before merging:

- [ ] Migration is additive (new table, or nullable/defaulted column) — nothing existing had to change shape
- [ ] `php artisan test` passes in full, not just the new feature's tests
- [ ] Every new user-facing string has both an `lang/en/*.php` and `lang/bsy/*.php` entry
- [ ] Any new file upload goes to the private `local` disk if it's personally identifying, `public` disk otherwise
- [ ] Any new admin action is wrapped in `AuditService::log(...)`
- [ ] `npm run build` run and committed if any JS/CSS changed
- [ ] Smoke-tested locally via `php artisan serve` in both EN and BSY, not just verified via automated tests
- [ ] New nav links added consistently everywhere they need to appear (all 8 admin sidebar pages, or the shared navbar's desktop + mobile + footer, as applicable)
