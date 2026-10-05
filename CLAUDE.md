# Smart Market — CLAUDE.md

Capstone e-commerce system for smallholder entrepreneurs in Carcanmadcarlan, Surigao del Sur, Philippines.

## Tech Stack
- **Framework:** Laravel 13 (PHP 8.4) — all Laravel 11+ features apply
- **Auth:** Laravel Sanctum (token API) + web session, role middleware (`buyer` / `seller` / `admin`)
- **Frontend:** Blade + Livewire 4 + Alpine.js 3 + Tailwind CSS 4 (via `@tailwindcss/vite`)
- **DB:** PostgreSQL (local dev) — migrations are also MySQL-compatible
- **Payments:** Paymongo API (GCash, sandbox key in `.env`)
- **SMS:** Semaphore Philippines API (`SEMAPHORE_API_KEY` in `.env`)
- **QR:** `simplesoftwareio/simple-qrcode`
- **PWA:** `silviolleite/laravelpwa` + custom service worker at `public/serviceworker.js`

## Running the App
```bash
# Start dev server (requires Herd or `php artisan serve`)
npm run dev          # Vite asset pipeline
php artisan serve    # Laravel server (or use Herd)

# Database (first time)
# 1. Create the 'smart_market' database in PostgreSQL
# 2. Set DB_PASSWORD in .env
php artisan migrate
php artisan db:seed
php artisan storage:link
```

## Environment Variables to Fill In
| Key | Purpose |
|---|---|
| `DB_PASSWORD` | PostgreSQL password for user `markn` |
| `SEMAPHORE_API_KEY` | SMS gateway (Philippines) |
| `MAIL_MAILER` / `RESEND_API_KEY` / `MAIL_FROM_ADDRESS` | Production sends email through **Resend's HTTPS API** (`MAIL_MAILER=resend`, key from resend.com → API Keys) because **Render's free plan blocks outbound SMTP ports 25/465/587** (since 2025-09-26) — SMTP/Gmail can never send from Render. `MAIL_FROM_ADDRESS` = `onboarding@resend.dev` until a domain is verified in Resend (then e.g. `no-reply@smartmarketph.online`); with `onboarding@resend.dev`, Resend only delivers to the Resend account's own email. Locally, SMTP (`MAIL_MAILER=smtp`, Gmail App Password) still works. Powers admin 2FA emails and the email-channel forgot-password code |
| `ADMIN_2FA_EMAIL` | Real inbox that receives admin login (2FA) codes — overrides the admin account's own email (`AdminTwoFactorService::deliveryAddress()`), since the seeded `admin@smartmarket.ph` isn't a real inbox and there's no UI to change it. Set only in the Render dashboard |
| `ADMIN_RECOVERY_CODE` | Emergency admin sign-in code (min. 12 chars), accepted on the 2FA page instead of the emailed code; each use is audit-logged (`auth.2fa_recovery_code`). Set only in the Render dashboard |
| `RIDER_DELIVERY_FEE` | Optional — flat amount per delivery shown in the rider dashboard's "Est. Earnings" stat (display-only, no real payout system); defaults to 50 if unset |
| `DELIVERY_FEE_LOCAL` / `DELIVERY_FEE_CROSS_TOWN` | Optional — flat delivery fee charged to the buyer on delivery orders (`App\Support\DeliveryFeeCalculator`); defaults to 30/60 if unset |
| `PAYMONGO_SECRET_KEY` | Paymongo sandbox secret |
| `PAYMONGO_PUBLIC_KEY` | Paymongo sandbox public key |
| `PAYMONGO_WEBHOOK_SECRET` | Paymongo webhook signing secret |
| `R2_ACCESS_KEY_ID` / `R2_SECRET_ACCESS_KEY` / `R2_BUCKET` / `R2_PRIVATE_BUCKET` / `R2_ENDPOINT` / `R2_URL` | Cloudflare R2 credentials — production file storage only, not needed locally |
| `CRON_SECRET` | Shared secret for `POST /api/cron/run-scheduler` — production only, not needed locally (`php artisan schedule:work` covers local dev) |
| `ALERT_ADMIN_PHONE` / `ALERT_ADMIN_EMAIL` | Optional — where `r2:check-usage` sends its free-tier alert; falls back to the seeded admin account if unset |

