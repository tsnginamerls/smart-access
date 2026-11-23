<?php

use App\Http\Controllers\Admin\AdminBackupController;
use App\Http\Controllers\Admin\AdminDocumentController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Web\AdminSettingsController;
use App\Http\Controllers\Web\LocaleController;
use App\Http\Controllers\Web\ManualController;
use App\Http\Controllers\Web\MessageController;
use App\Http\Controllers\Web\PasswordResetController;
use App\Http\Controllers\Web\PaymentController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\SellerTermsController;
use App\Http\Controllers\Web\WebAuthController;
use Illuminate\Support\Facades\Route;

// Health check for Render (no DB, no view — just confirms PHP is alive)
Route::get('/health', fn () => response('OK', 200));

// UI language toggle (Bisaya / English), remembered in session
Route::get('/locale/{locale}', [LocaleController::class, 'switch'])->name('locale.switch');

// Public pages
Route::get('/', fn () => view('home'))->name('home');
Route::get('/marketplace/map', fn () => view('marketplace.map'))->name('marketplace.map');
Route::get('/products', fn () => view('catalog.index'))->name('catalog');
Route::get('/products/{product}', fn () => view('catalog.show'))->name('products.show');
Route::get('/verify/{qrCode}', [ProductController::class, 'verifyQr'])->name('products.verify-qr');
Route::get('/harvest-calendar', fn () => view('harvest.index'))->name('harvest.calendar');
Route::get('/terms', fn () => view('terms'))->name('terms');
// System manual (panel revision) — the user guide is public; the admin guide is under /admin.
Route::get('/help', [ManualController::class, 'user'])->name('help');
Route::get('/sellers/{seller}', function (\App\Models\Seller $seller) {
    // A suspended, banned or removed seller's page is gone with their listings.
    abort_unless($seller->user && ! $seller->user->trashed() && ! $seller->user->isBlocked(), 404);

    return view('sellers.profile', compact('seller'));
})->name('sellers.profile');

// Auth pages
Route::middleware('guest')->group(function () {
    Route::get('/login', fn () => view('auth.login'))->name('login');
    Route::post('/login', [WebAuthController::class, 'loginPost'])->name('login.post')->middleware('throttle:login');

    Route::get('/register', fn () => view('auth.register'))->name('register');
    Route::post('/register', [WebAuthController::class, 'registerPost'])->name('register.post')->middleware('throttle:register');

    Route::get('/register/seller', fn () => view('auth.register-seller'))->name('register.seller');
    Route::post('/register/seller', [WebAuthController::class, 'registerSellerPost'])->name('register.seller.post')->middleware('throttle:register');
    // Live "already registered?" check while filling in the form (registration-checks.js).
    Route::post('/register/check', [WebAuthController::class, 'registerCheck'])->name('register.check')->middleware('throttle:register-check');
    // A photo kept from this browser's last failed registration (App\Support\RegistrationUploads) — never another session's.
    Route::get('/register/saved/{form}/{field}/{index?}', function (\Illuminate\Http\Request $request, string $form, string $field, int $index = 0) {
        $meta = \App\Support\RegistrationUploads::find($request, $form, $field, $index);
        abort_unless($meta, 404);

        return \App\Support\RegistrationUploads::stream($meta);
    })->whereIn('form', ['buyer', 'seller'])->whereNumber('index')->name('register.saved-upload');

    Route::post('/otp/send', [WebAuthController::class, 'otpSendPost'])->name('otp.send')->middleware('throttle:otp-send');
    Route::post('/otp/verify', [WebAuthController::class, 'otpVerifyPost'])->name('otp.verify')->middleware('throttle:otp-verify');
    Route::post('/otp/cancel', [WebAuthController::class, 'otpCancel'])->name('otp.cancel');

    // Admin 2FA — the second step of login when SiteSetting::admin_2fa_enabled
    // is on and the account signing in has role=admin.
    Route::get('/2fa/verify', [WebAuthController::class, 'twoFactorVerifyForm'])->name('2fa.verify');
    Route::post('/2fa/verify', [WebAuthController::class, 'twoFactorVerifyPost'])->name('2fa.verify.post')->middleware('throttle:admin-2fa-verify');
    Route::post('/2fa/resend', [WebAuthController::class, 'twoFactorResendPost'])->name('2fa.resend')->middleware('throttle:admin-2fa-resend');
    Route::post('/2fa/resend-sms', [WebAuthController::class, 'twoFactorResendSmsPost'])->name('2fa.resend-sms')->middleware('throttle:admin-2fa-resend');

    // Rider sign-in, step 2: the 6-digit code emailed to the rider (RiderSignInCode).
    Route::get('/rider-code', [WebAuthController::class, 'riderCodeForm'])->name('rider-code.form');
    Route::post('/rider-code', [WebAuthController::class, 'riderCodePost'])->name('rider-code.verify')->middleware('throttle:rider-code-verify');
    Route::post('/rider-code/resend', [WebAuthController::class, 'riderCodeResend'])->name('rider-code.resend')->middleware('throttle:rider-code-resend');

    // Password reset via SMS OTP
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.forgot');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendOtp'])->name('password.forgot.send')->middleware('throttle:otp-send');
    Route::get('/reset-password', [PasswordResetController::class, 'showResetForm'])->name('password.reset.form');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.reset')->middleware('throttle:otp-verify');
});

