<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\SupportMessageController as AdminSupportMessageController;
use App\Http\Controllers\Admin\VendorController as AdminVendorController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\Vendor\OrderController as VendorOrderController;
use App\Http\Controllers\VendorOnboardingController;
use App\Http\Controllers\VendorRegisterController;
use App\Http\Controllers\VendorSetupController;
use App\Http\Controllers\VendorVerificationController;
use App\Http\Controllers\WishlistController;
use App\Models\Order;
use App\Models\VendorSubscriptionRenewal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes - HabeshaCart Platform
|--------------------------------------------------------------------------
*/

// ðŸŒ 0. á‹¨á‰‹áŠ•á‰‹ áˆ˜á‰€á‹¨áˆªá‹« áˆ«á‹á‰µ (Language Switcher Route)
Route::match(['get', 'post'], 'lang/{locale}', function (Illuminate\Http\Request $request, string $locale) {
    abort_unless(array_key_exists($locale, config('app.supported_locales', [])), 404);

    Session::put('locale', $locale);

    if ($request->expectsJson()) {
        return response()->json([
            'ok' => true,
            'locale' => $locale,
            'dir' => $locale === 'ar' ? 'rtl' : 'ltr',
        ]);
    }

    return redirect()->back();
})->name('change.lang');

// 1. ðŸŒ á‹‹áŠ“á‹ áˆ˜áŠáˆ» áŒˆáŒ½ (áˆ†áˆá”áŒ… - áŠ¨ Search áŠ¥áŠ“ Category áˆ›áŒ£áˆªá‹«á‹Žá‰½ áŒ‹áˆ­)
Route::get('/', [HomeController::class, 'index'])->name('home');

// 2. á‹¨áˆ±á‰ áŠ áŒ á‰ƒáˆ‹á‹­ áŒˆáŒ¾á‰½ (Shop / Products Index)
Route::get('/shop', [HomeController::class, 'index'])->name('products.index');
Route::get('/store', [HomeController::class, 'index'])->name('shop.index');
Route::get('/product/{product:slug}', [ProductController::class, 'show'])->name('product.show');
Route::get('/track-order', [TrackingController::class, 'index'])
    ->middleware('throttle:30,1')
    ->name('track-order.index');

// 3. á‹¨ Shopping Cart (á‹¨áŒá‹¢ á‰…áˆ­áŒ«á‰µ) áˆ«á‹á‰¶á‰½
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add/{id}', [CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/update/{id}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/remove/{id}', [CartController::class, 'remove'])->name('cart.remove');

// 4. á‹¨áŠáŒ‹á‹´ áˆá‹áŒˆá‰£ áˆ«á‹á‰¶á‰½ (Public & Auth)
Route::get('/vendor/register', [VendorRegisterController::class, 'showRegisterForm'])->name('vendor.register');
Route::post('/vendor/register', [VendorRegisterController::class, 'register'])
    ->middleware('throttle:6,1')
    ->name('vendor.register.submit');

