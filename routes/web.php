<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\VendorController as AdminVendorController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\VendorRegisterController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - HabeshaCart Platform
|--------------------------------------------------------------------------
*/

// 1. ዋናው መነሻ ገጽ (Welcome Page)
Route::get('/', function () {
    return view('welcome');
});

// 2. የሱቁ ዋና ገጽ (Products Index / Shop)
Route::get('/shop', [ProductController::class, 'index'])->name('products.index');
// backward compatibility if anywhere uses shop.index
Route::get('/store', [ProductController::class, 'index'])->name('shop.index');

// 3. የ Shopping Cart ራውቶች
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::get('/cart/add/{id}', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');

// 4. የነጋዴ ምዝገባ እና ክፍያ ራውቶች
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

// 6. Dashboard
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// ==========================================
// 7. ADMIN ROUTES (የአድሚን ፓነል ራውቶች)
// ==========================================
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    // Admin Orders Management
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders');
    Route::put('/orders/{id}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.updateStatus');

    // Admin Products Management & Approval
    Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
    Route::put('/products/{id}/approve', [AdminProductController::class, 'approve'])->name('products.approve');

    // Admin Vendors Approval Routes
    Route::get('/vendors', [AdminVendorController::class, 'index'])->name('vendors.index');
    Route::patch('/vendors/{id}/approve', [AdminVendorController::class, 'approve'])->name('vendors.approve');
});

// ==========================================
// 8. VENDOR ROUTES (የነጋዴ ዳሽቦርድ እና ዕቃዎች አስተዳደር)
// ==========================================
Route::middleware(['auth'])->prefix('vendor')->name('vendor.')->group(function () {
    // የነጋዴ ዳሽቦርድ
    Route::get('/dashboard', [VendorRegisterController::class, 'dashboard'])->name('dashboard');

    // የነጋዴ የዕቃዎች አስተዳደር (Vendor Products Management)
    Route::get('/products', [ProductController::class, 'vendorIndex'])->name('products');
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{id}/edit', [ProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{id}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{id}', [ProductController::class, 'destroy'])->name('products.destroy');
});

// 9. Telebirr Payment Callback Routes
Route::post('/telebirr/pay', [CheckoutController::class, 'payWithTelebirr'])->name('telebirr.pay');
Route::post('/telebirr/notify', [CheckoutController::class, 'telebirrNotify'])->name('telebirr.notify');

// 10. Profile Routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
Route::middleware(['auth'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::get('/dashboard', [VendorRegisterController::class, 'dashboard'])->name('dashboard');
    // ...
});
require __DIR__.'/auth.php';