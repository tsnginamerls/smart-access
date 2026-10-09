# Deploying Smart Market on Railway

Step-by-step setup for hosting Smart Market on [Railway](https://railway.com) (Hobby plan, Singapore region). It reuses the repo's `Dockerfile` and `railway.json`; no Render-specific settings are involved.

**Cost:** Hobby is $5/month, which includes $5 of usage. For a low-traffic capstone, expect about $5–8/month in total. Set a usage limit first (step 1).

---

## 1. Account and spending limit

1. Sign in at https://railway.com with GitHub.
2. **Workspace → Settings → Plans**: choose **Hobby** and add a payment method.
3. **Workspace → Settings → Usage → Usage limits**: set a hard limit (e.g. **$10**). When it's reached, Railway stops the services instead of charging more.

## 2. GitHub access (repo owner)

The repo belongs to **tsnginamerls**. Only the owner (or an admin) can let Railway read it:

- In Railway: **New Project → Deploy from GitHub repo → Configure GitHub App**. GitHub then sends the owner an install request.
- The owner approves it for **only** the `smart-access` repo.

## 3. Database

1. In the project: **+ Create → Database → PostgreSQL**.
2. Click the Postgres service → **Settings → Region → Southeast Asia (Singapore)**.

## 4. App service

1. **+ Create → GitHub Repo → tsnginamerls/smart-access**.
2. App service → **Settings**:
   - **Region:** Southeast Asia (Singapore), the same as the database.
   - **Source → Branch:** `main`. (While testing a deploy branch, pick that branch instead, then switch back to `main` after it's merged.)
   - **Networking → Generate Domain**, port **8080**. This gives you e.g. `smart-access-production-xxxx.up.railway.app`. A custom domain can be added here later.
     **Do this before the app first starts.** `APP_URL` (step 5) is built from this domain. Without one, `APP_URL` is just `https://`, and every start crashes with `In Request.php line 343: Invalid URI.` If Networking won't load for a service that has never deployed ("Could not load public networking"), deploy once, generate the domain, then **Redeploy**.
   - **Build → Builder:** **Dockerfile** (not Railpack). `railway.json` asks for it too.
3. **Volume** (where uploaded files are kept): right-click the app service → **Attach Volume**, mount path **`/var/www/html/storage/app`**, 1–2 GB is plenty.
   Without a volume, uploaded product photos and ID documents are **lost on every redeploy**. The alternative is Cloudflare R2 (see *Optional: R2* below).

Railway reads `railway.json`: it builds the `Dockerfile` and checks `/health`. It also sets `$PORT`, which `docker/start.sh` makes nginx listen on.

## 5. Variables

App service → **Variables → Raw Editor**, paste and fill in the blanks.
**Ignore Railway's "Suggested Variables"** (don't click *Add*): they're copied from `.env.example` and are local-development values (`APP_ENV=local`, `APP_DEBUG=true`, `DB_HOST=127.0.0.1`…).

```env
PORT=8080
APP_NAME="Smart Market"
APP_ENV=production
APP_DEBUG=false
APP_KEY=
APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}

DB_CONNECTION=pgsql
DB_URL=${{Postgres.DATABASE_URL}}

SESSION_LIFETIME=120
CACHE_STORE=file
QUEUE_CONNECTION=sync
LOG_LEVEL=error

MAIL_MAILER=resend
RESEND_API_KEY=
MAIL_FROM_NAME="Smart Market"
MAIL_FROM_ADDRESS=
ADMIN_2FA_EMAIL=
ADMIN_RECOVERY_CODE=

SEMAPHORE_API_KEY=

PAYMONGO_SECRET_KEY=
PAYMONGO_PUBLIC_KEY=
PAYMONGO_WEBHOOK_SECRET=
```

| Variable | Where to get it |
|---|---|
| `PORT` | Must match the port given to *Generate Domain* (8080); `docker/start.sh` makes nginx listen on it. |
| `APP_KEY` | On your laptop, in the project folder: `php artisan key:generate --show`, then paste the whole `base64:…` value. **Never change it afterwards.** If you are restoring data from an old server, reuse that server's key instead. |
| `DB_URL` | Leave as written. `${{Postgres.DATABASE_URL}}` is filled in by Railway (use your database service's name if it isn't "Postgres"). |
| `RESEND_API_KEY` / `MAIL_FROM_ADDRESS` | resend.com → API Keys. Railway's Hobby plan **blocks SMTP**, so email must go through Resend's HTTPS API. Until a domain is verified in Resend, use `onboarding@resend.dev` (it can then only deliver to your own Resend account email). |
| `ADMIN_2FA_EMAIL` | A real inbox for admin login codes. |
| `ADMIN_RECOVERY_CODE` | Any secret of 12+ characters: the emergency admin sign-in code. |
| `SEMAPHORE_API_KEY` | semaphore.co dashboard (SMS). |
| `PAYMONGO_*` | PayMongo dashboard → Developers. |

Not needed on Railway:
- `SESSION_DRIVER` and `LOG_CHANNEL` are set by `docker/start.sh`.
- `CRON_SECRET` is unnecessary because the scheduler runs inside the container (`docker/supervisord.conf`).
- `PUBLIC_UPLOAD_DISK` / `PRIVATE_UPLOAD_DISK` stay unset when you use the volume.

## 6. First deploy

Deploy (Railway usually starts on its own after variables are saved). In **Deployments → View logs**, a healthy start looks like:

```
[start] Running database migrations...
[start] Starting PHP-FPM, Nginx and the scheduler...
```

Then open the generated domain. Migrations run automatically on every start.

## 7. Seed the data (once)

The database starts empty. Load categories, products and the demo accounts once, using one of these:

- **Railway CLI** (`npm i -g @railway/cli`, then `railway login`, `railway link`, `railway ssh`):
  `php artisan db:seed --force`
- **From your laptop:** Postgres service → **Variables** → copy `DATABASE_PUBLIC_URL`, then in the project folder (PowerShell):
  ```powershell
  $env:DB_CONNECTION="pgsql"; $env:DB_URL="<paste DATABASE_PUBLIC_URL>"; php artisan db:seed --force
  ```
  (Close that terminal afterwards so the variables don't linger.)

> ⚠️ **Change the demo passwords immediately.** The seeder creates `admin@`, `seller@` and `buyer@smartmarket.ph` with the password **`password`**. On a public site anyone could sign in as admin.
>
> - **Buyer / seller:** log in and change it under Settings (buyer) or Profile (seller).
> - **Admin:** there is no change-password screen, so set it from the same terminal/connection you seeded with (the new password must meet the app's rule: 8+ characters with a letter, a number and a symbol):
>   ```
>   php artisan tinker --execute "App\Models\User::where('email','admin@smartmarket.ph')->update(['password' => Hash::make('YOUR-NEW-PASSWORD')]);"
>   ```
> - Once Send Test Email works, turn on admin 2FA in Admin → Settings.

### Adding the 25 town demo sellers to an existing database

`db:seed` includes them. On a site that was already seeded, add just these (five verified sellers per town, five handicraft or delicacy products each):

```
php artisan db:seed --class=MunicipalSellersSeeder --force
```

The command prints the sellers' shared password **once** — write it down (or set `DEMO_SELLER_PASSWORD` in Railway → Variables first to choose it). Running it again changes nothing that already exists.

## 8. After it's live

- **PayMongo webhook:** in the PayMongo dashboard, point the webhook to `https://<your-domain>/webhooks/paymongo`.
- **Custom domain** (e.g. a subdomain such as `market.nemsudtr.online`; registered at Hostinger):
  1. App service → Settings → Networking → **+ Custom Domain**, then enter the domain. Railway shows a **CNAME** target (and sometimes a **TXT** verification record).
  2. In Hostinger hPanel → Domains → the domain → **DNS records**, add each record exactly as shown. For a subdomain, the CNAME **Name** is just the first part (e.g. `market`). **Don't touch the existing `@` record**, which serves whatever already runs on the bare domain.
  3. Once Railway shows the domain as active (HTTPS is issued automatically), set **`APP_URL=https://<the custom domain>`**. `${{RAILWAY_PUBLIC_DOMAIN}}` is the `…up.railway.app` address, so don't rely on it for a custom domain.
  4. Update the PayMongo webhook URL to the new domain.
  - Prefer a subdomain: a bare root domain needs a DNS provider that supports CNAME flattening/ALIAS records.
- **Backups:** Postgres service → **Backups** (if available on your plan). Or occasionally run `pg_dump` with `DATABASE_PUBLIC_URL` from a laptop.

## Optional: R2 instead of a volume

Use Cloudflare R2 (two buckets: public and private) if you want uploads stored outside Railway. Set `PUBLIC_UPLOAD_DISK=r2`, `PRIVATE_UPLOAD_DISK=r2_private` and the `R2_*` variables together, in one save (see `config/filesystems.php`). Do not attach the volume in that case.

## Troubleshooting

| Symptom | Likely cause |
|---|---|
| Deploy logs show `In Request.php line 343: Invalid URI.` | `APP_URL` is empty/invalid, usually because no domain was generated yet (`${{RAILWAY_PUBLIC_DOMAIN}}` is blank). Generate the domain, then Redeploy. |
| Deploy fails at the health check | Open the deploy logs. Usually a missing `APP_KEY` or a database URL that doesn't resolve (`DB_URL` reference typo). |
| Pages load without styling / mixed-content warnings | `APP_URL` isn't `https://…`. |
| Uploaded images disappear after a deploy | No volume attached at `/var/www/html/storage/app` (and R2 not configured). |
| Emails never arrive | `MAIL_MAILER` must be `resend` (SMTP is blocked on Hobby), and `RESEND_API_KEY` must be set. Check Admin → System Health → Email. |