// PayMongo webhook — no auth, no CSRF (external POST from PayMongo servers)
Route::post('/webhooks/paymongo', [PaymentController::class, 'webhook'])->name('webhooks.paymongo');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');

    // Messaging (buyers + sellers)
    Route::middleware('role:buyer,seller')->name('messages.')->prefix('messages')->group(function () {
        Route::get('/', fn () => view('messages.index'))->name('index');
        Route::get('/start/{user}', [MessageController::class, 'start'])->name('start');
        Route::get('/{conversation}', function (\App\Models\Conversation $conversation) {
            return view('messages.show', compact('conversation'));
        })->name('show');
    });

    // Buyer pages — rider accounts are delivery-only and get bounced back to
    // their rider dashboard (see NotRiderMiddleware).
    Route::middleware(['role:buyer', 'not_rider'])->name('buyer.')->group(function () {
        Route::get('/dashboard', fn () => view('buyer.dashboard'))->name('dashboard');
        Route::get('/notifications', fn () => view('buyer.notifications'))->name('notifications');
        Route::get('/cart', fn () => view('buyer.cart'))->name('cart');
        Route::get('/orders', fn () => view('buyer.orders'))->name('orders');
        Route::get('/settings', fn () => view('buyer.settings'))->name('settings');
        Route::get('/orders/{order}', fn (\App\Models\Order $order) => view('buyer.order-detail', compact('order')))->name('order-detail');
        Route::get('/orders/{order}/pay', [PaymentController::class, 'pay'])->name('pay');
        Route::get('/orders/{order}/payment-callback', [PaymentController::class, 'callback'])->name('payment.callback');
    });

    // Rider pages (panel feedback items 10-11) — is_rider is a flag on top
    // of an existing account, not a role, so this is gated by 'rider' (not
    // 'role:...'). See RiderMiddleware.
    Route::prefix('rider')->middleware('rider')->name('rider.')->group(function () {
        Route::get('/dashboard', fn () => view('rider.dashboard'))->name('dashboard');
        Route::get('/location', fn () => view('rider.location'))->name('location');
    });

    // Seller pages
    Route::prefix('seller')->middleware('role:seller')->name('seller.')->group(function () {
        // Pending approval page — accessible before approval
        Route::get('/pending', fn () => view('seller.pending', ['seller' => auth()->user()->seller]))->name('pending');

        // Seller Terms and Conditions — read/accept (outside seller.terms, which sends sellers here)
        Route::get('/terms', fn () => view('seller.terms'))->name('terms')->middleware('seller.approved');
        Route::post('/terms', [SellerTermsController::class, 'accept'])->name('terms.accept')->middleware('seller.approved');

        // All other seller pages require approval and the current terms accepted
        Route::middleware(['seller.approved', 'seller.terms'])->group(function () {
            Route::get('/dashboard', fn () => view('seller.dashboard'))->name('dashboard');
            Route::get('/notifications', fn () => view('seller.notifications'))->name('notifications');
            Route::get('/products', fn () => view('seller.products.index'))->name('products');
            Route::get('/products/create', fn () => view('seller.products.create'))->name('products.create');
            Route::get('/products/{product}/edit', fn () => view('seller.products.edit'))->name('products.edit');
            Route::get('/orders', fn () => view('seller.orders'))->name('orders');
            Route::get('/trends', fn () => view('seller.trends'))->name('trends');
            Route::get('/reviews', fn () => view('seller.reviews'))->name('reviews');
            Route::get('/reports', fn () => view('seller.reports'))->name('reports');
            Route::get('/reports/print', [ReportController::class, 'sellerPrint'])->name('reports.print');
            Route::get('/reports/export', [ReportController::class, 'sellerExport'])->name('reports.export');
            Route::get('/reports/pdf', [ReportController::class, 'sellerPdf'])->name('reports.pdf');
            Route::get('/reports/monthly', [ReportController::class, 'sellerMonthly'])->name('reports.monthly');
            Route::get('/profile', fn () => view('seller.profile'))->name('profile');
        });
    });

    // Admin pages
    Route::prefix('admin')->middleware('role:admin')->name('admin.')->group(function () {
        Route::get('/dashboard', fn () => view('admin.dashboard'))->name('dashboard');
        Route::get('/sellers', fn () => view('admin.sellers'))->name('sellers');
        Route::get('/buyers', fn () => view('admin.buyers'))->name('buyers');
        Route::get('/riders', fn () => view('admin.riders'))->name('riders');
        Route::get('/disputes', fn () => view('admin.disputes'))->name('disputes');
        Route::get('/accounts', fn () => view('admin.accounts'))->name('accounts');
        Route::get('/reviews', fn () => view('admin.reviews'))->name('reviews');
        Route::get('/commission', fn () => view('admin.commission'))->name('commission');
        Route::get('/terms', fn () => view('admin.terms'))->name('terms');
        Route::get('/inventory', fn () => view('admin.inventory'))->name('inventory');
        Route::get('/inventory/print', [ReportController::class, 'inventoryPrint'])->name('inventory.print');
        Route::get('/reports', fn () => view('admin.reports'))->name('reports');
        Route::get('/reports/print', [ReportController::class, 'adminPrint'])->name('reports.print');
        Route::get('/reports/export', [ReportController::class, 'adminExport'])->name('reports.export');
        Route::get('/reports/pdf', [ReportController::class, 'adminPdf'])->name('reports.pdf');
        Route::get('/manual', [ManualController::class, 'admin'])->name('manual');
        Route::get('/users/{user}/id-document', [AdminDocumentController::class, 'idDocument'])->name('users.id-document');
        Route::get('/users/{user}/id-document-back', [AdminDocumentController::class, 'idDocumentBack'])->name('users.id-document-back');
        Route::get('/users/{user}/selfie', [AdminDocumentController::class, 'selfie'])->name('users.selfie');
        Route::get('/users/{user}/liveness-frame/{index}', [AdminDocumentController::class, 'livenessFrame'])->name('users.liveness-frame')->whereNumber('index');
        Route::get('/users/{user}/rider-document/{type}', [AdminDocumentController::class, 'riderDocument'])->name('users.rider-document')->whereIn('type', ['license', 'or_cr']);
        Route::get('/analytics', fn () => view('admin.analytics'))->name('analytics');
        Route::get('/products', fn () => view('admin.products'))->name('products');
        Route::get('/audit-log', fn () => view('admin.audit-log'))->name('audit-log');
        Route::get('/settings', fn () => view('admin.settings'))->name('settings');
        Route::post('/settings/logo', [AdminSettingsController::class, 'uploadLogo'])->name('settings.logo.upload');
        Route::get('/backups', fn () => view('admin.backups'))->name('backups');
        Route::get('/backups/{filename}/download', [AdminBackupController::class, 'download'])->name('backups.download');
        Route::get('/system-health', fn () => view('admin.system-health'))->name('system-health');
        Route::get('/error-logs', fn () => view('admin.error-logs'))->name('error-logs');
    });
});
