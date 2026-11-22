# {{site}} — Administrator Manual

This manual is for the LGU staff who run {{site}}. It explains every admin page in the order you will usually need them. The User Manual (for buyers, sellers and riders) is at **/help**.

> **Golden rule:** every admin action — approvals, rejections, account actions, commission settlements, hidden reviews, setting changes — is recorded in the **Audit Log** with your name and the time.

## 1. Signing in

1. Go to **/login** and sign in with the admin email and password.
2. If **two-factor authentication** is on, enter the 6-digit code sent to the admin email (or tap **Text me** to get it by SMS). If no code arrives, use a **backup code** or the emergency recovery code kept by the system owner.
3. You land on the **Dashboard**.

The admin menu is grouped into **People**, **Inventory**, **Marketplace** and **System**. On a phone, open it with ☰.

## 2. Dashboard and Analytics

- **Dashboard** — today's numbers, sellers waiting for approval, and recent activity.
- **Analytics** — platform-wide sales, orders, users and top products over time.

## 3. Reviewing sellers (People → Sellers)

The **Pending** tab is the review queue (oldest first). Open **Review** on a seller:

1. **Identity & contact** — compare the typed ID number with the ID photo.
2. **Inventory records (accreditation)** — DTI certificate, sanitary permit, barangay clearance, ID front/back and selfie. Click any document to open it full size.
3. **Identity check · face recognition** — runs automatically when you open the review: the system compares the face on the ID with the selfie (face-api.js, in your browser, on the stored files). Results:
   - **Same person** (with a % match) — the faces agree;
   - **Does NOT look like the same person** — look carefully, ask for a new selfie, or reject;
   - **No face found** — one photo is unusable (blurry, dark, PDF); compare by eye.
   The result registered on the sign-up page is shown too, but only the check run here counts. It is evidence — the decision is yours.
   Above it, the **ID details check** reads the stored ID photo again and compares it with the typed ID number and name: **ID number matches the ID / does NOT match / could not be read**, and the same for the name, with the number(s) it read. A registrant can't submit a number that doesn't match, so a mismatch here usually means a doctored photo — look closely.
   Below it, the **live face scan** result: **Live face scan passed** with the 2 random steps the person did (e.g. "blink, turn left") and the date, plus **one photo from each step** (tap to open), or **Uploaded photo — no live scan** (older accounts whose selfie was uploaded — check it isn't a photo of a photo or of a screen). The scan runs in the registrant's browser, so it is **evidence, not proof**: it stops casual cheating (a printed photo or a phone screen held up) but it is not a certified anti-spoofing system. Always **compare the face with the ID photo before approving**. The step photos are deleted automatically 90 days after the ID is approved, or when the account is removed.
4. **Possible duplicate accounts** — listed if the applicant matches another account of the same role (same ID number, identical ID photo or selfie, the same face, the same name in the same town, or the same stall name in the same town). The matching account's name is a link that opens its own review page. Choose **Not a duplicate** if they are different people, or **Moderate…** to act. The **Possible duplicate →** badge on the Sellers and Buyers lists opens the Possible duplicates tab.
5. **Approve** or **Reject** with a reason the seller will read. If the identity check found a problem — the faces don't match, the match is **low-confidence** (below 65%), the ID details don't match, there was no live scan, or a possible duplicate — a yellow box appears and you must **state why you approve anyway** (at least 10 characters) before Approve works; the reason is kept with the account and in the Audit Log. **Approve selected** skips such accounts so each is reviewed on its own. A rejected seller can resubmit documents on the same account. Rejecting or later revoking a seller's approval takes all their products off the storefront until they are approved again.

**Moderate** (on every row) opens the account-actions dialog — see Section 5.

## 4. Reviewing buyers and riders

- **Buyers** — verify or reject the buyer's ID (same identity check, duplicate panel and stated-reason rule as sellers). An unverified buyer can still shop; verification adds a trust badge.
- **Riders** — create rider accounts (**Create Rider Account**), set their town and vehicle, and see their deliveries. A rider who is carrying an active delivery can't have rider access removed. **Every rider needs an email (Gmail)**: riders sign in with their password plus a 6-digit code emailed to them (they can't use the SMS-code sign-in). A rider with no email shows **⚠ No email — sign-in code can't be sent · Add**; tap it (or tap the email under a rider's name) to set or change it. Until an email is added that rider signs in with the password alone (each such sign-in is recorded in the Audit Log).
- **Delivery codes** — when a rider marks an order **Out for delivery**, the buyer is emailed a 6-digit code (also shown on their order page); the rider must enter it to mark the order **Delivered**. The Audit Log notes whether the code was verified.

