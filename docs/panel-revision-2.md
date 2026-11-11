# Panel revision 2 — changelog and demo script

Second set of capstone-panel revisions (November 2026), on branch
`feature/panel-revisions-2`. Most of the fourteen items already existed from the
October revision (PR #50) and the SariLikha rename (PR #65); this round fills
the gaps the panel's written list called for. Each item below says what was
already in place, what this branch adds, and where the code lives.

## Changelog by panel item

| # | Panel item | Status | What this branch changed |
|---|---|---|---|
| 1 | Branding → SariLikha | Done earlier (PR #65) | Nothing left to rename; `public/manifest.json` already says SariLikha. |
| 2 | "LGU Accreditation" → "Inventory" | Done earlier (PR #50) | — |
| 3 | Identity verification with face recognition | Mostly earlier | A **low-confidence face match** (below 65%) is now flagged like a mismatch (`User::FACE_LOW_CONFIDENCE`). Approving any flagged ID needs a **stated reason** (≥ 10 characters) that is stored on the account (`users.id_review_note`) and in the Audit Log; bulk-approve skips flagged sellers. Rejections already required a reason. |
| 4 | Duplicate account detection | Mostly earlier | Every "Possible duplicate" indicator now **links to the matching account** — the list badge opens the Possible duplicates tab; names in that tab and in the review modal open the matching account's review page (`User::adminReviewUrl()`). |
| 5 | Terms and Conditions | Partly earlier | New **Admin → Terms & Conditions** page (`AdminTerms`): edit the text (Markdown, English + Bisaya), publish a dated version with a change note (`terms_versions`, `SellerTerms`), see acceptance counts and the version history. Publishing makes every seller accept again at their next visit (existing `EnsureSellerAcceptedTerms`). Version + date/time of acceptance were already stored on `users`. |
| 6 | Account management | Done earlier | Sanction notices now go by **email and SMS** (not SMS only as a backup). Suspended/banned users already see the reason at sign-in; a suspended seller's products were already hidden. |
| 7 | Seller reputation | Partly earlier | The **negative threshold** (1★ / 1–2★ / 1–3★), the **sanction at the limit** (first time / later times: warning, suspension of N days, or selling restriction) and the suspension length are now settings on Admin → Reviews. At the limit the sanction is applied automatically through `AccountModeration` and the seller **and every admin** are notified. The offset (5–10) and limit (3) existed. The seller's reputation card and the Terms show the live rule. |
| 8 | Commission management | Partly earlier | Rates are now **dated rows** (`commission_rates`): a default, per-**category** and per-seller rate, each with an **effective date** (can be scheduled), a reason and the admin — the **change history**. Resolution: seller → category → default on the order date. Gross/commission/net were already on the seller and admin pages. |
| 9 | Reports | Partly earlier | **PDF export** (dompdf) for every report; seller reports filter by **product** and **order status**; new **Order list** report; new admin **By town** report (sellers, orders placed/cancelled, completed sales, commission per municipality). Print and CSV existed. |
| 10 | Review analytics | Mostly earlier | Added the **latest negative reviews** card to both dashboards; everything else (average, distribution, count over time, best/worst products, trends, date ranges) existed. |
| 11 | Seller verification records in Inventory | Partly earlier | Each accreditation document now has an **expiry date** (typed by staff in the "Expiry dates" dialog) and a **status** (Missing, Awaiting review, Valid, Expiring soon, Expired, no expiry recorded); an **Expired / expiring** filter; search by stall, owner, phone or barangay; status + expiry on the printed register and CSV. Business details, town, verification date and verifying staff existed. |
| 12 | PWA with offline access | Mostly earlier | Checkout, Place Order and Pay Now are now **switched off while offline**, with a notice. Manifest, service worker, cached catalog/product pages and the offline banner/page existed. |
| 13 | Realistic product listings | Mostly earlier | The two old test seller accounts (violy/jovie) are no longer seeded; `php artisan catalog:find-test-data [--apply]` finds placeholder/test products and those accounts on a live database. Harvest months added for the seasonal products (ube, mango, tamarind, wild honey). The 125 realistic products with photos existed. |
| 14 | Re-demonstration readiness | New | `PanelDemoSeeder` (part of `db:seed`): a rider, a suspended seller, a seller at 2 of 3 strikes, commission history with a settlement, a duplicate-flagged registration, an expiring permit. Demo script below. |

### Database changes (migrations)
- `2026_11_11_000000_create_commission_rates_table` — dated rates; the rates in use become the first rows.
- `2026_11_11_000100_create_terms_versions_table` — admin-published Terms versions.
- `2026_11_11_000200_add_reputation_sanction_settings` — negative threshold, first/repeat sanction, suspension days on `site_settings`.
- `2026_11_11_000300_add_accreditation_expiry_to_sellers` — three expiry-date columns.
- `2026_11_11_000400_add_id_review_note_to_users_table` — the admin's stated reason.

### New routes (all behind `role:admin` or `role:seller` + `seller.approved` + `seller.terms`)
`GET /admin/terms`, `GET /admin/reports/pdf`, `GET /seller/reports/pdf`.

### New commands / schedule
`commission:sync-rates` (daily 00:05 Manila — a scheduled rate reaches the mirror columns on its date), `catalog:find-test-data`.

### Package added
`barryvdh/laravel-dompdf ^3.1` (PDF export). The production image (`php:8.4-fpm-alpine`) already has the extensions it needs (dom, mbstring, gd).

## Screenshots
In `docs/screenshots/panel-revision-2/` (1280 px desktop; the cart at phone width), taken on the seeded demo data:

| File | Panel item | Screen |
|---|---|---|
| `admin-terms.png` | 5 | Admin → Terms & Conditions: version, acceptance count, editor, placeholders |
| `public-terms.png` | 5 | The public /terms page sellers accept |
| `admin-accounts-duplicates.png` | 4 | Possible duplicates tab — both accounts linked |
| `admin-buyers-duplicate-badge.png` | 4 | Buyers list with the **Possible duplicate →** badge |
| `admin-reviews.png` | 7, 10 | Review Analytics with the seller at 2 of 3 strikes; rule settings below |
| `seller-reputation-card.png` | 7 | Seller dashboard — "one more negative review will lead to a sanction" |
| `seller-reviews.png` | 10 | Seller review dashboard with latest negative reviews |
| `admin-commission.png` | 8 | Dated rates, rates in effect, change history |
| `admin-reports-by-town.png` | 9 | Sales and Orders by Municipality, PDF button |
| `admin-reports-order-list.png` | 9 | Order list report with the status filter |
| `seller-reports-order-list.png` | 9 | Seller reports with product/status filters and PDF |
| `admin-inventory-expiring.png` | 11 | Inventory filtered to expired/expiring documents, per-document status and dates |
| `buyer-cart-offline.png` | 12 | Cart while offline: Checkout disabled, offline banner |

## Existing features — still working
The full PHPUnit suite — 662 tests, 2,573 assertions — (every earlier feature: ordering, GCash/Paymongo flow, rider delivery and auto-assignment, SMS/email notifications, seller map, harvest calendar and alerts, Growth Score, Trust Score, identity checks, PWA) passes on this branch; `tests/Feature/PageSmokeTest.php` opens every page as every role in both languages. New tests: `PanelDemoDataTest`, plus additions to `CommissionReportsInventoryTest`, `SellerTermsAndReputationTest` and `ListingIdentityPwaTest`.

## Demo script (re-demonstration)

Run once on the demo database: `php artisan migrate && php artisan db:seed --class=PanelDemoSeeder`
(the seeder prints the demo accounts' password unless `DEMO_SELLER_PASSWORD` is set). Sign in as the admin for steps 2–11.

| Step | Panel item | Where | What to show |
|---|---|---|---|
| 1 | 1 | Any page, browser tab, install prompt | "SariLikha" everywhere; the PWA installs under that name. |
| 2 | 2, 11 | Admin → Inventory → Seller Records | The register. Filter **Expired / expiring** → *Nonoy's Dried Fish* / *Inday's Kakanin* show **Sanitary permit · Expiring soon**. Open **Expiry dates**, change a date, save → the status updates; **Print** shows status + expiry per document. Search "Montero". |
| 3 | 3 | Admin → Buyers → *duplicate.buyer@smartmarket.ph* (pending) → Review | The identity panel with face check, ID details check and the duplicate flag. Click **Verify ID** without a reason → blocked; type a reason → approved, reason kept (Audit Log → `buyer.id_verified`). |
| 4 | 4 | Same review, "Possible duplicate accounts" | The matching account (*Maria Santos*, same name + town) is a link; the list badge **Possible duplicate →** opens Account Actions → Possible duplicates. |
| 5 | 5 | Admin → Terms & Conditions | Acceptance count, editor (English + Bisaya, placeholders), **Publish new version** with a note → version history grows. Then sign in as any demo seller → redirected to **/seller/terms** → tick *I agree* → the accepted version/date shows. |
| 6 | 6 | Admin → Account Actions → Sanctioned accounts | *Nonoy Ebarle* suspended until next week with reason + violation. Sign in as `nonoy.suspended@smartmarket.ph` → sign-in refused with the reason; his *Dried Danggit* is not on the storefront. **Reinstate** → it returns. |
| 7 | 7 | Admin → Reviews (seller *Inday's Kakanin*) | Seller reputation table: **2 of 3 strikes**, 3 of 5 toward clearing one. Rules card at the bottom: threshold, sanctions, days. Sign in as `inday.reputation@smartmarket.ph` → reputation card "One more negative review will lead to a sanction". Optional live step: post a 1★ review from the demo buyer on one of her completed orders → she gets a **warning** (Account Actions → History) and the admin an email. |
| 8 | 8 | Admin → Commission | **Rates in effect today** (default + *Demo Seller 3%*), **Rate change history** (5% → 3% with reasons). Set a **category** rate effective next week → appears under Scheduled. Ledger: gross / commission / net, the GCash settlement, balance. |
| 9 | 9 | Admin → Reports | **By town** report (all time), **Order list** with status filter *cancelled*, then **Download PDF** and **Download CSV**. Sign in as a seller → Reports → product filter + **Download PDF**. |
| 10 | 10 | Admin → Reviews, and seller → Reviews | Averages, distribution, trend, best/worst products, keywords, **Latest negative reviews**; change the range. |
| 11 | 12 | Phone (or DevTools → Network → Offline) | Open a product page, go offline: it still opens; the cart's **Checkout** / **Place Order** and an unpaid order's **Pay Now** are disabled with the notice; the banner says you're offline. |
| 12 | 13 | Storefront, Harvest Calendar | Real local products with photos and prices; *Ube Halaya*, *Mango Tarts*, *Tamarind Candy*, *Wild Forest Honey* show their harvest months. `php artisan catalog:find-test-data` prints an empty list. |
| 13 | 14 | — | The accounts used above are all from `PanelDemoSeeder`. |

Demo accounts (password: `DEMO_SELLER_PASSWORD`, or the one the seeder printed):
`rider@smartmarket.ph` (rider), `nonoy.suspended@smartmarket.ph` (suspended seller), `inday.reputation@smartmarket.ph` (seller at 2 of 3 strikes), `duplicate.buyer@smartmarket.ph` (pending buyer flagged as a duplicate). The admin/seller/buyer demos keep their usual credentials.