Route::middleware(['auth', 'vendor.account'])->prefix('vendor/verify')->name('vendor.verification.')->group(function () {
    Route::get('/email', [VendorVerificationController::class, 'showEmail'])->name('email');
    Route::post('/email', [VendorVerificationController::class, 'verifyEmail'])->middleware('throttle:10,1')->name('email.verify');
    Route::post('/email/resend', [VendorVerificationController::class, 'resendEmail'])->middleware('throttle:6,1')->name('email.resend');
    Route::get('/email/change', [VendorVerificationController::class, 'showChangeEmailForm'])->name('email.change');
    Route::patch('/email/change', [VendorVerificationController::class, 'changeEmail'])->middleware('throttle:6,1')->name('email.change.update');

    Route::get('/phone', [VendorVerificationController::class, 'showPhone'])->name('phone');
    Route::post('/phone', [VendorVerificationController::class, 'sendPhoneCode'])->middleware('throttle:6,1')->name('phone.send');
    Route::get('/phone/code', [VendorVerificationController::class, 'showPhoneCode'])->name('phone-code');
    Route::post('/phone/code', [VendorVerificationController::class, 'verifyPhoneCode'])->middleware('throttle:10,1')->name('phone-code.verify');
    Route::post('/phone/resend', [VendorVerificationController::class, 'resendPhoneCode'])->middleware('throttle:6,1')->name('phone.resend');

    Route::get('/2-step', [VendorVerificationController::class, 'showTwoFactor'])->name('two-factor');
    Route::post('/2-step', [VendorVerificationController::class, 'chooseTwoFactor'])->middleware('throttle:6,1')->name('two-factor.choose');
    Route::get('/2-step/mobile', [VendorVerificationController::class, 'showTwoFactorMobile'])->name('two-factor-mobile');
    Route::post('/2-step/mobile/resend', [VendorVerificationController::class, 'resendTwoFactorCode'])->middleware('throttle:6,1')->name('two-factor-mobile.resend');
    Route::post('/2-step/mobile', [VendorVerificationController::class, 'verifyTwoFactorCode'])->middleware('throttle:10,1')->name('two-factor-mobile.verify');
    Route::get('/2-step/authenticator', [VendorVerificationController::class, 'showAuthenticator'])->name('authenticator');
    Route::post('/2-step/authenticator', [VendorVerificationController::class, 'verifyAuthenticator'])->middleware('throttle:10,1')->name('authenticator.verify');
});

Route::middleware(['auth', 'vendor.account', 'vendor.verification.complete', 'vendor.onboarding.complete'])->group(function () {
    Route::get('/vendor/payment', [VendorRegisterController::class, 'showPaymentForm'])->name('vendor.payment');
    Route::post('/vendor/payment', [VendorRegisterController::class, 'submitPayment'])->name('vendor.payment.submit');
});

Route::middleware(['auth', 'vendor.account', 'vendor.verification.complete'])->prefix('vendor/onboarding')->name('vendor.onboarding.')->group(function () {
    Route::get('/', [VendorOnboardingController::class, 'welcome'])->name('welcome');
    Route::post('/start', [VendorOnboardingController::class, 'start'])->name('start');
    Route::get('/agreement', [VendorOnboardingController::class, 'agreement'])->name('agreement');
    Route::post('/agreement', [VendorOnboardingController::class, 'agree'])->name('agree');
    Route::get('/location', [VendorOnboardingController::class, 'location'])->name('location');
    Route::post('/location', [VendorOnboardingController::class, 'saveLocation'])->name('location.save');
    Route::get('/business-type', [VendorOnboardingController::class, 'businessType'])->name('business-type');
    Route::post('/business-type', [VendorOnboardingController::class, 'saveBusinessType'])->name('business-type.save');
    Route::get('/product-types', [VendorOnboardingController::class, 'productTypes'])->name('product-types');
    Route::post('/product-types', [VendorOnboardingController::class, 'saveProductTypes'])->name('product-types.save');
    Route::get('/summary', [VendorOnboardingController::class, 'summary'])->name('summary');
    Route::post('/complete', [VendorOnboardingController::class, 'complete'])->name('complete');
    Route::post('/exit', [VendorOnboardingController::class, 'exit'])->name('exit');
});

Route::middleware(['auth', 'vendor.account', 'vendor.verification.complete'])
    ->prefix('vendor/setup')
    ->name('vendor.setup.')
    ->group(function () {
        Route::get('/', [VendorSetupController::class, 'index'])->name('index');
        Route::post('/business-information', [VendorSetupController::class, 'saveBusinessInformation'])
            ->middleware('throttle:10,1')
            ->name('business-information.save');
        Route::post('/primary-contact', [VendorSetupController::class, 'savePrimaryContact'])
            ->middleware('throttle:10,1')
            ->name('primary-contact.save');
    });