## 5. Account Actions (People → Account Actions)

Use this when a buyer or seller breaks the Terms and Conditions (product quality, misleading listings, seller misconduct, fraud, prohibited items, fake reviews, harassment, duplicate accounts, fake/unpaid orders).

Open **Moderate** on the Buyers, Sellers, Reviews or Account Actions page and choose:

| Action | Effect |
|---|---|
| Send warning | Notifies the person; nothing else changes. |
| Restrict selling | (Sellers) hides all their products; they can still sign in and finish open orders. |
| Suspend | Signs them out and blocks sign-in for 3/7/14/30 days, until a date, or until reinstated. A seller's products are hidden. |
| Ban permanently | Blocks sign-in for good. |
| Remove account | Deletes the account (orders, reviews and history are kept). Can be restored. |
| Reinstate / Restore / Lift restriction | Undoes the action above. |

Every action needs the **violated rule** and a **reason of at least 10 characters** — the person receives it by **email and SMS**, and sees it when they try to sign in. The dialog warns you about open orders (they stay open; follow up with the other party).

The **Account Actions** page has three tabs:
- **Sanctioned accounts** — everyone currently suspended, banned, removed or selling-restricted, with the one button that undoes it;
- **Possible duplicates** — all open duplicate flags across the platform;
- **History** — every action, newest first, including automatic ones.

## 6. Inventory (Inventory → Seller Records)

**Seller Records** is the register of every seller's verification and accreditation records together with their stock:

- status (verified / pending / rejected), who verified them and when;
- each accreditation document (DTI certificate, sanitary permit, barangay clearance) with its **status** — Missing, Awaiting review, Valid, Expiring soon (within 30 days), Expired, or Verified with no expiry recorded — and its **expiry date**; ID front/back and selfie on file; ID type and number (masked); face check result; Terms accepted;
- live products, units in stock, low-stock and out-of-stock counts.

