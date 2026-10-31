<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\VendorController as AdminVendorController;
use App\Http\Controllers\VendorRegisterController;
use Illuminate\Support\Facades\Route;

// የሱቁ ዋና ገጽ (Products Index)
Route::get('/', [ProductController::class, 'index'])->name('products.index');

// የ Shopping Cart ራውቶች
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::get('/cart/add/{id}', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');

// የነጋዴ ምዝገባ እና ክፍያ ራውቶች
Route::get('/vendor/register', [VendorRegisterController::class, 'showRegisterForm'])->name('vendor.register');
Route::post('/vendor/register', [VendorRegisterController::class, 'register'])->name('vendor.register.submit');

Route::middleware('auth')->group(function () {
    Route::get('/vendor/payment', [VendorRegisterController::class, 'showPaymentForm'])->name('vendor.payment');
    Route::post('/vendor/payment', [VendorRegisterController::class, 'submitPayment'])->name('vendor.payment.submit');
});

// Checkout እና Payment ራውቶች
Route::middleware(['auth'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/payment/success/{order}', [CheckoutController::class, 'success'])->name('payment.success');
    
    // User Order History
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
});

// Dashboard
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// ==========================================
// ADMIN ROUTES (ንጹህ እና ከኤረር ነፃ የሆነ ግሩፕ)
// ==========================================
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    
    // Admin Orders Management
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders');
    Route::put('/orders/{id}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.updateStatus');

    // Admin Products Management
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');

    // Admin Vendors Approval Routes (በአድሚን ግሩፕ ውስጥ የተካተቱ)
    Route::get('/vendors', [AdminVendorController::class, 'index'])->name('vendors.index');
    Route::patch('/vendors/{id}/approve', [AdminVendorController::class, 'approve'])->name('vendors.approve');
});
// የነጋዴ ዳሽቦርድ (የጸደቁ ነጋዴዎች ብቻ የሚገቡበት)
Route::middleware(['auth'])->group(function () {
    Route::get('/vendor/dashboard', [VendorRegisterController::class, 'dashboard'])->name('vendor.dashboard');
});
// የነጋዴ ዳሽቦርድ (የጸደቁ ነጋዴዎች ብቻ የሚገቡበት)
Route::middleware(['auth'])->group(function () {
    Route::get('/vendor/dashboard', [VendorRegisterController::class, 'dashboard'])->name('vendor.dashboard');
});
// Telebirr Payment Callback Routes
Route::post('/telebirr/pay', [CheckoutController::class, 'payWithTelebirr'])->name('telebirr.pay');
Route::post('/telebirr/notify', [CheckoutController::class, 'telebirrNotify'])->name('telebirr.notify');

// Profile Routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';


Route::middleware(['auth'])->group(function () {
    Route::get('/vendor/products/create', [ProductController::class, 'create'])->name('vendor.products.create');
    Route::post('/vendor/products', [ProductController::class, 'store'])->name('vendor.products.store');
});