<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\VendorRegisterController;

use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\VendorController as AdminVendorController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;

/*
|--------------------------------------------------------------------------
| Web Routes - HabeshaCart Platform
|--------------------------------------------------------------------------
*/

// 1. 🌐 ዋናው መነሻ ገጽ (ሆምፔጅ - ከ Search እና Category ማጣሪያዎች ጋር)
Route::get('/', function (Request $request) {
    // 💡 ማስታወሻ: ሁሉም ምርቶች እንዲታዩ ከፈለጉ where('status', 'approved') የሚለውን ማጥፋት ይቻላል።
    $query = Product::with(['vendor', 'category']);

    // Search ሎጂክ
    if ($request->filled('search')) {
        $search = $request->search;
        $query->where(function($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('description', 'like', "%{$search}%");
        });
    }

    // Category ሎጂክ
    if ($request->filled('category') && $request->category !== 'all') {
        $query->whereHas('category', function($q) use ($request) {
            $q->where('name', 'like', "%{$request->category}%");
        });
    }

    $products = $query->latest()->get();
    $categories = Category::all();

    return view('welcome', compact('products', 'categories'));
})->name('home');

// 2. የሱቁ አጠቃላይ ገጾች (Shop / Products Index)
Route::get('/shop', [ProductController::class, 'index'])->name('products.index');
Route::get('/store', [ProductController::class, 'index'])->name('shop.index');

// 3. የ Shopping Cart (የግዢ ቅርጫት) ራውቶች
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add/{id}', [CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/update/{id}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/remove/{id}', [CartController::class, 'remove'])->name('cart.remove');

// 4. የነጋዴ ምዝገባ ራውቶች (Public & Auth)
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
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    
    Route::get('/products/{id}/edit', [ProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{id}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{id}', [ProductController::class, 'destroy'])->name('products.destroy');
    Route::put('/products/{id}/approve', [ProductController::class, 'approve'])->name('products.approve');

    // Admin Vendors Approval Routes
    Route::get('/vendors', [AdminVendorController::class, 'index'])->name('vendors.index');
    Route::patch('/vendors/{id}/approve', [AdminVendorController::class, 'approve'])->name('vendors.approve');
});

// ==========================================
// 8. VENDOR ROUTES (የነጋዴ ዳሽቦርድ እና ዕቃዎች አስተዳደር)
// ==========================================
Route::middleware(['auth'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::get('/dashboard', [VendorRegisterController::class, 'dashboard'])->name('dashboard');

    // የነጋዴ የዕቃዎች አስተዳደር (Vendor Products Management)
    Route::get('/products', [ProductController::class, 'vendorIndex'])->name('products');
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{id}/edit', [ProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{id}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{id}', [ProductController::class, 'destroy'])->name('products.destroy');
});
// 📄 Footer Pages Routes
Route::get('/about', function () {
    return view('pages.about');
})->name('about');
Route::middleware(['auth'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::get('/dashboard', [ProductController::class, 'vendorIndex'])->name('dashboard');
    Route::get('/products', [ProductController::class, 'vendorIndex'])->name('products');
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    
    // ✏️ የቬንደር Edit እና Delete ራውቶች
    Route::get('/products/{id}/edit', [ProductController::class, 'vendorEdit'])->name('products.edit');
    Route::put('/products/{id}', [ProductController::class, 'vendorUpdate'])->name('products.update');
    Route::delete('/products/{id}', [ProductController::class, 'vendorDestroy'])->name('products.destroy');
});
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

// 10. Profile Routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// 11. Auth Routes (Breeze / Jetstream)
require __DIR__.'/auth.php';