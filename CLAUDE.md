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
| `PAYMONGO_SECRET_KEY` | Paymongo sandbox secret |
| `PAYMONGO_PUBLIC_KEY` | Paymongo sandbox public key |
| `PAYMONGO_WEBHOOK_SECRET` | Paymongo webhook signing secret |

## Demo Credentials (after seeding)
| Role | Email | Password |
|---|---|---|
| Admin | admin@smartmarket.ph | password |
| Seller | seller@smartmarket.ph | password |
| Buyer | buyer@smartmarket.ph | password |

## Key File Locations
| Area | Path |
|---|---|
| API routes | `routes/api.php` |
| Web routes | `routes/web.php` |
| Role middleware | `app/Http/Middleware/RoleMiddleware.php` |
| SMS service | `app/Services/SmsService.php` |
| OTP service | `app/Services/OtpService.php` |
| Livewire components | `app/Livewire/` |
| Blade views | `resources/views/` |
| Blade layouts | `resources/views/components/layouts/` |
| PWA manifest | `public/manifest.json` |
| Service worker | `public/serviceworker.js` |

## Architecture Notes
- **Three layouts:** `app` (public), `guest` (auth forms), `dashboard` (seller/admin panels)
- **API + web dual mode:** Sanctum protects API; web routes use standard `auth` middleware
- **Livewire components** handle real-time product grid, seller dashboard, and admin seller verification
- **Alpine.js** handles client-side auth flow (login/register forms call the API directly, store token in localStorage)
- **SMS alerts** fire on order creation and harvest season changes via `SmsService`
- **QR codes** generated at product creation time, stored in `public/storage/qrcodes/`
- **Multilingual** product fields: `name_en`, `name_fil`, `name_bisaya` — locale resolved via `app()->getLocale()`

## Unique Features
| Feature | Implementation |
|---|---|
| Authenticity Seal | `AuthenticitySeal` model + QR via `simplesoftwareio` |
| Harvest Calendar | `harvest_calendar` table + `HarvestAlert` subscriptions |
| Co-op Group Orders | `is_group_order` + `group_order_id` on `orders` table |
| SMS Order Alerts | `SmsService::send()` called in `OrderController::store()` |
| OTP Login | `OtpService` + `otp_codes` table |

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
