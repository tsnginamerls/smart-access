# SariLikha — Panel Demo Guide

A click-by-click walkthrough of every panel revision, in the order of the panel's list. Each item says **where** to go, **what to click**, and **what to say**. Practice it once beforehand — the whole run takes about 25 minutes.

---

## Before the demo (10 minutes, the day before)

1. **Site:** https://smartmarketph.online (or locally: `php artisan serve` → http://127.0.0.1:8000).
2. **Seed the demo data once** (Railway → your service → *Settings* → open a shell, or `railway ssh`):
   ```
   php artisan db:seed --class=PanelDemoSeeder --force
   ```
   Set `DEMO_SELLER_PASSWORD` in Railway → Variables **before** running it, so you choose the password. If you didn't, the command prints a random one — copy it.
3. **Accounts you will use:**

   | Role | Email | Password |
   |---|---|---|
   | Admin / LGU staff | admin@smartmarket.ph | password (+ the 2FA code to your email) |
   | Demo seller (commission history) | seller@smartmarket.ph | password |
   | Buyer | buyer@smartmarket.ph | password |
   | Seller at 2 of 3 strikes | inday.reputation@smartmarket.ph | DEMO_SELLER_PASSWORD |
   | Suspended seller | nonoy.suspended@smartmarket.ph | DEMO_SELLER_PASSWORD |
   | Rider | rider@smartmarket.ph | DEMO_SELLER_PASSWORD |

4. **Open two browsers** (e.g. Chrome normal + Chrome incognito): admin in one, sellers/buyer in the other, so you never log out mid-demo.
5. Have your **phone** with the site installed as an app (for item 12).
6. Check that the admin 2FA email arrives — log in once the day before.

---

## 1. Branding — "SariLikha"

**Where:** any page.
**Show:** the browser tab title, the header, the login page, and the phone home-screen icon all say **SariLikha**. Open the public Terms page (`/terms`) — the text says SariLikha.
**Say:** "The whole system was renamed from Smart Market to SariLikha — pages, emails, SMS, the installable app and the payment receipt."

## 2. "LGU Accreditation" renamed to "Inventory"

**Where:** Admin → sidebar group **Inventory** → **Seller Records**.
**Show:** the page title *Inventory · Seller Records*; the note at the top says "(formerly LGU Accreditation)".
**Say:** "Inventory is the LGU's register of verified sellers and their accreditation records."

## 3. Identity verification with face recognition

**Where:** Admin → People → **Buyers** → search `Juan` → the pending **Juan dela Cruz** (duplicate.buyer@) → **Review**.
**Show, in order:**
1. ID front, back and selfie side by side.
2. The **Identity check** panel: face match with the % score, the ID-number/name check, the live face scan steps.
3. Click **Verify ID** *without* typing a reason → it refuses (yellow box: "say why you approve").
4. Type a reason (e.g. *"Compared the selfie and ID in person at the municipal hall"*) → **Verify ID** → approved.
5. Admin → System → **Audit Log** → the top entry shows the approval *with the reason*.
**Say:** "The system compares the selfie with the ID photo and stores the score. A low-confidence match, a mismatch or a duplicate flags the account; the admin still makes the final decision and must state a reason, which is kept."

## 4. Duplicate account detection

**Where:** same review modal (step 3 above, before approving), or Admin → People → **Account Actions** → tab **Possible duplicates**.
**Show:** the flag *Same name and town*, the two accounts side by side, and that the matching account's **name is a link** that opens its review page. On the Buyers list the row shows the **"Possible duplicate →"** badge.
**Say:** "A registration with the same phone, email, ID number, ID photo, face, or — for sellers — the same stall name in the same town is blocked or flagged, and the admin can jump straight to the matching account."

## 5. Terms and Conditions

**Where:** Admin → Marketplace → **Terms & Conditions**.
**Show:**
1. The cards: current version, **how many approved sellers accepted it**, link to the public page.
2. The editor (English + Bisaya), and the placeholders (`:rate`, `:limit`…) that pull the live commission rate and reputation rules.
3. Change one line in the English text, type a change note (e.g. *"Clarified the sanction for expired permits"*) → **Publish new version** → confirm. The version card and history update.
4. Switch to the other browser, log in as **seller@smartmarket.ph** → the seller is sent to **/seller/terms**, must tick *I agree* → the page shows the version and the date/time accepted.
**Say:** "Sellers must agree at registration; the version and timestamp are stored. When the admin publishes a new version, every seller must accept again at their next login."

