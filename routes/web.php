<?php

use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Web\AdminSettingsController;
use App\Http\Controllers\Web\MessageController;
use App\Http\Controllers\Web\PasswordResetController;
use App\Http\Controllers\Web\PaymentController;
use App\Http\Controllers\Web\WebAuthController;
use Illuminate\Support\Facades\Route;

// Health check for Render (no DB, no view — just confirms PHP is alive)
Route::get('/health', fn () => response('OK', 200));

// TEMP: reads the raw, framework-independent debug log written by
// AdminSettingsController::uploadLogo() — see that method's docblock.
Route::get('/__diag/upload-debug-log', function () {
    $path = storage_path('logs/upload-debug.log');
    if (! file_exists($path)) {
        return response("no debug log file yet at {$path}", 200)->header('Content-Type', 'text/plain');
    }
    return response(file_get_contents($path), 200)->header('Content-Type', 'text/plain');
})->middleware(['auth', 'role:admin']);

// TEMP: isolates whether storage/logs is writable at all in production,
// independent of the upload flow — returns pass/fail + the actual PHP
// warning immediately in the response, rather than relying on the write
// itself succeeding to report back.
Route::get('/__diag/test-log-write', function () {
    $dir = storage_path('logs');
    $path = $dir . '/upload-debug.log';

    error_clear_last();
    $result = @file_put_contents($path, '[diag] test write ' . now() . "\n", FILE_APPEND | LOCK_EX);
    $err = error_get_last();

    return response()->json([
        'dir' => $dir,
        'dir_exists' => is_dir($dir),
        'dir_writable' => is_writable($dir),
        'dir_owner' => function_exists('posix_getpwuid') ? (posix_getpwuid(fileowner($dir))['name'] ?? fileowner($dir)) : fileowner($dir),
        'php_process_uid' => function_exists('posix_geteuid') ? posix_geteuid() : null,
        'php_process_user' => function_exists('posix_getpwuid') ? (posix_getpwuid(posix_geteuid())['name'] ?? null) : null,
        'file_exists_before' => file_exists($path),
        'write_result' => $result,
        'write_error' => $err,
    ]);
})->middleware(['auth', 'role:admin']);

// TEMP: bare-bones multipart upload acceptor, no business logic, no other
// middleware beyond auth — isolates whether ANY route accepting a file
// upload fails with the same real-world image, or whether it's specific
// to AdminSettingsController::uploadLogo(). Every line is wrapped so we
// get a JSON answer back even if something explodes mid-way.
Route::post('/__diag/generic-upload-test', function (\Illuminate\Http\Request $request) {
    $out = [
        'reached_closure' => true,
        'content_length_header' => $request->header('Content-Length'),
        'has_file' => $request->hasFile('file'),
    ];

    if ($request->hasFile('file')) {
        $file = $request->file('file');
        $out['file_is_valid'] = $file->isValid();
        $out['file_error_code'] = $file->getError();
        $out['file_size_bytes'] = $file->getSize();
        $out['file_mime'] = $file->getMimeType();
        $out['file_real_path_exists'] = $file->getRealPath() ? file_exists($file->getRealPath()) : false;

        try {
            $path = $file->store('branding-diag', 'public');
            $out['store_succeeded'] = true;
            $out['store_path'] = $path;
            \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
        } catch (\Throwable $e) {
            $out['store_succeeded'] = false;
            $out['store_error'] = get_class($e) . ': ' . $e->getMessage();
        }
    }

    return response()->json($out);
})->middleware(['auth', 'role:admin']);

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
        Route::post('/settings/logo', [AdminSettingsController::class, 'uploadLogo'])->name('settings.logo.upload');
        Route::get('/system-health', fn () => view('admin.system-health'))->name('system-health');
        Route::get('/error-logs', fn () => view('admin.error-logs'))->name('error-logs');
    });
});
