# ============================================================
#  Smart Market — New Machine Setup Script
#  Run this in PowerShell from the project root folder:
#  PS> .\setup.ps1
# ============================================================

Write-Host ""
Write-Host "============================================" -ForegroundColor Cyan
Write-Host "   Smart Market — Setup Script" -ForegroundColor Cyan
Write-Host "============================================" -ForegroundColor Cyan
Write-Host ""

# ── 1. Check required tools ──────────────────────────────────
Write-Host "[ 1/7 ] Checking required tools..." -ForegroundColor Yellow

$missing = @()

if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    $missing += "PHP (install Laravel Herd from https://herd.laravel.com)"
}
if (-not (Get-Command composer -ErrorAction SilentlyContinue)) {
    $missing += "Composer (install from https://getcomposer.org)"
}
if (-not (Get-Command node -ErrorAction SilentlyContinue)) {
    $missing += "Node.js (install from https://nodejs.org)"
}
if (-not (Get-Command npm -ErrorAction SilentlyContinue)) {
    $missing += "npm (comes with Node.js)"
}

if ($missing.Count -gt 0) {
    Write-Host ""
    Write-Host "MISSING REQUIREMENTS — install these first:" -ForegroundColor Red
    foreach ($m in $missing) {
        Write-Host "  ✗  $m" -ForegroundColor Red
    }
    Write-Host ""
    Write-Host "After installing, re-run this script." -ForegroundColor Yellow
    exit 1
}

$phpVer  = (php -r "echo PHP_VERSION;") 2>$null
$nodeVer = (node --version) 2>$null
$npmVer  = (npm --version) 2>$null

Write-Host "  ✓  PHP    $phpVer" -ForegroundColor Green
Write-Host "  ✓  Node   $nodeVer" -ForegroundColor Green
Write-Host "  ✓  npm    $npmVer" -ForegroundColor Green

# ── 2. Copy .env ──────────────────────────────────────────────
Write-Host ""
Write-Host "[ 2/7 ] Setting up environment file..." -ForegroundColor Yellow

if (-not (Test-Path ".env")) {
    if (Test-Path ".env.example") {
        Copy-Item ".env.example" ".env"
        Write-Host "  ✓  .env created from .env.example" -ForegroundColor Green
    } else {
        # Create a minimal .env
        $envContent = @"
APP_NAME="Smart Market"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_PH

LOG_CHANNEL=stack
LOG_LEVEL=debug

DB_CONNECTION=sqlite

SESSION_DRIVER=database
SESSION_LIFETIME=120

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
CACHE_STORE=database

VITE_APP_NAME="${APP_NAME}"

SEMAPHORE_API_KEY=
SEMAPHORE_SENDER_NAME=SmartMkt

PAYMONGO_SECRET_KEY=
PAYMONGO_PUBLIC_KEY=
PAYMONGO_WEBHOOK_SECRET=
"@
        $envContent | Out-File -FilePath ".env" -Encoding utf8
        Write-Host "  ✓  .env created with default settings" -ForegroundColor Green
    }
} else {
    Write-Host "  ✓  .env already exists — skipping" -ForegroundColor Green
}

# ── 3. Install PHP dependencies ───────────────────────────────
Write-Host ""
Write-Host "[ 3/7 ] Installing PHP dependencies (composer)..." -ForegroundColor Yellow
composer config platform.php 8.4.0 2>$null
composer install --no-interaction --prefer-dist 2>&1 | Where-Object { $_ -match "Installing|Generating|Nothing" }
if ($LASTEXITCODE -eq 0) {
    Write-Host "  ✓  Composer packages installed" -ForegroundColor Green
} else {
    Write-Host "  ✗  Composer install failed. Check errors above." -ForegroundColor Red
    exit 1
}

