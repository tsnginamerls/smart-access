<?php

use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Web\MessageController;
use App\Http\Controllers\Web\PasswordResetController;
use App\Http\Controllers\Web\PaymentController;
use App\Http\Controllers\Web\WebAuthController;
use Illuminate\Support\Facades\Route;

// Health check for Render (no DB, no view — just confirms PHP is alive)
Route::get('/health', fn () => response('OK', 200));

// TEMP: returns a genuinely valid signed Livewire upload URL for THIS server
// (the prefix/signature are derived from this server's own APP_KEY, so a
// URL generated locally is meaningless against production and vice versa).
Route::get('/__diag/signed-upload-url', function () {
    return response()->json([
        'url' => \Livewire\Facades\GenerateSignedUploadUrlFacade::forLocal(),
    ]);
})->middleware(['auth', 'role:admin']);

// TEMP: replicates Livewire's exact throttle:60,1 middleware to test whether
// the file-cache rate limiter's lock acquisition is what's hanging.
Route::get('/__diag/throttle-test', function () {
    $t0 = microtime(true);
    return response()->json([
        'reached_handler_after' => round((microtime(true) - LARAVEL_START) * 1000, 1) . 'ms',
        'cache_default' => config('cache.default'),
    ]);
})->middleware('throttle:60,1');

// TEMP diagnostic route — times raw file I/O to isolate a production upload hang.
// Remove once the logo upload issue is resolved.
Route::get('/__diag/write-test', function () {
    $t0 = microtime(true);
    $out = ['php_start_to_route' => round((microtime(true) - LARAVEL_START) * 1000, 1) . 'ms'];

    $t1 = microtime(true);
    \Illuminate\Support\Facades\Storage::disk('public')->put('branding/__diag.txt', 'diag-' . time());
    $out['storage_disk_public_write'] = round((microtime(true) - $t1) * 1000, 1) . 'ms';

    $t2 = microtime(true);
    $exists = \Illuminate\Support\Facades\Storage::disk('public')->exists('branding/__diag.txt');
    $out['storage_disk_public_read_check'] = round((microtime(true) - $t2) * 1000, 1) . 'ms';
    $out['read_check_result'] = $exists;

    $t3 = microtime(true);
    \Illuminate\Support\Facades\Storage::disk('public')->delete('branding/__diag.txt');
    $out['storage_disk_public_delete'] = round((microtime(true) - $t3) * 1000, 1) . 'ms';

    $t4 = microtime(true);
    $tmpDir = storage_path('app/livewire-tmp');
    $out['livewire_tmp_dir_exists'] = is_dir($tmpDir);
    $out['livewire_tmp_dir_writable'] = is_dir($tmpDir) ? is_writable($tmpDir) : 'dir does not exist';
    if (! is_dir($tmpDir)) {
        @mkdir($tmpDir, 0775, true);
        $out['livewire_tmp_dir_created'] = is_dir($tmpDir);
    }
    $out['livewire_tmp_check_time'] = round((microtime(true) - $t4) * 1000, 1) . 'ms';

    $out['total_time'] = round((microtime(true) - $t0) * 1000, 1) . 'ms';

    return response()->json($out);
});

// TEMP: accepts a real multipart file upload to test PHP's own native upload
// handling (a different code path than the GET-based diag route above).
Route::post('/__diag/upload-test', function (\Illuminate\Http\Request $request) {
    $t0 = microtime(true);
    $out = [
        'php_upload_tmp_dir_ini' => ini_get('upload_tmp_dir') ?: '(not set — using OS default)',
        'sys_get_temp_dir'       => sys_get_temp_dir(),
        'sys_temp_writable'      => is_writable(sys_get_temp_dir()),
        'has_file'               => $request->hasFile('file'),
    ];

    if ($request->hasFile('file')) {
        $file = $request->file('file');
        $out['file_valid'] = $file->isValid();
        $out['file_size_kb'] = round($file->getSize() / 1024, 1);
        $out['file_error_code'] = $file->getError();

        $t1 = microtime(true);
        $path = $file->store('branding', 'public');
        $out['store_time'] = round((microtime(true) - $t1) * 1000, 1) . 'ms';
        \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
    }

    $out['total_time'] = round((microtime(true) - $t0) * 1000, 1) . 'ms';

    return response()->json($out);
});