## Demo Credentials (after seeding)
| Role | Email | Password |
|---|---|---|
| Admin | admin@smartmarket.ph | password |
| Seller | seller@smartmarket.ph | password |
| Buyer | buyer@smartmarket.ph | password |

> These seeded passwords predate the password-complexity rule below and are
> grandfathered in (login only checks the stored hash, never re-validates
> complexity) — they still work for local dev/demo login as-is.

## Key File Locations
| Area | Path |
|---|---|
| API routes | `routes/api.php` |
| Web routes | `routes/web.php` |
| Role middleware | `app/Http/Middleware/RoleMiddleware.php` |
| SMS service | `app/Services/SmsService.php` |
| OTP service | `app/Services/OtpService.php` |
| Admin document viewer (private ID uploads) | `app/Http/Controllers/Admin/AdminDocumentController.php` |
| Rider dashboard (delivery simulation) | `app/Livewire/RiderDashboard.php`, `app/Http/Middleware/RiderMiddleware.php` |
| Livewire components | `app/Livewire/` |
| Blade views | `resources/views/` |
| Blade layouts | `resources/views/components/layouts/` |
| PWA manifest | `public/manifest.json` |
| Service worker | `public/serviceworker.js` |

## Architecture Notes
- **Three layouts:** `app` (public), `guest` (auth forms), `dashboard` (seller/admin panels)
- **API + web dual mode:** Sanctum protects API; web routes use standard `auth` middleware
- **Livewire components** handle real-time product grid, seller dashboard, and admin seller verification
- **Alpine.js** drives client-side UI state (form toggles, dropdowns); login/register are plain server-rendered forms POSTing to `WebAuthController` (not the JSON API — `Api\AuthController` is a separate token-based surface, e.g. for a future mobile client)
- **File storage abstraction**: application code never hardcodes the `'public'`/`'local'` disk names — it uses `config('filesystems.public_disk')` / `config('filesystems.private_disk')` (blade views use the `storage_url()` helper in `app/helpers.php`, which does the same). Locally these resolve to Laravel's normal `public`/`local` disks (`.env` unset). In production (Render's free plan has no persistent disk — anything written to local storage is lost on every restart/redeploy) they resolve to two Cloudflare R2 buckets, `r2` (public: product images, avatars, QR codes, chat attachments, seller accreditation docs) and `r2_private` (government IDs, rider docs — never a public URL, only streamed back via the admin-only routes in `AdminDocumentController`), via `PUBLIC_UPLOAD_DISK=r2` / `PRIVATE_UPLOAD_DISK=r2_private` in `render.yaml`. See `config/filesystems.php`.
- **Bottom app nav** — a fixed Shopee/Lazada-style tab bar, mobile/tablet only (`lg:hidden`), built the same way for both roles that browse the storefront day-to-day:
  - **Buyers** (`layouts.app`): Home (`buyer.dashboard`), Products (`catalog`), Notifications (`buyer.notifications`, badge = `User::unreadMessageCount()`), My Profile (`buyer.settings` — a profile hub: header with avatar/ID status, order-status shortcuts that deep-link to `buyer.orders?filter=…` via `BuyerOrders`' URL-bound `#[Url] $filter`, quick links to Messages/Cart/Harvest Calendar/Seller Map, the Settings cards below, and Logout). The top-nav's avatar dropdown is `hidden lg:block` specifically for buyers (still shown for every other role, and for buyers on desktop, where there's no bottom nav to cover it) — its former content is reachable through the bottom nav's Home tab and the top-nav's still-visible Messages icon instead of a dedicated profile page. `<main>` gets extra `pb-20` padding on mobile/tablet to clear the bar; `BuyerCart`'s sticky checkout bar moves from `bottom-0` to `bottom-16` (its own internal `pb-24` grew to `pb-40` to match).
  - **Sellers** (`layouts.dashboard`, which also serves admins/riders — the bar itself is gated `@if($authUser->isSeller())`): Home (`seller.dashboard`), Products (`seller.products`), Notifications (`seller.notifications`, badge = pending-order count + `User::unreadMessageCount()`), My Profile (`seller.profile` — a profile hub on phones mirroring the buyer's: header with followers/verification, order-status shortcuts deep-linking to `seller.orders?filter=…` via `SellerOrders`' URL-bound `#[Url] $filter`, quick links, the profile form, followers, Language, Logout; the hub-only blocks are `lg:hidden`). Below `lg:` the seller's top bar also matches the buyer's (logo left, Messages + ☰ right; ☰ opens the sidebar drawer) instead of the title bar admins/riders keep. `seller.notifications` is also in `x-seller.sidebar` for desktop discoverability. `<main>` gets `pb-24 lg:pb-6` (seller-only) to clear the bar.
  - Both `BuyerNotifications`/`SellerNotifications` are live, un-persisted merges of signals that already exist, not a new notifications table: unread conversations (`Conversation::unreadCountFor()`), orders needing attention (buyer side: `status = 'confirmed'`, set by `SellerOrderFulfillmentService::propagateOrderStatus()`; seller side: `OrderItem.seller_status = 'pending'`, deduplicated by order since one checkout can span several line items from the same seller), and — sellers only — products at `stock` between 1 and 5 (mirrors the existing low-stock threshold `SellerDashboard` already warns about). All sorted together by recency.
  - The floating cart/chat buttons (buyer only) are stacked (cart above chat; 44px at `bottom-36`/`bottom-20` on phones, 56px at `bottom-40`/`bottom-24` from `sm:`) rather than side-by-side — a deliberate tradeoff: this can overlap page content on short phone screens (it did on the catalog filter fields once before), preferred anyway over the side-by-side layout overlapping the buyer dashboard's stat cards.
- **Buyer Settings** (`/settings`, the bottom nav's "My Profile" tab and the gear icon on the orders page — `buyer/settings.blade.php` wraps the cards below in the profile hub described above): `BuyerProfileForm` (mirrors the shape of `SellerProfileForm` but trimmed to what a buyer actually has — no business/location fields). Three cards: Account & Security (name/email/phone/password/avatar — avatar reuses the same `avatar` column and `config('filesystems.public_disk')` upload path set at registration in `WebAuthController`), a read-only ID Verification status card (`id_verification_status` + `id_rejection_reason` — informational only, buyers don't get a resubmission flow the way rejected sellers do via `SellerResubmitDocuments`), and a Language card (same `locale.switch` route as the nav-bar toggle, surfaced here too since a buyer already inside Settings shouldn't have to hunt for it elsewhere). Deliberately excludes anything Shopee-shaped but not applicable here — no saved address book, no stored payment methods (PayMongo/COD are chosen per-checkout, never saved), no notification-preference toggles (SMS alerts aren't opt-out), no help center/policies pages (none exist). Also renders `BuyerFollowedSellers` (the "Following" card, listing sellers the buyer follows with an unfollow action) — see Follow Sellers below.
- **Follow Sellers**: one-directional, buyer → seller only (a seller can't follow a buyer or another seller). `seller_follows` pivot table (`buyer_id`/`seller_id`, unique pair) + `SellerFollow` model; `User::followedSellers()` / `isFollowing()` and `Seller::followers()` / `followersCount()` are the two relation entry points. `FollowSellerButton` (mounted with `:seller="$seller"` on the public `sellers/profile.blade.php` page, right under the products/rating stat row) shows the live follower count to everyone and a Follow/Unfollow toggle only to authenticated buyers — sellers, admins, riders, and guests never see the button, matching the same `isBuyer()` gate `messages.start` already uses on that page. A buyer's own follows list lives on `/buyer/settings` (`BuyerFollowedSellers`, above); a seller's own followers list lives on their own `/seller/profile` page (`SellerFollowersList` — names only, buyer avatars/name, no contact info exposed).
- **Registration requires three identity uploads** (buyers and sellers), not just one: `id_document` (front), `id_document_back`, and `selfie` — all `required` in `WebAuthController` and `Api\AuthController`, all stored on the **private** disk (never the public one) via `id_document_path`/`id_document_back_path`/`selfie_path` on `users`. The selfie exists specifically so an admin can check the ID photo really belongs to the person submitting it, not a stolen/borrowed ID — there's still no automated face-match (same reasoning as the no-OCR decision below: a bad phone photo would falsely reject honest registrants more than it'd catch a real fake), so this stays a human side-by-side check, same as the ID-number-vs-photo check. Viewable only via three admin-only routes — `admin.users.id-document`, `admin.users.id-document-back`, `admin.users.selfie` (`AdminDocumentController`) — rendered together in `admin-buyers.blade.php`/`admin-sellers.blade.php`'s review modal via a shared `$docs` array (each entry: `path`/`label`/`icon`/`url`), the same pattern the seller modal already used for DTI/sanitary/barangay. New accounts start `id_verification_status = 'pending'`; admin reviews at `/admin/buyers` (buyers) or within the existing seller review modal at `/admin/sellers` (a seller's ID is confirmed/rejected together with their business docs, one action). A rejected seller's `SellerResubmitDocuments` lets them independently re-upload any of the three (front/back/selfie), same "leave blank to keep the existing one" pattern as the other accreditation docs — required only if that field has no existing path on file yet.
- **Password complexity** is set in one place — `Password::defaults()` in `AppServiceProvider::boot()` (min 8 characters, at least one letter, one number, one symbol) — and every `password`/`new_password` validation rule across the app (`WebAuthController`'s buyer/seller registration, `Api\AuthController::register()`, `PasswordResetController::reset()`, `BuyerProfileForm`/`SellerProfileForm`'s change-password fields) references `Password::default()` instead of repeating the rule. Login rules are untouched (`required|string`) — only new/changed passwords are checked against it. `auth.password_requirements_hint` is the one translated hint string shown under every one of those fields.
- **SMS alerts** fire on order creation and harvest season changes via `SmsService`
- **Forgot password** (`PasswordResetController`) works for every account type (buyer, seller, rider, admin) and accepts a phone or an email in one "identifier" field. Lookup is case-insensitive for email and accepts any stored phone format (09…, +639…, 639…). A phone gets the code by SMS (Semaphore); an email gets it through `CodeMailer` (Resend in production) — and if that email fails and the account has a phone, the **same code goes by SMS instead** (page says "sent by SMS to •••• 1234", audit-logged `auth.password_reset_sms_fallback`). The identifier being reset is kept in the session (`reset_identifier`/`reset_channel`/`reset_sms_fallback_to`, cleared on success), never a hidden form field, so a mistyped code shows an error instead of restarting the flow. Without `SEMAPHORE_API_KEY`, local dev continues (code is in `otp_codes`), but production says honestly that the SMS couldn't be sent. Both channels share the `otp_codes` table (nullable `phone`/`email`, never both set on one row). All messages are translated (`auth.reset_*`).
  > **Mail has exactly one configuration source: the environment** (`MAIL_MAILER`, `RESEND_API_KEY`, `MAIL_*` in the Render dashboard / `.env`). The old in-app SMTP form on Admin → Settings — which silently overrode the environment and kept old Brevo details active — was removed, and its `smtp_*` columns (with the saved data) were dropped from `site_settings` (`2026_10_01_000000_drop_smtp_columns_from_site_settings`). Admin → Settings now only shows a read-only Email card (server, sender, where admin codes go) plus Send Test Email.
- **Code emails** (admin 2FA, password reset) go through `App\Services\CodeMailer`, which sends via the one configured mailer and, on failure, logs the mailer, SMTP host, and the server's exact error (visible in the Render logs and Admin → Error Logs). The SMTP connection has a 20s timeout (`MAIL_TIMEOUT`) so a stuck server fails fast instead of hanging the login page.
- **Admin 2FA delivery & lockout safety**: `AdminTwoFactorService::sendCode()` emails the code first and falls back to SMS (Semaphore) when the email fails and the admin has a phone (audit-logged `auth.2fa_sms_fallback`); it returns the channel used (`CHANNEL_EMAIL`/`CHANNEL_SMS`) or `null`, and the login/resend redirects say honestly where the code went. The 2FA page has Email-code and Recovery/backup-code tabs plus a "Didn't get a code?" panel (Resend email with a 60s cooldown, "Text me (•••• 1234)" via `2fa.resend-sms`). `AdminSettings::saveTwoFactorToggle()` refuses to turn 2FA **on** unless a Send Test Email succeeded in the last 24h (`mail:test_ok_at` cache key) AND backup codes exist or `ADMIN_RECOVERY_CODE` is set; turning it off always works. `php artisan admin:2fa-disable` is the server-side emergency switch (note: Render's free plan has no shell). System Health shows an Email check (mailer, sender, last send result from `CodeMailer::lastResult()`).
- **Only buyer accounts shop** (`User::canShop()` = buyer and not a rider; `cannotShopMessage()` gives the reason). Admins, sellers and riders cannot add to cart, Buy Now, or check out — they use a separate buyer account (one account per role). Enforced in `ProductGrid::quickAdd()`, `ProductDetail::addToCart()/buyNow()`, `BuyerCart::checkout()` (Livewire actions bypass route middleware), the `/cart` web route (`role:buyer` + `not_rider`) and the cart/order API (`role:buyer` + `not_rider`); the product page shows a notice instead of the buttons and the grid hides quick-add for them. Guests still see the buttons, which send them to log in.
- **Cart after checkout**: `BuyerCart::checkout()` deletes exactly the purchased `cart_items` rows inside the checkout transaction (unselected items stay; a failed checkout leaves the cart intact; GCash clears too since the pending order holds the items) and dispatches `cart-updated`. This also makes a double-tapped Place Order unable to create a duplicate order.
- **Scroll-reveal is progressive enhancement**: CSS hides `.reveal` only under `html.js-reveal` (set by `scroll-reveal.js`), revealed elements are restored if a re-render resets their class, and anything on screen or already scrolled past is revealed (scroll + 1.5s safety passes). Livewire-rendered lists (product grid, harvest calendar) don't use `.reveal` at all — Livewire morphing used to leave cards invisible. `image-fallback.js` replaces broken images (grid cards → category-icon placeholder via `data-fallback`; small `object-cover` thumbnails → inline bag SVG), including images that failed before the bundle loaded. Service worker `smart-market-v5` only caches `res.ok` responses and refreshes images stale-while-revalidate.
- **Notification SMS are deferred**: `SmsService::sendLater()` (Laravel `defer()`) sends after the response for order/delivery/approval notifications, so pages don't wait on Semaphore; login OTP and admin 2FA codes still use synchronous `send()` for an honest delivered/failed result. Tests mocking these notification paths expect `sendLater`. Polling uses `.visible` (chat 5s, conversations/notifications/order detail 15s).
- **QR codes** generated at product creation time, stored in `public/storage/qrcodes/`
- **Multilingual** product fields: `name_en`, `name_fil`, `name_bisaya` — locale resolved via `app()->getLocale()`
- **Language (Bisaya default / English)**: chosen from the storefront's ☰ menu (and desktop header toggle) or the shared `x-language-card` on each role's Settings (buyer `/settings`, seller `/seller/profile`, admin `/admin/settings`, rider dashboard) — deliberately **not** on the login/register (guest layout) pages or in the dashboard top bar. `LocaleController::switch()` saves it to the session, a forever `locale` cookie (survives logout, which invalidates the session) and `users.locale` when logged in; `SetLocale` reads session → `users.locale` → cookie → Bisaya.
- **Text-size accessibility toggle** (Normal / Large): session-based preference, same pattern as the EN/BSY locale toggle — `SetTextSize` middleware + `TextSizeController` + `/text-size/{size}` route. Applied as a `text-size-large` class on `<html>` across all three layouts (`app`, `guest`, `dashboard`); scales root `font-size` so Tailwind's rem-based utilities grow proportionally everywhere without per-template changes. See `resources/css/app.css`.
- **Product view tracking**: every product-page visit (buyer via `user_id`, guest via `session_id`) is logged to `product_views` — see `ProductView::record()` (called from `ProductDetail::mount()` and `Api\ProductController::show()`, with a 10-minute per-identity de-dupe window). Feeds `Product::recentlyViewedFor()` (the homepage "Recently Viewed" rail, `GET /api/products/recently-viewed`) and `Product::trending()` (the homepage "Trending Now" section — a views + orders\*5 weighted score over a rolling 7-day window, cached 15 min via `Cache::remember()`). Trending is additive to the admin-toggled `featured` flag, not a replacement.
- **Seller trust score**: `Seller::trustScore()` — a documented weighted sum (LGU-verified 30pts, ID-verified 20pts, completed orders up to 30pts, average rating up to 20pts). `Seller::trustBadges()` returns which badges are actually earned (never an empty-state badge); rendered on `sellers/profile.blade.php`. Labels live in `lang/*/trust.php`. Separate from `Seller::growthScore()`, which is a seller-facing performance metric, not a buyer-facing trust signal.
- **Order confirm/mark-ready logic lives in `SellerOrderFulfillmentService`**, shared by both `SellerOrders` (the full `/seller/orders` page) and `SellerDashboard`'s pending-orders widget — they used to have independent implementations that drifted apart (the dashboard widget's copy skipped delivery-OTP generation and rider auto-assignment entirely). Both act on a whole `order_id` at once, never a single `OrderItem`, since every product a buyer bought from one seller in one checkout shares one order (`BuyerCart::checkout()`).
- **A rejected seller sees their actual rejection reason** on `/seller/pending` (not a generic "still under review" message) once `Seller::rejection_reason` is set — the same page also handles the genuinely-still-pending state, branching on `filled($seller->rejection_reason)`. That page also embeds `SellerResubmitDocuments` (a Livewire component) in the rejected state, letting the seller fix and resubmit any of their documents (government ID, DTI cert, sanitary permit, barangay clearance — each independently optional to re-upload, anything left blank keeps its existing path) **on their existing account**, sidestepping re-registration entirely (their original phone/email would otherwise still be taken). Resubmitting clears `rejection_reason` and resets `id_verification_status` back to `pending` via `forceFill()`, so the seller lands back in the normal pending state and reappears in the admin's pending-sellers views automatically — no separate admin notification needed.
- **Order-to-rider delivery simulation** (panel feedback items 10-11): a **second, optional fulfillment path** alongside the original pickup+OTP flow, which is completely untouched for `fulfillment_method = 'pickup'` orders (still the default). At checkout (`BuyerCart`) a buyer may instead choose `'delivery'` and supply a free-text `delivery_address`. Once a seller marks all their items "ready" on a delivery order, they assign a rider from a dropdown of `is_rider`-flagged accounts (`SellerOrders::assignRider()`) instead of the pickup-OTP step — riders whose `municipality` matches the seller's own are auto-suggested/sorted first (`RiderAssignmentService::findBestAvailableRider()`, shared by both `SellerOrders`' auto-assign-on-ready path and the API's `SellerOrderController`), so e.g. a Carrascal seller's order defaults to a Carrascal rider. Riders are admin-managed only (no public rider signup, no self-service application) — **a rider is a dedicated, delivery-only account** the admin creates with the "Create Rider Account" modal on `/admin/riders` (`AdminRiders::createRider()`: name, phone, optional email, temporary password, municipality, vehicle; starts ID-verified and `offline`). A rider account **cannot shop**: it logs in straight to `/rider/dashboard` (`WebAuthController::redirectByRole()`), the buyer web routes and the cart/order API routes carry the `not_rider` middleware (`NotRiderMiddleware` — web redirects to the rider dashboard, API 403s), and `ProductGrid::quickAdd()`, `ProductDetail::addToCart()/buyNow()` and `BuyerCart::checkout()` refuse riders too (Livewire actions don't pass through page-route middleware). The layouts hide buyer links/cart for riders and label them "Rider" via `User::roleLabel()`. A rider who wants to buy uses a separate buyer account; `toggleRider()` likewise refuses to turn an account that already has orders or cart items into a rider. The same page lets an admin set/edit a rider's `municipality` and blocks revoking rider access while that rider has an active (not yet delivered/failed) delivery in progress, so an order can never be left permanently stranded with no rider able to advance it. The rider dashboard is per-town: a home-town badge, today's summary, a Carrascal → Lanuza coverage strip (active deliveries per pickup town, doubling as a town filter), stage chips, a "Local"/"Cross-town" route label per order (pickup = seller's municipality, drop-off = buyer's municipality or a town named in the delivery address), and home-town pickups sorted first. The rider then advances `orders.delivery_status` one stage at a time — `assigned → picked_up → out_for_delivery → delivered` (`Order::DELIVERY_STAGES`) — from `/rider/dashboard` (`RiderDashboard` Livewire component, gated by the `rider` middleware alias checking `User::isRider()`), with an SMS per stage via `SmsService` and an `AuditService::log()` entry. Reaching `delivered` also sets the order's `status` to `completed`. The buyer sees a 4-stage tracker on `buyer.order-detail` once a rider is assigned. Each stage transition also stamps a dedicated timestamp column (`assigned_at`/`picked_up_at`/`out_for_delivery_at`/`delivered_at` — separate from the pre-existing `completed_at`, which also fires for the unrelated pickup+OTP flow) so `RiderDashboard` can compute an average delivery duration; `assigned_at` is set once on first assignment and untouched by a later `retryDelivery()`, so the average reflects an order's whole lifetime, not just its latest attempt. The rider dashboard also shows a lifetime stats strip (delivered/failed counts, success rate, avg. delivery time, and a flat-rate "Est. Earnings" figure — display-only, no real payout system), a per-order itemized product list (not just the order number), search/date-range filtering over delivery history, tap-to-call/tap-to-navigate links and a copy-address button on the buyer's contact info, and an "Assigned :time ago" badge. A delivery order also carries a `delivery_fee` (`App\Support\DeliveryFeeCalculator::estimate()`, computed once at `BuyerCart::checkout()` and never recalculated afterward) — a flat rate (`DELIVERY_FEE_LOCAL`/`DELIVERY_FEE_CROSS_TOWN`) based on whether the seller's municipality matches the buyer's chosen delivery municipality; an unset seller municipality is treated as cross-town, the conservative default. It's folded into `orders.total` (so PayMongo charges it and `BuyerDashboard`'s "total spent" reflects it) but deliberately excluded from `order_items.subtotal`, since `SellerDashboard`'s seller-facing revenue figures sum that column specifically — a delivery fee belongs to logistics, not the seller, and must never inflate what a seller sees as their own earnings. Sellers and riders still see the fee amount (clearly labeled "buyer paid, not your earnings") for transparency. **`is_rider` is a boolean flag on `users`, not a role** — deliberately not added to the `role` enum, to avoid touching `RoleMiddleware`, `isBuyer()/isSeller()/isAdmin()`, or any registration form. It's admin-only and excluded from `User::$fillable` (same mass-assignment guard as `id_verification_status`) — toggled via `AdminRiders::toggleRider()` using `forceFill()`. There is no public "become a rider" signup.

## Unique Features
| Feature | Implementation |
|---|---|
| Authenticity Seal | `AuthenticitySeal` model + QR via `simplesoftwareio` |
| Harvest Calendar | `harvest_calendar` table + `HarvestAlert` subscriptions |
| Co-op Group Orders | `is_group_order` + `group_order_id` on `orders` table |
| Government ID Verification | `id_*` columns on `users` + admin review at `/admin/buyers` and `/admin/sellers` |
| SMS Order Alerts | `SmsService::send()` called in `OrderController::store()` |
| OTP Login | `OtpService` + `otp_codes` table |
| Text-Size Accessibility Toggle | `SetTextSize` middleware + `/text-size/{size}` route, session-based |
| Recently Viewed | `product_views` table + `ProductView::record()` + `Product::recentlyViewedFor()` |
| Trending Products | `Product::trending()` — cached weighted score from `product_views` + `order_items` |
| Seller Trust Badges | `Seller::trustScore()` + `trustBadges()`, shown on `sellers/profile.blade.php` |
| Rider Delivery Simulation | `is_rider` flag + `orders.delivery_status`/`rider_id`, `RiderDashboard` at `/rider/dashboard` |
| R2 Storage Alert | `R2CheckUsageCommand` (`r2:check-usage`) — see Scheduling section below |

## Scheduling (Render has no cron)
`routes/console.php` registers three `Schedule::command(...)` jobs (`stock:alert`
daily, `harvest:notify` daily, `r2:check-usage` hourly), but **Render's free
plan has no cron primitive and nothing in the Dockerfile/supervisord config
calls `php artisan schedule:run`** — so none of these fire on their own in
production. `POST /api/cron/run-scheduler` (`CronController`, header/query
param `secret` matching `CRON_SECRET`) is the trigger point: point a free
external pinger (cron-job.org, UptimeRobot, etc. — not built into this repo,
must be set up separately) at it every 15-30 minutes. `r2:check-usage` is
hourly rather than daily specifically because it doesn't depend on landing on
an exact minute — it's idempotent and cheap, and self-throttles its actual
alert via `Cache` (one alert per crossed threshold — 80/90/100% of the 10GB
free tier — per 30 days), so an imprecise external trigger cadence is fine.
Locally, use `php artisan schedule:work` instead; the cron route isn't needed
for local dev.

> The Barangay map/directory and Impact Tracker features were removed. The
> `barangays` / `impact_stats` tables and the vestigial `barangay_id` columns
> on `users` / `products` / `pickup_points` remain in the schema but are unused.

## Database
All migrations in `database/migrations/` ordered by timestamp prefix. Run order:
1. `users` (includes barangays, otp_codes, sessions)
2. `sellers`
3. `categories`
4. `products` + `product_images`
5. `authenticity_seals`
6. `harvest_calendar` + `harvest_alerts`
7. `pickup_points`
8. `orders` + `order_items`
9. `impact_stats`
10. `cart_items`
11. `pre_orders`