**Expiry dates** on a record opens a small form where you type the expiry date printed on each document (leave blank if it has none); every change is audit-logged. Filter by status (including **Incomplete documents** and **Expired / expiring**), town, or search by stall, owner, phone or barangay. **Print** gives the official register (with each document's status and expiry) and "Prepared by / Noted by" lines; **CSV** opens in Excel. Follow up with a seller whose permit is expiring — the Terms require valid documents.

## 7. Products & Stock (Inventory → Products & Stock)

### Listing review
With **Review new listings: On**, every new listing (and every fixed rejected listing) waits for you before buyers can see it. Use **Review N** or the filter **Waiting for review**:
- **Preview** opens the product page;
- **Approve listing** publishes it (the seller is told);
- **Reject… / Unlist…** asks what the seller must fix — they see it on My Products and by email/SMS.

### Keeping listings realistic
The filter **Needs attention** finds listings that break the listing rules: no photo, missing or very short description, unrealistic price (below ₱1 or above ₱100,000), invalid name, unrealistic stock, or a duplicate listing by the same seller. The problems are shown as red tags on each row.

### Stock, seals and featured products
- Filter **Low stock (1–5)** or **Out of stock**.
- **Verify seal** makes the product's QR code show *Authenticity Verified*; **Verify all from verified sellers** does it in one step.
- **Feature** puts a product in the Featured lists; **Delete** removes a listing (order history is kept).

## 8. Reviews (Marketplace → Reviews)

The page has three tabs: **Overview**, **Reviews & requests** and **Rules**. When sellers are waiting for a re-review decision, the Reviews & requests tab shows the number and every other tab shows a yellow notice with **Review now**.

**Overview** — the **Review Analytics** dashboard, for all sellers or one seller, over 30 days, 90 days, 12 months or all time:
- average rating (and the change from the previous period), number of reviews, positive and negative share, review rate (share of items sold that got a review);
- rating breakdown (5★ to 1★) and the review trend;
- **Seller reputation** — sellers with the most strikes first, with **Moderate / Lift…**;
- best-rated products and products that need attention;
- what buyers praise and complain about (most-mentioned words);
- the **latest negative reviews** in the period, with the seller.

**Reviews & requests** — **Re-review requests** first (they need a decision; see below), then **All reviews** — filter by seller, negative or hidden reviews, search, and **Hide…** a fake or abusive review (with a note). Hidden reviews no longer count toward ratings or strikes; **Show again** restores them.

**What a bad review does to a product** (Rules tab: *When a product gets a negative review*):
- **Hide the product** (default) — it leaves the storefront. Because nobody can order a hidden product, it has three ways back:
  1. good reviews (4–5★) from earlier orders outweigh the bad one, or the buyer edits their review;
  2. **Re-review requests** — the seller explains what they fixed (from their Reviews page). The request appears at the top of the **Reviews & requests** tab: read the bad review and the seller's note, **Preview product**, then **Decide…** → *Restore the product* or *Keep it hidden*, with a note the seller reads. Approving starts probation (below);
  3. **Return on probation after (days)** — if set (1–30, default 7; 0 = off), the product comes back by itself after that many days and stays on probation for as many days again. A new bad review during probation hides it with **"Hidden again during probation"** — then only you can restore it (through a re-review request).
- **Keep it visible with a warning** — the product stays on sale with a **"Recent bad review"** badge and a note on its page, and is listed after other products, until good reviews outweigh the bad one. Switching between the two modes moves the products already affected.

In every mode, if the bad review is fake or abusive, **Hide…** it — it stops counting. Find hidden products on Products & Stock with the filter **Hidden by a bad review**.

**Rules** tab — *Strikes and sanctions*:
- **A negative review is** 1★ only, 1–2★ (the panel rule, default) or 1–3★ — every review comes from a completed order;
- **Positive reviews that clear one strike** (5–10) and **strikes before a sanction** (default 3);
- **At the limit — first time** and **every later time**: a *warning*, a *suspension* (products hidden, sign-in blocked for the number of days you set, 1–90) or *restrict selling* (products hidden until you lift it or positive reviews bring the strikes down). Default: a warning first, then a 7-day suspension;
- (in *When a product gets a negative review*) how many good reviews outweigh one bad review (1–10).

**Save rules** stays at the bottom of the screen while you scroll.

When a seller reaches the limit the sanction is applied automatically, recorded under Account Actions, and the seller **and every admin** are told by email and SMS — you then review the account. An automatic selling restriction lifts by itself when positive reviews bring the seller back under the limit; a restriction you set yourself is never lifted automatically. These numbers are filled into the Terms and Conditions automatically.

## 9. Commission (Marketplace → Commission)

Two tabs: **Earnings & balances** (opens first — the ledger, totals and settlements) and **Rates** (set a rate, rates in effect, scheduled changes and the history). Today's default rate and the number of overrides are always shown at the top; tap it to open Rates.

- **Set a commission rate** — the platform's share of each item's price on completed orders (never of the delivery fee). Choose what it applies to — the **default** for everyone, one **category**, or one **seller** — the rate, the date it takes **effect** (today or later, so an approved increase can be scheduled) and the **reason**. A seller's own rate wins over a category rate, which wins over the default. The rate is fixed on each order when it is placed, so past orders never change.
- **Rates in effect today** and **Scheduled** — what applies now and what is coming; **Remove** ends a category or seller override from today.
- **Rate change history** — every rate ever set, with its date, reason and who set it (also in the Audit Log).
- **Commission ledger** — per seller, for the chosen period: orders, gross sales, commission, seller net, and the all-time **balance** (commission earned minus settlements).
- **Record settlement** — when a seller pays the commission (cash, GCash, bank transfer, or deducted from a payout), record the amount, date and reference.
- **Recent settlements** — the latest records with who recorded them.
- Orders placed before the commission module carry no commission. **Apply current rates** gives each one the rate that applied on the day it was placed — only if sellers agreed.
- **Download CSV** exports the ledger.

## 10. Terms & Conditions (Marketplace → Terms & Conditions)

The Seller Terms and Conditions that every seller accepts. The page shows the **current version**, its effective date, and **how many approved sellers have accepted it**.

- The editor holds the current text in **English** and **Bisaya** (Bisaya is optional — English is shown when it is empty), written in Markdown: `## Heading` for a section, `- item` for a point, `**bold**`. Keep the sections on liability, seller responsibilities, sanctions and compliance with the platform rules.
- The words `:rate`, `:offset`, `:limit`, `:negative`, `:sanctions` and `:restore` are filled in from the live settings (commission rate, reputation rules), so the text never goes out of date when you change a rule.
- **Publish new version** needs a note on **what changed**. It creates a new dated version (audit-logged): every seller must read and accept it again before they can use their seller pages, and the public **/terms** page shows it right away. The accepted version and the date and time of acceptance are kept on each seller's account.
- **Version history** lists every version with its note, who published it and when; **View text** shows the exact wording that was in force.

## 11. Reports (Reports)

Choose a report, a period (today, this week, this month, last month, last 30 days, this year, all time, or custom dates), and optionally a town, a seller, one of that seller's products, and — for the two order reports — an order status:

| Report | Contents |
|---|---|
| Sales | Every completed order: date, order number, buyer, seller, items, payment, pickup/delivery, gross, commission, net. |
| Earnings | Per day: orders, items, gross, commission, net. |
| Products | Units and sales per product, best sellers first. |
| Order status | Orders placed in the period by status (pending → cancelled) and the cancellation rate. |
| Order list | Every order placed in the period with its status, buyer, seller, town and value. |
| Sellers | Sales, commission and net per seller. |
| By town | Per municipality: sellers with sales, orders placed and cancelled, completed orders, gross, commission and net. |

Every report shows the totals (gross, commission, net, orders, items, average order, delivery fees) and the split by payment method and by pickup/delivery. **Print** opens a print-ready page (A4 landscape) with signature lines; **Download PDF** saves the same report as a PDF file; **Download CSV** opens in Excel. Only completed orders count as sales, dated by completion; delivery fees are shown separately because they are never seller earnings.

## 12. Disputes

Buyers report problems with completed orders (**Report an Issue**). Open each dispute, contact both sides, and mark it **resolved** or **dismissed** with a note. Repeated problems can lead to an account action (Section 5).

## 13. Settings

- **My account** (top of the page) — your own photo, name, email and mobile number. The email is the one you sign in with; a new email must be a real inbox, and a number already used by another account is refused. Every change is written to the Audit Log (`user.profile_updated`). Your password changes only through **Forgot password** on the log-in page.
- **Branding** — site name, tagline and logo (used across the site, emails and printed reports).
- **Footer, timezone, maintenance mode** — maintenance mode lets only admins sign in.
- **Login security** — failed attempts before lock-out and the lock-out time.
- **Email** — shows the mail service in use; **Send Test Email** to confirm it works.
- **Two-factor authentication** — can only be turned on after a successful test email and with backup codes available. Generate and store the **backup codes** safely.
- **Language** for your own admin account.

## 14. Audit Log, Backups, System Health, Error Logs

- **Audit Log** — who did what and when (search and filter).
- **Backups** — a backup is made automatically every night at 2 AM (the newest 7 are kept); **Create Backup Now** makes one immediately; download or delete backups from the list. Restoring a backup is done by the system developer.
- **System Health** — database, storage, email, SMS and scheduler status.
- **Error Logs** — technical errors for the developers.

## 15. Routine checklist

| How often | Task |
|---|---|
| Daily | Pending sellers and buyers (identity check, duplicates); listings waiting for review; new disputes. |
| Weekly | Reviews → sellers with strikes; Account Actions → sanctioned accounts and duplicates; low/out-of-stock products. |
| Monthly | Reports → monthly sales & seller reports (print for the office); Commission → record settlements, check balances; Inventory → print the seller register; check Backups. |