# ── 4. Generate app key ───────────────────────────────────────
Write-Host ""
Write-Host "[ 4/7 ] Generating application key..." -ForegroundColor Yellow
$currentKey = (Select-String -Path ".env" -Pattern "APP_KEY=base64").Line
if (-not $currentKey) {
    php artisan key:generate --ansi 2>&1 | Out-Null
    Write-Host "  ✓  App key generated" -ForegroundColor Green
} else {
    Write-Host "  ✓  App key already set — skipping" -ForegroundColor Green
}

# ── 5. Set up database ────────────────────────────────────────
Write-Host ""
Write-Host "[ 5/7 ] Setting up SQLite database..." -ForegroundColor Yellow

if (-not (Test-Path "database\database.sqlite")) {
    New-Item -ItemType File -Path "database\database.sqlite" | Out-Null
    Write-Host "  ✓  SQLite file created" -ForegroundColor Green
} else {
    Write-Host "  ✓  SQLite file already exists" -ForegroundColor Green
}

Write-Host "  →  Running migrations..." -ForegroundColor Gray
php artisan migrate --force 2>&1 | Where-Object { $_ -match "Migrating|Migrated|Nothing" }

Write-Host "  →  Seeding database with demo data..." -ForegroundColor Gray
php artisan db:seed --force 2>&1 | Where-Object { $_ -match "Seeding|Seeded|Database" }

Write-Host "  ✓  Database ready" -ForegroundColor Green

# ── 6. Storage link ───────────────────────────────────────────
Write-Host ""
Write-Host "[ 6/7 ] Creating storage link..." -ForegroundColor Yellow
php artisan storage:link 2>&1 | Out-Null
Write-Host "  ✓  Storage linked" -ForegroundColor Green

# ── 7. Install and build frontend ─────────────────────────────
Write-Host ""
Write-Host "[ 7/7 ] Installing Node packages and building assets..." -ForegroundColor Yellow
npm install --silent 2>&1 | Out-Null
if ($LASTEXITCODE -ne 0) {
    Write-Host "  ✗  npm install failed." -ForegroundColor Red
    exit 1
}
npm run build 2>&1 | Where-Object { $_ -match "built|error|Error" }
if ($LASTEXITCODE -eq 0) {
    Write-Host "  ✓  Frontend assets built" -ForegroundColor Green
} else {
    Write-Host "  ✗  Build failed. Check errors above." -ForegroundColor Red
    exit 1
}

# ── Done ──────────────────────────────────────────────────────
Write-Host ""
Write-Host "============================================" -ForegroundColor Green
Write-Host "   Setup Complete!" -ForegroundColor Green
Write-Host "============================================" -ForegroundColor Green
Write-Host ""
Write-Host "Demo login credentials:" -ForegroundColor Cyan
Write-Host "  Admin  → admin@smartmarket.ph  / password" -ForegroundColor White
Write-Host "  Seller → seller@smartmarket.ph / password" -ForegroundColor White
Write-Host "  Buyer  → buyer@smartmarket.ph  / password" -ForegroundColor White
Write-Host ""
Write-Host "To start the app:" -ForegroundColor Cyan
Write-Host "  Option A — Laravel Herd (recommended):" -ForegroundColor White
Write-Host "     Open Herd, the site is auto-served at http://Smart_Market.test" -ForegroundColor Gray
Write-Host ""
Write-Host "  Option B — Manual server:" -ForegroundColor White
Write-Host "     Run in TWO separate terminals:" -ForegroundColor Gray
Write-Host "     Terminal 1:  php artisan serve" -ForegroundColor Gray
Write-Host "     Terminal 2:  npm run dev" -ForegroundColor Gray
Write-Host "     Then open:   http://localhost:8000" -ForegroundColor Gray
Write-Host ""
Write-Host "  Fill in .env API keys when ready:" -ForegroundColor Yellow
Write-Host "     SEMAPHORE_API_KEY   — for SMS / OTP login" -ForegroundColor Gray
Write-Host "     PAYMONGO_SECRET_KEY — for GCash payments" -ForegroundColor Gray
Write-Host "     PAYMONGO_PUBLIC_KEY — for GCash payments" -ForegroundColor Gray
Write-Host ""