// 5. Checkout, Payment & User Orders
Route::middleware(['auth'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/payment/success/{order}', [CheckoutController::class, 'success'])->name('payment.success');

    // User Order History
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');

    Route::get('/media/orders/{order}/payment-proof', function (Request $request, Order $order) {
        $user = $request->user();
        $isOwner = $order->user_id === $user->id;
        $isVendorInOrder = $user->role === 'vendor'
            && $order->items()->whereHas('product.vendor', static fn ($q) => $q->where('user_id', $user->id))->exists();

        abort_unless($user->isAdmin() || $isOwner || $isVendorInOrder, 403);
        abort_unless($order->payment_screenshot && Storage::disk('public')->exists($order->payment_screenshot), 404);

        return Storage::disk('public')->response($order->payment_screenshot);
    })->name('media.order-payment-proof');

    Route::get('/media/vendor-renewals/{renewal}/screenshot', function (Request $request, VendorSubscriptionRenewal $renewal) {
        $user = $request->user();
        $isOwningVendor = $user->role === 'vendor' && $renewal->vendor?->user_id === $user->id;

        abort_unless($user->isAdmin() || $isOwningVendor, 403);
        abort_unless($renewal->screenshot_path && Storage::disk('public')->exists($renewal->screenshot_path), 404);

        return Storage::disk('public')->response($renewal->screenshot_path);
    })->name('media.vendor-renewal-proof');
});

// 6. Dashboard (á‰  Role áˆ˜áˆ°áˆ¨á‰µ á‹ˆá‹° á‰µáŠ­áŠ­áˆˆáŠ›á‹ á‹³áˆ½á‰¦áˆ­á‹µ á‰¥á‰» á‹«á‹žáˆ«áˆ)
Route::get('/dashboard', function (Request $request) {
    $user = $request->user();

    if ($user->role === 'vendor') {
        return redirect()->route('vendor.dashboard');
    }

    if (! $user->hasVerifiedEmail()) {
        return redirect()->route('verification.notice');
    }

    return Inertia::render('Customer/Dashboard', [
        'labels' => [
            'pageTitle' => __('Dashboard'),
            'eyebrow' => __('Your marketplace account'),
            'welcome' => __('Welcome back to HabeshaCart.'),
            'description' => __('Manage your purchases and account settings in one place.'),
            'shop' => __('Shop products'),
            'orders' => __('Orders'),
            'ordersTitle' => __('My order history'),
            'ordersDescription' => __('Track the status and details of your orders in real time.'),
            'wishlist' => __('Wishlist'),
            'wishlistTitle' => __('My wishlist'),
            'wishlistDescription' => __('Review products you have saved for later.'),
            'account' => __('Account settings'),
        ],
        'links' => [
            'shop' => route('products.index'),
            'orders' => route('orders.index'),
            'wishlist' => route('wishlist.index'),
            'profile' => route('profile.edit'),
        ],
    ]);
})->middleware('auth')->name('dashboard');

