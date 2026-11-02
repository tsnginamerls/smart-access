<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\HarvestCalendarController;
use App\Http\Controllers\Seller\SellerProductController;
use App\Http\Controllers\Seller\SellerOrderController;
use App\Http\Controllers\Seller\SellerDashboardController;
use App\Http\Controllers\Admin\AdminSellerController;
use App\Http\Controllers\Admin\AdminAnalyticsController;
use App\Http\Controllers\Admin\AdminProductController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('otp/send', [AuthController::class, 'sendOtp'])->middleware('throttle:otp-send');
    Route::post('otp/verify', [AuthController::class, 'verifyOtp'])->middleware('throttle:otp-verify');
});

Route::get('products', [ProductController::class, 'index']);
Route::get('products/recently-viewed', [ProductController::class, 'recentlyViewed']);
Route::get('products/{product}', [ProductController::class, 'show']);
Route::get('harvest-calendar/{product}', [HarvestCalendarController::class, 'show']);
Route::get('marketplace/map', [\App\Http\Controllers\Api\MarketplaceController::class, 'mapData']);
Route::get('sellers/{seller}', [\App\Http\Controllers\Api\MarketplaceController::class, 'sellerProfile']);
Route::get('products/{product}/recommendations', [ProductController::class, 'recommendations']);

// External-scheduler trigger for Laravel's own scheduler — see CronController.
Route::post('cron/run-scheduler', [\App\Http\Controllers\Api\CronController::class, 'runScheduler'])
    ->middleware('throttle:30,1');

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);

    // Cart (buyers only — admins/sellers shop with a separate buyer account)
    Route::middleware(['role:buyer', 'not_rider'])->group(function () {
        Route::get('cart', [CartController::class, 'index']);
        Route::post('cart', [CartController::class, 'store']);
        Route::put('cart/{cartItem}', [CartController::class, 'update']);
        Route::delete('cart/{cartItem}', [CartController::class, 'destroy']);
    });

    // Orders (buyers)
    Route::middleware(['role:buyer', 'not_rider'])->group(function () {
        Route::post('orders', [OrderController::class, 'store']);
        Route::get('orders', [OrderController::class, 'index']);
        Route::get('orders/{order}', [OrderController::class, 'show']);
        Route::post('orders/{order}/cancel', [OrderController::class, 'cancel']);
    });

    // Harvest alerts (buyers)
    Route::post('harvest-alerts/{product}', [HarvestCalendarController::class, 'subscribe']);
    Route::delete('harvest-alerts/{product}', [HarvestCalendarController::class, 'unsubscribe']);

    // Seller routes
    // Same gates as the seller pages: LGU-verified and the current Terms accepted.
    Route::prefix('seller')->middleware(['role:seller', 'seller.approved', 'seller.terms'])->group(function () {
        Route::get('dashboard', [SellerDashboardController::class, 'index']);
        Route::put('capacity', [SellerDashboardController::class, 'updateCapacity']);
        Route::put('profile', [SellerDashboardController::class, 'updateProfile']);
        Route::apiResource('products', SellerProductController::class)->names('seller.products');
        Route::get('orders', [SellerOrderController::class, 'index']);
        Route::put('orders/{orderItem}/status', [SellerOrderController::class, 'updateStatus']);
        Route::get('trends', [SellerDashboardController::class, 'trends']);
    });

    // Reviews
    Route::post('products/{product}/reviews', [\App\Http\Controllers\Api\ReviewController::class, 'store']);

    // Admin routes
    Route::prefix('admin')->middleware('role:admin')->group(function () {
        Route::get('sellers', [AdminSellerController::class, 'index']);
        Route::put('sellers/{seller}/verify', [AdminSellerController::class, 'verify']);
        Route::put('sellers/{seller}/unverify', [AdminSellerController::class, 'unverify']);
        Route::get('analytics', [AdminAnalyticsController::class, 'index']);
        Route::get('products', [AdminProductController::class, 'index']);
        Route::put('products/{product}/featured', [AdminProductController::class, 'toggleFeatured']);
        Route::put('products/{product}/verify-seal', [AdminProductController::class, 'verifySeal']);
    });
});
