<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DisputeController as AdminDisputeController;
use App\Http\Controllers\Admin\MaterialController as AdminMaterialController;
use App\Http\Controllers\Admin\PaymentVerificationController;
use App\Http\Controllers\Admin\PayoutController as AdminPayoutController;
use App\Http\Controllers\Admin\PriceRuleController as AdminPriceRuleController;
use App\Http\Controllers\Admin\RegionController as AdminRegionController;
use App\Http\Controllers\Admin\RevenueShareController as AdminRevenueShareController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Api\PriceCheckController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Buyer\OrderPaymentController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PriceGuideController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// ==================================================
// HALAMAN PUBLIK
// ==================================================

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/produk', [ProductController::class, 'index'])
    ->name('products.index');

Route::get('/kategori', [CategoryController::class, 'index'])
    ->name('categories.index');

Route::get('/panduan-harga', [PriceGuideController::class, 'index'])
    ->name('price-guide');

Route::get('/api/v1/price-check', PriceCheckController::class)
    ->middleware('throttle:60,1')
    ->name('api.price-check');

// ==================================================
// LOGIN DAN LOGOUT
// ==================================================

Route::get('/login', [LoginController::class, 'show'])
    ->name('login')
    ->middleware('guest');

Route::post('/login', [LoginController::class, 'store'])
    ->name('login.store')
    ->middleware(['guest', 'throttle:5,1']);

Route::post('/logout', [LoginController::class, 'destroy'])
    ->name('logout')
    ->middleware('auth');

// ==================================================
// DASHBOARD
// ==================================================

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware('admin')->name('dashboard');

Route::get('/account', function () {
    return view('account');
})->name('account');

// ==================================================
// PANEL ADMIN
// ==================================================

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {

        Route::get('/', fn () => redirect()->route('admin.categories.index'))
            ->name('home');

        // Data master
        $masters = [
            'categories' => AdminCategoryController::class,
            'materials'  => AdminMaterialController::class,
            'regions'    => AdminRegionController::class,
        ];

        foreach ($masters as $name => $controller) {
            Route::patch("{$name}/{id}/toggle", [$controller, 'toggle'])
                ->name("{$name}.toggle");

            Route::resource($name, $controller)
                ->except(['destroy']);
        }

        // Aturan harga
        Route::patch('price-rules/{id}/toggle', [
            AdminPriceRuleController::class,
            'toggle'
        ])->name('price-rules.toggle');

        Route::resource('price-rules', AdminPriceRuleController::class)
            ->except(['destroy']);

        // Pengaturan
        Route::get('settings', [AdminSettingController::class, 'edit'])
            ->name('settings.edit');

        Route::put('settings', [AdminSettingController::class, 'update'])
            ->name('settings.update');

        // PBI #40 - Revenue share
        Route::get('revenue-shares', [
            AdminRevenueShareController::class,
            'index'
        ])->name('revenue-shares.index');

        Route::get('revenue-shares/{revenueShare}', [
            AdminRevenueShareController::class,
            'show'
        ])->name('revenue-shares.show');

        Route::post('orders/{order}/complete', [
            AdminRevenueShareController::class,
            'completeOrder'
        ])->name('orders.complete');

        Route::post('orders/{order}/recalculate-revenue', [
            AdminRevenueShareController::class,
            'recalculate'
        ])->name('orders.recalculate-revenue');

        // PBI #41 - Payout artisan
        Route::get('payouts', [
            AdminPayoutController::class,
            'index'
        ])->name('payouts.index');

        Route::get('payouts/create', [
            AdminPayoutController::class,
            'create'
        ])->name('payouts.create');

        Route::post('payouts', [
            AdminPayoutController::class,
            'store'
        ])->name('payouts.store');

        Route::get('payouts/{payout}', [
            AdminPayoutController::class,
            'show'
        ])->name('payouts.show');

        Route::post('payouts/{payout}/transfer', [
            AdminPayoutController::class,
            'recordTransfer'
        ])->name('payouts.transfer');

        Route::post('payouts/{payout}/reject', [
            AdminPayoutController::class,
            'reject'
        ])->name('payouts.reject');

        // PBI #42 - Penyelesaian dispute
        Route::get('disputes', [
            AdminDisputeController::class,
            'index'
        ])->name('disputes.index');

        Route::get('disputes/{dispute}', [
            AdminDisputeController::class,
            'show'
        ])->name('disputes.show');

        Route::get('disputes/{dispute}/evidence/{index}', [
            AdminDisputeController::class,
            'evidence'
        ])->whereNumber('index')
            ->name('disputes.evidence');

        Route::patch('disputes/{dispute}/review', [
            AdminDisputeController::class,
            'review'
        ])->name('disputes.review');

        Route::post('disputes/{dispute}/resolve', [
            AdminDisputeController::class,
            'resolve'
        ])->name('disputes.resolve');

        // PBI #32 - Verifikasi pembayaran
        Route::get('payments/pending', [
            PaymentVerificationController::class,
            'index'
        ])->name('payments.pending');

        Route::post('payments/{payment}/verify', [
            PaymentVerificationController::class,
            'verify'
        ])->name('payments.verify');

        // Audit log
        Route::get('audit-logs', [
            AuditLogController::class,
            'index'
        ])->name('audit-logs.index');
    });

// ==================================================
// PEMBAYARAN BUYER (PBI #31)
// ==================================================

Route::middleware('auth')->group(function () {

    Route::get('/orders/{order}/payment', [
        OrderPaymentController::class,
        'show'
    ])->name('buyer.orders.payment.show');

    Route::post('/orders/{order}/payment', [
        OrderPaymentController::class,
        'store'
    ])->name('buyer.orders.payment.store');

});

// ==================================================
// GAMBAR KATEGORI
// ==================================================

Route::get('/kategori/{id}/image', function ($id) {

    $category = DB::table('categories')
        ->where('id', $id)
        ->first();

    if (!$category || !$category->image) {
        abort(404);
    }

    $image = $category->image;

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->buffer($image);

    return response($image)
        ->header('Content-Type', $mimeType)
        ->header('Cache-Control', 'public, max-age=86400');

})->name('categories.image');

// ==================================================
// ROUTE BUYER DAN ARTISAN
// ==================================================

require __DIR__ . '/buyer.php';
require __DIR__ . '/artisan.php';