## 6. Account management

**Where:** Admin → People → **Account Actions** → tab **Sanctioned accounts**.
**Show:**
1. **Nonoy Ebarle** — suspended until next week, with the violation (*product quality*) and reason.
2. In the other browser, try to log in as **nonoy.suspended@smartmarket.ph** → sign-in refused and the reason is shown.
3. Search the storefront for *Danggit* → his product is not there.
4. Back in admin: **Reinstate** → explain he can sign in again and his products return.
5. Optional: on any buyer/seller row click **Moderate** to show the dialog: Suspend (with end date) / Ban / Remove, the required violation and reason, and the note that the person is told by **email and SMS**.
**Say:** "Every sanction needs a Terms-and-Conditions violation and a written reason, is logged, and is sent by email and SMS."

## 7. Seller reputation management

**Where:** Admin → Marketplace → **Reviews**.
**Show:**
1. Table **Seller reputation**: *Inday's Kakanin* — **2 of 3 strikes**, "3/5 positive toward clearing".
2. Scroll to **Seller reputation rules** at the bottom: what counts as negative (1–2★), positive reviews per offset (5–10), strikes before a sanction (3), **first sanction = warning, later = suspension (7 days)**, and that each can be changed.
3. Other browser: log in as **inday.reputation@smartmarket.ph** → dashboard card *"One more negative review will lead to a sanction"* with the progress bar.
4. **Optional live step** (strongest moment): log in as the buyer, open *Orders → To Review*, give one of Inday's completed orders **1★** → back in admin, Account Actions → History shows the automatic **warning**; the admin inbox gets the alert email.
**Say:** "A negative review is a 1–2★ rating from a completed order — the threshold is configurable. At 3 unresolved negative reviews the system sanctions automatically — warning first, then suspension — and notifies the seller and the admin. Five positive reviews offset one negative; the admin sets that between 5 and 10."

## 8. Commission management

**Where:** Admin → Marketplace → **Commission**.
**Show:**
1. **Rates in effect today**: the default and *Maria's Delicacies 3%*.
2. **Rate change history**: 5% → 3% with the reason and who set it.
3. Set a new rate: *Applies to* = **Category** → pick a category → rate → **Effective from** = next week → reason → **Save rate** → it appears under **Scheduled**.
4. The **Commission ledger**: gross sales, commission, seller net, balance; the recorded GCash settlement below.
5. Other browser as **seller@smartmarket.ph** → Reports: the seller sees the same gross / commission / net.
**Say:** "The admin sets a global default, and optionally a rate per category or per seller, each with an effective date and a full change history. Commission is computed on completed orders and excludes the delivery fee."

## 9. Reports module

**Where (admin):** Admin → **Reports**.
**Show:**
1. Tab **By town** → *All time* → sellers, orders placed/cancelled and sales per municipality.
2. Tab **Order list** → set *Order status* = *Cancelled* → the filtered list.
3. Click **Print** (print-ready page), **Download PDF**, **Download CSV** — open the PDF.
**Where (seller):** seller@smartmarket.ph → **Reports**.
**Show:** the *Product* and *Order status* filters, the date range, and the same three buttons.
**Say:** "Sellers get earnings and sales reports by date range, product and status; the admin gets platform sales, commission, sellers and orders by municipality. Every report has a screen view, a print layout, PDF and CSV."

## 10. Review analytics dashboard

**Where:** Admin → Marketplace → **Reviews** (top half), and seller → **Reviews**.
**Show:** average rating, rating distribution, review trend over time, best-rated and lowest-rated products, **Latest negative reviews**, what buyers praise/complain about; change the range (30 days / 90 days / 12 months / all time).
**Say:** "Both the seller and the admin see the same analytics, with date filters."

## 11. Seller verification records in Inventory