// Public pages
Route::get('/', fn () => view('home'))->name('home');
Route::get('/marketplace/map', fn () => view('marketplace.map'))->name('marketplace.map');
Route::get('/products', fn () => view('catalog.index'))->name('catalog');
Route::get('/products/{product}', fn () => view('catalog.show'))->name('products.show');
Route::get('/verify/{qrCode}', [ProductController::class, 'verifyQr'])->name('products.verify-qr');
Route::get('/impact', fn () => view('impact'))->name('impact');
Route::get('/harvest-calendar', fn () => view('harvest.index'))->name('harvest.calendar');
Route::get('/barangays', fn () => view('barangays.index'))->name('barangays');
Route::get('/sellers/{seller}', fn (\App\Models\Seller $seller) => view('sellers.profile', compact('seller')))->name('sellers.profile');

// Auth pages
Route::middleware('guest')->group(function () {
    Route::get('/login', fn () => view('auth.login'))->name('login');
    Route::post('/login', [WebAuthController::class, 'loginPost'])->name('login.post')->middleware('throttle:login');

    Route::get('/register', fn () => view('auth.register'))->name('register');
    Route::post('/register', [WebAuthController::class, 'registerPost'])->name('register.post')->middleware('throttle:register');

    Route::get('/register/seller', fn () => view('auth.register-seller'))->name('register.seller');
    Route::post('/register/seller', [WebAuthController::class, 'registerSellerPost'])->name('register.seller.post')->middleware('throttle:register');

    Route::post('/otp/send', [WebAuthController::class, 'otpSendPost'])->name('otp.send')->middleware('throttle:otp-send');
    Route::post('/otp/verify', [WebAuthController::class, 'otpVerifyPost'])->name('otp.verify')->middleware('throttle:otp-verify');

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

    // Buyer pages
    Route::middleware('role:buyer')->name('buyer.')->group(function () {
        Route::get('/dashboard', fn () => view('buyer.dashboard'))->name('dashboard');
        Route::get('/cart', fn () => view('buyer.cart'))->name('cart');
        Route::get('/wishlist', fn () => view('buyer.wishlist'))->name('wishlist');
        Route::get('/orders', fn () => view('buyer.orders'))->name('orders');
        Route::get('/orders/{order}', fn (\App\Models\Order $order) => view('buyer.order-detail', compact('order')))->name('order-detail');
        Route::get('/orders/{order}/pay', [PaymentController::class, 'pay'])->name('pay');
        Route::get('/orders/{order}/payment-callback', [PaymentController::class, 'callback'])->name('payment.callback');
    });

    // Seller pages
    Route::prefix('seller')->middleware('role:seller')->name('seller.')->group(function () {
        // Pending approval page — accessible before approval
        Route::get('/pending', fn () => view('seller.pending'))->name('pending');

        // All other seller pages require approval
        Route::middleware('seller.approved')->group(function () {
            Route::get('/dashboard', fn () => view('seller.dashboard'))->name('dashboard');
            Route::get('/products', fn () => view('seller.products.index'))->name('products');
            Route::get('/products/create', fn () => view('seller.products.create'))->name('products.create');
            Route::get('/products/{product}/edit', fn () => view('seller.products.edit'))->name('products.edit');
            Route::get('/orders', fn () => view('seller.orders'))->name('orders');
            Route::get('/trends', fn () => view('seller.trends'))->name('trends');
            Route::get('/profile', fn () => view('seller.profile'))->name('profile');
        });
    });

    // Admin pages
    Route::prefix('admin')->middleware('role:admin')->name('admin.')->group(function () {
        Route::get('/dashboard', fn () => view('admin.dashboard'))->name('dashboard');
        Route::get('/sellers', fn () => view('admin.sellers'))->name('sellers');
        Route::get('/analytics', fn () => view('admin.analytics'))->name('analytics');
        Route::get('/products', fn () => view('admin.products'))->name('products');
        Route::get('/audit-log', fn () => view('admin.audit-log'))->name('audit-log');
        Route::get('/settings', fn () => view('admin.settings'))->name('settings');
        Route::get('/system-health', fn () => view('admin.system-health'))->name('system-health');
        Route::get('/error-logs', fn () => view('admin.error-logs'))->name('error-logs');
    });
});