// ==========================================
// 7. ADMIN ROUTES (á‹¨áŠ á‹µáˆšáŠ• á“áŠáˆ áˆ«á‹á‰¶á‰½)
// ==========================================
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminProductController::class, 'dashboard'])->name('dashboard');

    // ðŸ“¦ áŠ á‹µáˆšáŠ• á‹³áˆ½á‰¦áˆ­á‹µ (Products, Vendors, Users, Orders á‰ áŠ áŠ•á‹µ áˆ‹á‹­)
    Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
    Route::resource('categories', AdminCategoryController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');

    // ðŸ“¦ á‹¨áŠ¦áˆ­á‹°áˆ­ áˆµá‰´á‰°áˆµáŠ• áˆˆáˆ›áˆ»áˆ»áˆ
    Route::put('/orders/{id}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.updateStatus');
    Route::put('/orders/{order}/tracking', [AdminOrderController::class, 'updateTracking'])->name('orders.tracking.update');
    Route::put('/orders/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
    Route::delete('/orders/{order}', [AdminOrderController::class, 'destroy'])->name('orders.destroy');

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
    Route::patch('/vendors/{vendor}/reject', [AdminVendorController::class, 'reject'])->name('vendors.reject');
    Route::patch('/vendors/{vendor}/suspend', [AdminVendorController::class, 'suspend'])->name('vendors.suspend');
    Route::put('/vendors/{vendor}', [AdminVendorController::class, 'update'])->name('vendors.update');
    Route::delete('/vendors/{vendor}', [AdminVendorController::class, 'destroy'])->name('vendors.destroy');
    Route::patch('/vendors/renewals/{renewal}/approve', [AdminVendorController::class, 'approveRenewal'])->name('vendors.renewals.approve');
    Route::patch('/vendors/renewals/{renewal}/reject', [AdminVendorController::class, 'rejectRenewal'])->name('vendors.renewals.reject');

    // Direct Admin Account Creation (no OTP / email verification flow)
    Route::get('/admins/create', [AdminUserController::class, 'create'])->name('admins.create');
    Route::post('/admins', [AdminUserController::class, 'store'])->name('admins.store');

    // Support messages from /help
    Route::get('/support-messages', [AdminSupportMessageController::class, 'index'])
        ->name('support-messages.index');
    Route::patch('/support-messages/{supportMessage}/read', [AdminSupportMessageController::class, 'markAsRead'])
        ->name('support-messages.read');
    Route::post('/support-messages/{supportMessage}/reply', [AdminSupportMessageController::class, 'reply'])
        ->name('support-messages.reply');
    Route::put('/support-messages/{supportMessage}', [AdminSupportMessageController::class, 'update'])
        ->name('support-messages.update');
    Route::delete('/support-messages/{supportMessage}', [AdminSupportMessageController::class, 'destroy'])
        ->name('support-messages.destroy');
});

// ==========================================
// 8. VENDOR ROUTES (á‹¨áŠáŒ‹á‹´ á‹³áˆ½á‰¦áˆ­á‹µ áŠ¥áŠ“ á‹•á‰ƒá‹Žá‰½ áŠ áˆµá‰°á‹³á‹°áˆ­ - á‰ áŒ¥á‰¥á‰… á‹¨á‹°áˆ…áŠ•áŠá‰µ áŒ¥á‰ á‰ƒ á‹¨á‰°áŒ á‰ á‰€)
// ==========================================
Route::middleware(['auth', 'vendor.account', 'vendor.verification.complete', 'vendor.onboarding.complete'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::get('/dashboard', [ProductController::class, 'vendorDashboard'])->name('dashboard');
    Route::post('/subscription/renew', [ProductController::class, 'renewSubscription'])->name('subscription.renew');
    Route::post('/appeal', [ProductController::class, 'submitAppeal'])->name('appeal.submit');

    Route::get('/products', function (Request $request) {
        if ($request->user()->role !== 'vendor') {
            return redirect()->route('dashboard')
                ->with('error', 'This section is for vendors only.');
        }

        return app(ProductController::class)->vendorIndex($request);
    })->name('products');

    Route::middleware('vendor.approved')->group(function () {
        Route::get('/orders', [VendorOrderController::class, 'index'])->name('orders.index');
        Route::put('/orders/{order}/tracking', [VendorOrderController::class, 'updateTracking'])->name('orders.tracking.update');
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

Route::get('/help', [HelpController::class, 'show'])->name('help.index');
Route::post('/help', [HelpController::class, 'send'])
    ->middleware('throttle:5,1')
    ->name('help.send');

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

Route::get('/auth/{provider}/local', [SocialAuthController::class, 'showLocalAccountForm'])
    ->whereIn('provider', ['google', 'facebook'])
    ->name('social.local');

Route::post('/auth/{provider}/local', [SocialAuthController::class, 'createLocalAccount'])
    ->whereIn('provider', ['google', 'facebook'])
    ->middleware('throttle:6,1')
    ->name('social.local.create');

Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])
    ->whereIn('provider', ['google', 'facebook'])
    ->name('social.callback');
// 11. Auth Routes (Breeze / Jetstream)
require __DIR__.'/auth.php';
Route::middleware(['auth', 'vendor.account', 'vendor.verification.complete', 'vendor.onboarding.complete'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::post('/profile-photo', [ProductController::class, 'updateVendorProfilePhoto'])->name('profile-photo.update');
});
