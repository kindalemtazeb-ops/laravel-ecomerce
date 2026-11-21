<?php

use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\VendorController as AdminVendorController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VendorRegisterController;
use App\Http\Controllers\WishlistController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;

/*
|--------------------------------------------------------------------------
| Web Routes - HabeshaCart Platform
|--------------------------------------------------------------------------
*/

// ðŸŒ 0. á‹¨á‰‹áŠ•á‰‹ áˆ˜á‰€á‹¨áˆªá‹« áˆ«á‹á‰µ (Language Switcher Route)
Route::get('lang/{locale}', function ($locale) {
    abort_unless(array_key_exists($locale, config('app.supported_locales', [])), 404);

    Session::put('locale', $locale);

    return redirect()->back();
})->name('change.lang');

// 1. ðŸŒ á‹‹áŠ“á‹ áˆ˜áŠáˆ» áŒˆáŒ½ (áˆ†áˆá”áŒ… - áŠ¨ Search áŠ¥áŠ“ Category áˆ›áŒ£áˆªá‹«á‹Žá‰½ áŒ‹áˆ­)
Route::get('/', [HomeController::class, 'index'])->name('home');

// 2. á‹¨áˆ±á‰ áŠ áŒ á‰ƒáˆ‹á‹­ áŒˆáŒ¾á‰½ (Shop / Products Index)
Route::get('/shop', [HomeController::class, 'index'])->name('products.index');
Route::get('/store', [HomeController::class, 'index'])->name('shop.index');
Route::get('/product/{product:slug}', [ProductController::class, 'show'])->name('product.show');

// 3. á‹¨ Shopping Cart (á‹¨áŒá‹¢ á‰…áˆ­áŒ«á‰µ) áˆ«á‹á‰¶á‰½
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add/{id}', [CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/update/{id}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/remove/{id}', [CartController::class, 'remove'])->name('cart.remove');

// 4. á‹¨áŠáŒ‹á‹´ áˆá‹áŒˆá‰£ áˆ«á‹á‰¶á‰½ (Public & Auth)
Route::get('/vendor/register', [VendorRegisterController::class, 'showRegisterForm'])->name('vendor.register');
Route::post('/vendor/register', [VendorRegisterController::class, 'register'])->name('vendor.register.submit');

Route::middleware('auth')->group(function () {
    Route::get('/vendor/payment', [VendorRegisterController::class, 'showPaymentForm'])->name('vendor.payment');
    Route::post('/vendor/payment', [VendorRegisterController::class, 'submitPayment'])->name('vendor.payment.submit');
});

// 5. Checkout, Payment & User Orders
Route::middleware(['auth'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/payment/success/{order}', [CheckoutController::class, 'success'])->name('payment.success');

    // User Order History
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
});

// 6. Dashboard (á‰  Role áˆ˜áˆ°áˆ¨á‰µ á‹ˆá‹° á‰µáŠ­áŠ­áˆˆáŠ›á‹ á‹³áˆ½á‰¦áˆ­á‹µ á‰¥á‰» á‹«á‹žáˆ«áˆ)
Route::get('/dashboard', function (Request $request) {
    $user = $request->user();

    if ($user->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    if ($user->role === 'vendor') {
        return redirect()->route('vendor.dashboard');
    }

    if (! $user->hasVerifiedEmail()) {
        return redirect()->route('verification.notice');
    }

    return view('dashboard');
})->middleware('auth')->name('dashboard');

// ==========================================
// 7. ADMIN ROUTES (á‹¨áŠ á‹µáˆšáŠ• á“áŠáˆ áˆ«á‹á‰¶á‰½)
// ==========================================
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminProductController::class, 'index'])->name('dashboard');

    // ðŸ“¦ áŠ á‹µáˆšáŠ• á‹³áˆ½á‰¦áˆ­á‹µ (Products, Vendors, Users, Orders á‰ áŠ áŠ•á‹µ áˆ‹á‹­)
    Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');

    // ðŸ“¦ á‹¨áŠ¦áˆ­á‹°áˆ­ áˆµá‰´á‰°áˆµáŠ• áˆˆáˆ›áˆ»áˆ»áˆ
    Route::put('/orders/{id}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.updateStatus');

    // Admin Products Management & Approval
    Route::get('/products/create', [AdminProductController::class, 'create'])->name('products.create');
    Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
    Route::get('/products/{id}/edit', [AdminProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{id}', [AdminProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{id}', [AdminProductController::class, 'destroy'])->name('products.destroy');
    Route::put('/products/{id}/approve', [AdminProductController::class, 'approve'])->name('products.approve');

    // Admin Vendors Approval Routes
    Route::get('/vendors', [AdminVendorController::class, 'index'])->name('vendors.index');
    Route::patch('/vendors/{id}/approve', [AdminVendorController::class, 'approve'])->name('vendors.approve');
});

