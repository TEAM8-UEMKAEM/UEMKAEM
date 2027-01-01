
<?php

use App\Http\Controllers\Buyer\CartController;
use App\Http\Controllers\Buyer\CheckoutController;
use App\Http\Controllers\Buyer\OrderDisputeController;
use App\Http\Controllers\Buyer\OrderReviewController;
use App\Http\Controllers\Buyer\OrderTrackingController;
use App\Http\Controllers\Buyer\ProductController;
use App\Http\Controllers\Buyer\WishlistController;
use Illuminate\Support\Facades\Route;

// ==========================================
// PRODUCT ROUTES
// ==========================================

Route::get('/products', [ProductController::class, 'index'])
    ->name('buyer.products.index');

Route::get('/produk', [ProductController::class, 'index'])
    ->name('products.index');

Route::get('/products/{product}', [ProductController::class, 'show'])
    ->name('buyer.products.show');

Route::get('/produk/{product}', [ProductController::class, 'show'])
    ->name('products.show');

// ==========================================
// AUTHENTICATED BUYER ROUTES
// ==========================================

Route::middleware('auth')->group(function () {

    // ==========================================
    // PBI #29 - SHOPPING CART
    // ==========================================

    Route::get('/cart', [CartController::class, 'index'])
        ->name('buyer.cart.index');

    Route::post('/cart/{product}', [CartController::class, 'store'])
        ->name('buyer.cart.store');

    Route::patch('/cart/{product}', [CartController::class, 'update'])
        ->name('buyer.cart.update');

    Route::delete('/cart/{product}', [CartController::class, 'destroy'])
        ->name('buyer.cart.destroy');

    // ==========================================
    // PBI #30 - CHECKOUT
    // ==========================================

    Route::get('/checkout', [CheckoutController::class, 'index'])
        ->name('buyer.checkout.index');

    Route::post('/checkout', [CheckoutController::class, 'store'])
        ->name('buyer.checkout.store');

    // ==========================================
    // WISHLIST
    // ==========================================

    Route::get('/wishlist', [WishlistController::class, 'index'])
        ->name('wishlist.index');

    Route::post('/wishlist/toggle/{product}', [WishlistController::class, 'toggle'])
        ->name('wishlist.toggle');

    // ==========================================
    // PBI #27 - TRACK ORDER STATUS & CONFIRM RECEIPT
    // ==========================================

    Route::get('/orders', [OrderTrackingController::class, 'index'])
        ->name('buyer.orders.index');

    Route::get('/pesanan', [OrderTrackingController::class, 'index'])
        ->name('orders.index');

    Route::get('/orders/{order}', [OrderTrackingController::class, 'show'])
        ->whereNumber('order')
        ->name('buyer.orders.show');

    Route::get('/pesanan/{order}', [OrderTrackingController::class, 'show'])
        ->whereNumber('order')
        ->name('orders.show');

    Route::match(['post', 'patch'], '/orders/{order}/confirm-receipt', [OrderTrackingController::class, 'confirmReceipt'])
        ->whereNumber('order')
        ->name('buyer.orders.confirm-receipt');

    Route::match(['post', 'patch'], '/pesanan/{order}/confirm-receipt', [OrderTrackingController::class, 'confirmReceipt'])
        ->whereNumber('order')
        ->name('orders.confirm-receipt');

    // ==========================================
    // PBI #28 - RATE, REVIEW & SUBMIT DISPUTE
    // ==========================================

    Route::get('/orders/{order}/reviews', [OrderReviewController::class, 'show'])
        ->whereNumber('order')
        ->name('buyer.orders.reviews.show');

    Route::post('/orders/{order}/reviews', [OrderReviewController::class, 'store'])
        ->whereNumber('order')
        ->name('buyer.orders.reviews.store');

    Route::get('/orders/{order}/dispute', [OrderDisputeController::class, 'show'])
        ->whereNumber('order')
        ->name('buyer.orders.dispute.show');

    Route::post('/orders/{order}/dispute', [OrderDisputeController::class, 'store'])
        ->whereNumber('order')
        ->name('buyer.orders.dispute.store');

    Route::get('/orders/{order}/dispute/evidence/{index}', [OrderDisputeController::class, 'evidence'])
        ->whereNumber('order')
        ->whereNumber('index')
        ->name('buyer.orders.dispute.evidence');
});