**Where:** Admin → Inventory → **Seller Records**.
**Show:**
1. A record: business details, town, **verified on … by …**, and each accreditation document with its **status and expiry date** (DTI certificate *Valid until 2030*, Sanitary permit *Expiring soon*, Barangay clearance *Valid*).
2. Filter **Expired / expiring** → the sellers to follow up.
3. **Expiry dates** on a record → change a date → **Save** → the status updates.
4. Search by name/phone/barangay; **Print** → the official register with signature lines; **CSV**.
**Say:** "Staff record the expiry date printed on each permit; the system flags anything expiring within 30 days or expired."

## 12. PWA with offline access

**Where:** your phone.
**Show:**
1. The SariLikha icon on the home screen (installed app, no browser bar).
2. Open the catalog and a product page while online.
3. Turn on **airplane mode** → the pages you opened still display, with the yellow *offline* banner.
4. Open the **cart** → **Checkout** is greyed out with the notice "Checkout and payment need an internet connection".
5. Airplane mode off → it works again.
*(If the phone is awkward to project: in Chrome DevTools → Network → set "Offline" and do the same.)*
**Say:** "The app shell and visited pages are cached; checkout and payment are never allowed offline."

## 13. Realistic product listings

**Where:** the storefront home page and **Harvest Calendar**.
**Show:** real local products with photos and prices (banig, suman, tablea, abaca…); on the Harvest Calendar, *Ube Halaya*, *Mango Tarts*, *Tamarind Candy*, *Wild Forest Honey* with their harvest months.
Optional: in a terminal, `php artisan catalog:find-test-data` → "Products that look like test data: 0".
**Say:** "Placeholder and test products were removed; the 125 listings are real CarCanMadCarLan products with sensible prices, stock and harvest months."

## Rider: email (Gmail) codes — sign-in and delivery handover

**Before:** Admin → People → **Riders** → tap the email under **Ramil Dacula** (or "⚠ No email · Add") and set it to a Gmail inbox you can open during the demo — the seeded `rider@smartmarket.ph` isn't a real inbox.
**Show:**
1. Sign in as the rider with the password → the **"Check your email"** page → open Gmail on your phone → type the 6-digit code → rider dashboard. Point out there is **no SMS** step, and that the SMS-code tab refuses riders.
2. Make a delivery order (buyer checks out with **Delivery**; seller confirms → **Mark ready**; the rider is auto-assigned).
3. Rider: **Picked up** → **Out for delivery** → the **buyer's Gmail** receives the 6-digit **delivery code** (also on the buyer's order page).
4. Rider: **Delivered** → type a wrong code → refused → type the buyer's code → delivered. Optional: **Send the code again**.
**Say:** "Riders use one-time codes sent by Gmail, as in our paper: a code to sign in, and the buyer's code to confirm the handover — so an order can only be marked delivered when the buyer actually received it."

## 14. Re-demonstration readiness

**Say:** "Everything shown today comes from one seeder (`PanelDemoSeeder`): the rider, the suspended seller, the seller near the limit, the commission history, the duplicate-flagged registration and the expiring permit — so the demo can be repeated on a fresh database." Optionally show the demo **Rider** account (rider@smartmarket.ph → rider dashboard).

---

## If something goes wrong

| Problem | Fix |
|---|---|
| Admin 2FA code doesn't arrive | Use the recovery code (`ADMIN_RECOVERY_CODE` in Railway → Variables) on the 2FA page's second tab. |
| A demo seller is sent to /seller/terms unexpectedly | That is the feature (a new Terms version) — accept and continue. |
| The suspended seller was already reinstated in a rehearsal | Admin → Buyers/Sellers → find Nonoy → **Moderate** → Suspend again (any violation + reason). |
| Inday no longer has 2 strikes (you added reviews) | Admin → Reviews → **All reviews** → hide the extra review (it stops counting). |
| Nothing in the ledger / no demo accounts | Run the seeder again (safe to repeat): `php artisan db:seed --class=PanelDemoSeeder --force`. |

## One-line summary for the opening

"Since the October defense we implemented all fourteen revisions: the SariLikha brand, the Inventory module, face-recognition identity checks with admin review, duplicate detection, editable Terms and Conditions with versioned acceptance, account sanctions, automatic seller-reputation sanctions, dated commission rates, printable/PDF/CSV reports, review analytics, accreditation expiry tracking, an offline-capable PWA, realistic listings, and a repeatable demo dataset — all covered by 660+ automated tests."