// ==========================================
// 8. VENDOR ROUTES (á‹¨áŠáŒ‹á‹´ á‹³áˆ½á‰¦áˆ­á‹µ áŠ¥áŠ“ á‹•á‰ƒá‹Žá‰½ áŠ áˆµá‰°á‹³á‹°áˆ­ - á‰ áŒ¥á‰¥á‰… á‹¨á‹°áˆ…áŠ•áŠá‰µ áŒ¥á‰ á‰ƒ á‹¨á‰°áŒ á‰ á‰€)
// ==========================================
Route::middleware(['auth'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::get('/dashboard', function (Request $request) {
        if ($request->user()->role !== 'vendor') {
            return redirect()->route('dashboard')
                ->with('error', 'This section is for vendors only.');
        }

        return app(ProductController::class)->vendorIndex($request);
    })->name('dashboard');

    Route::get('/products', function (Request $request) {
        if ($request->user()->role !== 'vendor') {
            return redirect()->route('dashboard')
                ->with('error', 'This section is for vendors only.');
        }

        return app(ProductController::class)->vendorIndex($request);
    })->name('products');

    Route::middleware('vendor.approved')->group(function () {
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{id}/edit', [ProductController::class, 'vendorEdit'])->name('products.edit');
        Route::put('/products/{id}', [ProductController::class, 'vendorUpdate'])->name('products.update');
        Route::delete('/products/{id}', [ProductController::class, 'vendorDestroy'])->name('products.destroy');
    });
});

// ðŸ“„ Footer Pages Routes
Route::get('/about', function () {
    return view('pages.about');
})->name('about');

Route::get('/contact', function () {
    return view('pages.contact');
})->name('contact');

Route::get('/privacy', function () {
    return view('pages.privacy');
})->name('privacy');

Route::get('/terms', function () {
    return view('pages.terms');
})->name('terms');

// 9. Telebirr Payment Callback Routes
Route::post('/telebirr/pay', [CheckoutController::class, 'payWithTelebirr'])->name('telebirr.pay');
Route::post('/telebirr/notify', [CheckoutController::class, 'telebirrNotify'])->name('telebirr.notify');

Route::middleware(['auth'])->group(function () {
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/toggle/{product}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
});
Route::post('/profile-photo', [\App\Http\Controllers\ProductController::class, 'updateVendorProfilePhoto'])
    ->name('profile-photo.update');
// 10. Profile Routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
use App\Http\Controllers\Auth\SocialAuthController;


Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])
    ->whereIn('provider', ['google', 'facebook'])
    ->name('social.redirect');

Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])
    ->whereIn('provider', ['google', 'facebook'])
    ->name('social.callback');
// 11. Auth Routes (Breeze / Jetstream)
require __DIR__.'/auth.php';
Route::middleware(['auth'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::post('/profile-photo', [\App\Http\Controllers\ProductController::class, 'updateVendorProfilePhoto'])->name('profile-photo.update');
});
