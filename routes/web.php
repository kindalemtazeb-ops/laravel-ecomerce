<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProductController; // <-- ይህንን እዚህ ጨምር
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CartController; // ካርት ካለህ
use Illuminate\Support\Facades\Route;

// የሱቁ ዋና ገጽ (Products Index)
Route::get('/', [ProductController::class, 'index'])->name('products.index');

// የ Shopping Cart ራውቶች (ከዚህ በፊት የሰራናቸው)
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::get('/cart/add/{id}', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');

// Checkout ራውቶች (Authenticated የሆኑ ብቻ)
Route::middleware(['auth'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');
use App\Http\Controllers\Admin\OrderController as AdminOrderController;

Route::middleware(['auth'])->group(function () {
    // Admin Routes (is_admin check inside or via middleware)
    Route::get('/admin/orders', [AdminOrderController::class, 'index'])->name('admin.orders');
    Route::patch('/admin/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('admin.orders.status');
});
use App\Http\Controllers\OrderController;
Route::middleware(['auth'])->group(function () {
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
});
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';