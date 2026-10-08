# Panel Feedback & Feature Roadmap

**Source:** Manuscript defense panel notes, Wednesday, April 29, 2026
**Project:** Smart Market — Capstone e-commerce platform for smallholder entrepreneurs in Carcanmadcarlan, Surigao del Sur

This document formalizes the panel's handwritten recommendations (items 6–13) into a clean reference, and expands item 12 ("add more features") into a researched, citable list of candidate features for the next development phase.

---

## 1. Panel Recommendations (Items 6–13)

| # | Panel Note (as written) | Interpretation | Status |
|---|---|---|---|
| 6 | Security in log-in and log-out | Harden the authentication flow itself — not just who is allowed in, but how the session is protected while logging in and out. | ✅ Partially in place: rate-limited login (5/min), session regeneration on login, full session invalidation + token rotation on logout, bcrypt password hashing. See [§3.1](#31-strengthen-loginlogout-security) for recommended next steps. |
| 7 | Recommendation — like, [show] if they visit [a product] the most | Personalized product recommendations based on browsing/visit frequency, not just category. | ✅ **Implemented.** A "Recently Viewed" rail (homepage + tracked on every product-page visit, buyer or guest) now reflects actual browsing history via the new `product_views` table. Co-purchase + same-category recommendations ("You Might Also Like") were already live on the product page. See [§3.2](#32-personalized-recommendations). |
| 8 | The font should be big so that it's visible / can handle for the older user | Accessibility: larger, more legible text so older buyers/sellers (a real segment of this user base) can use the system comfortably. | ✅ **Implemented.** A Normal/Large text-size toggle sits next to the EN/BSY switcher in the navbar (desktop + mobile), remembered per session, applying platform-wide. See [§3.3](#33-accessibility-for-older-users). |
| 9 | Big data!! (more featured products) | Use the platform's own transaction/browsing data to surface a richer, smarter set of featured products, rather than a static/manual list. | ✅ **Implemented.** A "Trending Now" section on the homepage ranks products by real activity (views + a 5x weight for actual orders) over a rolling 7-day window, cached for 15 minutes. Sits alongside — not replacing — the admin-curated "Featured Products" section. See [§3.2](#32-personalized-recommendations). |
| 10 | Simulation / simulate the order-to-rider process | Even without a live delivery/rider partner integration, the system should demonstrate — end to end — how an order would flow from "placed" to "out for delivery" to "delivered" via a rider. | ✅ **Implemented.** Buyers can choose "Delivery" at checkout instead of pick-up; the seller assigns a rider once the order is ready; the rider advances it assigned → picked up → out for delivery → delivered from a dedicated dashboard, with an SMS sent to the buyer at each stage. See [§3.4](#34-order-to-rider-delivery-simulation). |
| 11 | The UI should represent the system (feature: rider) | The interface should visibly reflect that a rider/delivery role exists in the system, not just buyer/seller/admin. | ✅ **Implemented.** A rider gets its own dashboard and nav entry once an admin enables `is_rider` on their account (`/admin/buyers`); the buyer's order page shows a live delivery-stage tracker for delivery orders. |
| 12 | Add more features! | General instruction to expand platform capability. | See [§2](#2-recommended-additional-features-researched) below for a researched, prioritized list. |
| 13 | Add more security, like national ID, so the system is more secure | Require a valid government ID at registration so admin can verify who is actually registering (anti-scam / identity assurance). | ✅ **Implemented.** Buyers and sellers now submit an ID type + number + photo/PDF at registration; stored on a private disk (never a public URL); reviewed by admin under **Admin → Buyers** and the existing **Admin → Sellers** review screen. |

---

## 2. Recommended Additional Features (Researched)

Item 12 asked for more features generally. Rather than guess, the list below is drawn from current (2026) best-practice research for three categories this platform sits at the intersection of: **agri/farmer marketplaces**, **local delivery platforms**, and **general e-commerce trust & personalization**. Each entry notes *why* it matters and how it would extend what Smart Market already has.

### 2.1 Trust, Safety & Verification
- **Buyer/seller ratings tied to completed orders**, not just product reviews — marketplace trust research for 2026 identifies verification, reviews, safe payments, and dispute flows as the core "trust stack" that keeps users on a platform ([Valtorian](https://www.valtorian.com/blog/marketplace-trust-2026)). ✅ **Implemented**: `Seller::trustScore()` — a documented weighted sum of LGU verification, ID verification, completed orders, and average product rating.
- **Visible trust badges** on seller profiles (LGU-verified, ID-verified, years active) — displaying earned trust marks measurably increases buyer confidence and conversion ([TechVinta](https://techvinta.com/blog/marketplace-trust-and-safety-playbook)). ✅ **Implemented** on the seller profile page — LGU Verified, ID Verified, and "X+ Orders Completed" badges, each shown only once actually earned (5+ completed orders for the order badge).
- **A lightweight dispute/report flow** for buyers to flag a bad order (not just cancel it) — one of the six core trust pillars identified across current marketplace trust frameworks ([TechVinta](https://techvinta.com/blog/marketplace-trust-and-safety-playbook)). ✅ **Implemented.** A "Report an Issue" option appears on `buyer.order-detail` for completed or cancelled orders (one report per order); admins review, resolve, or dismiss it from **Admin → Disputes**, with a note the buyer can see. See [§8](feature-implementation-guide.md#8-phase-7--lightweight-dispute--report-flow) of the implementation guide.

### 2.2 Personalization & "Big Data" (Items 7 & 9)
- **"Recently viewed products"** — a simple, high-value feature; one cited case study saw an 18% conversion lift from adding it ([Wisepops](https://wisepops.com/blog/product-recommendations)). ✅ **Implemented.**
- **"Frequently bought together"** — Amazon's model for this remains one of the highest-converting recommendation types in e-commerce and is a natural fit for the seller-scoped checkout Smart Market already has ([Wisepops](https://wisepops.com/blog/product-recommendations)). ✅ **Implemented** on the product page — `ProductRecommender::boughtTogether()`, counted per checkout (so a multi-seller checkout links products from different sellers).
- **Visit-frequency-weighted "For You" section** on the homepage — directly answers item 7 ("recommend what they visit most"), using the buyer's own browsing history rather than static featured-product flags. ✅ **Implemented** as the buyer dashboard's "Recommended for You" (`ProductRecommender::forBuyer()`): a documented weighted score of the buyer's own product views, category views and category purchases, with a visible reason on each card. It replaced the previous random picks.
- **Dynamic/data-driven "Featured Products"** — instead of an admin manually toggling `featured`, surface top sellers by recent order volume automatically, refreshed periodically. This is the more literal reading of item 9's "big data."

### 2.3 Accessibility (Item 8)
- **A user-selectable text-size / high-contrast mode**, alongside the existing EN/BSY language toggle — current accessibility guidance for older shoppers centers on legible fonts, high contrast, and simple, uncluttered navigation ([Vispero](https://vispero.com/resources/e-commerce-accessibility-how-to-optimize-online-stores-for-all-users/), [Level Access](https://www.levelaccess.com/blog/ensuring-web-accessibility-for-older-adults/)).
- **Larger default tap targets and font sizes on mobile buyer/seller screens** specifically, since this platform's users skew toward less digitally-experienced, older sellers.
- **Keyboard navigation and screen-reader-friendly markup** as a baseline accessibility pass.

### 2.4 Delivery / Rider Simulation (Items 10 & 11) — ✅ Implemented
- **A "Rider" role and a simulated delivery lifecycle** — Assigned → Picked Up → Out for Delivery → Delivered, with status pushed to the buyer, is the standard pattern used by real delivery-management platforms even before a live GPS/rider integration exists ([Rider app](https://play.google.com/store/apps/details?id=com.uen.rider&hl=en), [Metrobi](https://metrobi.com/delivery-management-software/)). Built as `is_rider` (a flag on an existing account, admin-assigned) rather than widening the `role` enum, to keep the blast radius small — see CLAUDE.md.
- **An order-tracking page for buyers** showing current status and estimated pickup/delivery time — mirrors the SMS/tracking-page pattern already used by delivery platforms in production ([Metrobi](https://metrobi.com/delivery-management-software/)). Live on `buyer.order-detail` as a 4-stage tracker, shown only for delivery orders.
- Since Smart Market has no real courier partner yet, this ships as a **manually-advanced simulation** (rider marks each stage from their own dashboard) — satisfying item 10's literal ask ("simulate the order to rider") without needing a live logistics integration. The existing pickup + OTP flow is completely untouched for orders that don't opt into delivery.

### 2.5 Broader Marketplace Features Worth Considering
- **Offline-tolerant / low-connectivity-friendly UX** — agri-marketplace research for 2026 repeatedly flags spotty rural connectivity as a real constraint, recommending offline-capable flows and lightweight pages ([StarAgri](https://www.staragri.com/top-5-agritech-app-features-every-farmer-should-know-in-2026/), [Farmonaut](https://farmonaut.com/blogs/agriculture-marketplace-app-2026-transforming-farm-success)).
- **Multilingual voice support** as a further accessibility step beyond text translation — cited as increasingly expected in agri-focused platforms for users with lower digital literacy ([Farmonaut](https://farmonaut.com/blogs/agriculture-marketplace-app-2026-transforming-farm-success)).
- **Basic seller-side inventory/expense tracking** — beyond stock counts, lightweight financial tracking is called out as a differentiator for farmer-facing platforms ([StarAgri](https://www.staragri.com/top-5-agritech-app-features-every-farmer-should-know-in-2026/)).

---

## 3. Recommended Next Steps (Detail)

### 3.1 Strengthen login/logout security
- Add optional 2FA (SMS OTP already exists for login — could be made mandatory for admin accounts specifically).
- Log and surface failed-login attempts to the account owner ("new device sign-in" style alert).
- Add a visible "active sessions" / "log out of all devices" option for buyers and sellers.

### 3.2 Personalized recommendations
- Track product-view events per buyer (lightweight `product_views` table).
- Add a "Recently Viewed" rail to the homepage and product pages.
- Add a "Frequently Bought Together" block on the product page, computed from `order_items` co-occurrence.
- Replace/augment the admin-toggled `featured` flag with a rolling "Trending this week" query.

### 3.3 Accessibility for older users
- Add a text-size toggle (Normal / Large) stored per-session, similar to the existing locale toggle.
- Audit primary buyer/seller flows for minimum tap-target size and contrast ratio.

### 3.4 Order-to-rider delivery simulation
- Add a `rider` role (or a `riders` table linked to orders) and a simple status pipeline: `pending → assigned → picked_up → out_for_delivery → delivered`.
- Give sellers/admin a way to advance an order through these stages manually (no live GPS needed for the capstone scope).
- Give buyers an order-tracking view reflecting the current stage, reusing the SMS notification pattern already built into `SmsService`.

---

## Sources

- [Top 5 Agritech App Features Every Farmer Should Know in 2026 — StarAgri](https://www.staragri.com/top-5-agritech-app-features-every-farmer-should-know-in-2026/)
- [Agriculture Marketplace App 2026: Transforming Farm Success — Farmonaut](https://farmonaut.com/blogs/agriculture-marketplace-app-2026-transforming-farm-success)
- [E-Commerce Accessibility Best Practices — Vispero](https://vispero.com/resources/e-commerce-accessibility-how-to-optimize-online-stores-for-all-users/)
- [Web Accessibility for Older Adults: Inclusive Design — Level Access](https://www.levelaccess.com/blog/ensuring-web-accessibility-for-older-adults/)
- [Product Recommendations: Types, Benchmarks & Strategies [2026] — Wisepops](https://wisepops.com/blog/product-recommendations)
- [Rider — Delivery Management App (Google Play)](https://play.google.com/store/apps/details?id=com.uen.rider&hl=en)
- [Delivery Management Software | Real-time Delivery Tracking — Metrobi](https://metrobi.com/delivery-management-software/)
- [Marketplace Trust Features in 2026: The Must-Haves — Valtorian](https://www.valtorian.com/blog/marketplace-trust-2026)
- [Marketplace Trust & Safety Playbook: 6 Pillars (2026) — TechVinta](https://techvinta.com/blog/marketplace-trust-and-safety-playbook)
