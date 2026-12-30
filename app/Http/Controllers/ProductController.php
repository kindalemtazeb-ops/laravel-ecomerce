<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorSubscriptionRenewal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ProductController extends Controller
{
    public function show(Product $product): InertiaResponse
    {
        abort_unless($product->status === 'approved' && $product->stock > 0, 404);

        $product->load(['category:id,name,slug', 'vendor:id,shop_name']);
        $relatedProducts = Product::query()
            ->select(['id', 'vendor_id', 'name', 'slug', 'price', 'image', 'created_at'])
            ->with('vendor:id,shop_name')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('status', 'approved')
            ->where('stock', '>', 0)
            ->latest()
            ->take(4)
            ->get();

        return Inertia::render('ProductDetail', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'description' => $product->description,
                'images' => $product->imageUrls(),
                'price' => $product->price,
                'stock' => $product->stock,
                'sizes' => $product->normalizedSizes(),
                'vendor' => $product->vendor?->shop_name ?? __('HabeshaCart store'),
                'category' => $product->category
                    ? [
                        'name' => __($product->category->name),
                        'url' => route('products.index', ['category' => $product->category->slug]),
                    ]
                    : null,
                'addToCartUrl' => route('cart.add', ['id' => $product->id]),
            ],
            'checkoutUrl' => route('checkout.index'),
            'shopUrl' => route('products.index'),
            'relatedProducts' => $relatedProducts->map(static fn (Product $relatedProduct): array => [
                'id' => $relatedProduct->id,
                'name' => $relatedProduct->name,
                'image' => $relatedProduct->imageUrl(),
                'price' => $relatedProduct->price,
                'vendor' => $relatedProduct->vendor?->shop_name ?? __('HabeshaCart store'),
                'url' => route('product.show', ['product' => $relatedProduct->slug]),
            ])->values()->all(),
            'labels' => [
                'pageTitle' => $product->name,
                'home' => __('Home'),
                'productImages' => __('Product images'),
                'viewImage' => __('View image'),
                'seller' => __('Sold by'),
                'inStock' => __('In stock — :count available', ['count' => ':count']),
                'outOfStock' => __('This product is no longer available.'),
                'description' => __('Description'),
                'specifications' => __('Specifications'),
                'category' => __('Category'),
                'stock' => __('Stock'),
                'size' => __('Size'),
                'selectSize' => __('Select size'),
                'sizeRequired' => __('Please select a size before adding to cart.'),
                'relatedProducts' => __('Related products'),
                'viewDetails' => __('View details'),
                'quantity' => __('Quantity'),
                'addToCart' => __('Add to cart'),
                'buyNow' => __('Buy now'),
                'productAdded' => __('Product added to cart.'),
            ],
        ]);
    }

    // Ã°Å¸Å’Â Ã¡â€¹Â¨Ã¡Å Â Ã¡â€¹ÂµÃ¡Ë†Å¡Ã¡Å â€¢ Ã¡â€¹Â¨Ã¡Ë†ÂÃ¡Ë†Â­Ã¡â€°Â¶Ã¡â€°Â½ Ã¡â€¹ÂÃ¡Ë†Â­Ã¡â€¹ÂÃ¡Ë†Â­
    public function index()
    {
        $products = Product::with('vendor')->latest()->get();
        $vendors = Vendor::all();
        $users = User::all();

        return view('admin.products.index', compact('products', 'vendors', 'users'));
    }

    public function vendorDashboard(Request $request): InertiaResponse|RedirectResponse
    {
        $user = $request->user();

        if ($user?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if (! $user || $user->role !== 'vendor') {
            return redirect()->route('dashboard')->with('error', __('This section is for vendors only.'));
        }

        $vendor = Vendor::where('user_id', $user->id)->first();

        if (! $vendor) {
            return redirect()->route('vendor.payment')->with('error', 'Please submit your vendor payment details.');
        }

        $paidOrders = Order::query()
            ->whereIn(DB::raw('LOWER(status)'), ['paid', 'completed'])
            ->whereHas('items.product', static fn ($query) => $query->where('vendor_id', $vendor->id));
        $salesTotal = DB::table('order_items')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('products.vendor_id', $vendor->id)
            ->whereIn(DB::raw('LOWER(orders.status)'), ['paid', 'completed'])
            ->sum(DB::raw('order_items.price * order_items.quantity'));

        return Inertia::render('Vendor/Dashboard', [
            'vendor' => [
                'shopName' => $vendor->shop_name,
                'status' => __(ucfirst($vendor->status)),
                'rawStatus' => strtolower(trim((string) $vendor->status)),
                'statusReason' => $vendor->status_reason,
                'statusUpdatedAt' => $vendor->status_updated_at?->locale(app()->getLocale())->translatedFormat('M d, Y · H:i'),
                'resolutionType' => $vendor->isPaymentResolution() ? 'payment' : 'general',
                'appeal' => [
                    'note' => $vendor->appeal_note,
                    'reference' => $vendor->appeal_reference,
                    'proofUrl' => $vendor->appealProofUrl(),
                    'submittedAt' => $vendor->appeal_submitted_at?->locale(app()->getLocale())->translatedFormat('M d, Y · H:i'),
                ],
                'isApproved' => $vendor->status === 'approved',
                'transactionId' => $vendor->transaction_id,
                'profilePhoto' => $vendor->profile_photo
                    ? Storage::disk('public')->url($vendor->profile_photo)
                    : null,
                'subscription' => $vendor->subscriptionSummary(),
                'latestRenewal' => ($latestRenewal = $vendor->renewals()->latest()->first()) ? [
                    'id' => $latestRenewal->id,
                    'status' => ucfirst($latestRenewal->status),
                    'paymentMethod' => $latestRenewal->payment_method,
                    'paymentReference' => $latestRenewal->payment_reference,
                    'rejectionReason' => $latestRenewal->rejection_reason,
                    'createdAt' => $latestRenewal->created_at?->format('M d, Y') ?? '',
                ] : null,
            ],
            'stats' => [
                'productCount' => Product::query()->where('vendor_id', $vendor->id)->count(),
                'orderCount' => (clone $paidOrders)->count(),
                'salesTotal' => (float) $salesTotal,
            ],
            'links' => [
                'products' => route('vendor.products'),
                'orders' => route('vendor.orders.index'),
                'createProduct' => route('vendor.products.create'),
            ],
            'plans' => Vendor::planOptions(),
            'paymentUrl' => route('vendor.payment'),
            'renewUrl' => route('vendor.subscription.renew'),
            'appealUrl' => route('vendor.appeal.submit'),
            'profilePhotoUrl' => route('vendor.profile-photo.update'),
            'labels' => [
                'pageTitle' => __('Vendor dashboard'),
                'welcome' => __('Welcome to your store dashboard.'),
                'sellerSetup' => __('Seller setup'),
                'step' => __('Step :current of 4', ['current' => 4]),
                'createAccount' => __('Create account'),
                'verifySecurity' => __('Verify security'),
                'paySubscription' => (function () use ($vendor): string {
                    $summary = $vendor->subscriptionSummary();
                    $amountText = $summary['formattedAmount'] ?? (number_format((int) ($summary['amountEtb'] ?? 1000)).' ETB');
                    $isPaidActive = $vendor->status === 'approved' && ($vendor->subscription_status === 'active' || $vendor->hasActiveSubscription());

                    return $isPaidActive
                        ? __('Paid · :amount', ['amount' => $amountText])
                        : __('Pay :amount', ['amount' => $amountText]);
                })(),
                'adminApproval' => __('Admin approval'),
                'progress' => __(':progress% complete', ['progress' => $vendor->status === 'approved' ? 100 : 75]),
                'status' => __('Account status'),
                'approved' => __('Approved'),
                'pending' => __('Pending approval'),
                'suspended' => __('Suspended'),
                'rejected' => __('Rejected'),
                'pendingNotice' => __('Your account is awaiting admin approval. You can manage your profile, but product selling features will become available after approval.'),
                'suspendedNotice' => __('Your store is currently suspended by admin.'),
                'rejectedNotice' => __('Your vendor application was rejected.'),
                'adminNote' => __('Admin note'),
                'paymentNotice' => __('Submit your vendor payment details to complete your application.'),
                'transactionId' => __('Transaction ID'),
                'profilePhoto' => __('Vendor profile photo'),
                'photoHint' => __('Choose a JPG, PNG, or WEBP image up to 2 MB.'),
                'uploadPhoto' => __('Upload photo'),
                'changePhoto' => __('Change photo'),
                'photoError' => __('Choose a valid profile photo.'),
                'products' => __('Products'),
                'orders' => __('Paid and completed orders'),
                'sales' => __('Sales total'),
                'salesNote' => __('Read-only total from paid and completed orders (pending Telebirr/manual payment screenshots are excluded until Admin approves).'),
                'manageProducts' => __('Manage products'),
                'manageOrders' => __('Manage orders'),
                'addProduct' => __('Add product'),
                'subscriptionStatus' => __('Subscription'),
                'billingCycle' => __('Billing cycle'),
                'remainingDays' => __('Remaining days'),
                'directPublish' => __('Direct publish & edit'),
                'directPublishEnabled' => __('Active (products go live immediately)'),
                'directPublishRestricted' => __('Requires admin approval'),
                'renewTitle' => __('Renew Subscription (500 ETB)'),
                'renewHint' => __('Send 500 ETB via Telebirr (0919967772 · Kindalem Tazeb Belete) or bank transfer and upload your payment screenshot to extend for 30 days.'),
                'renewPaymentMethod' => __('Payment method'),
                'renewReference' => __('Payment reference / transaction ID'),
                'renewScreenshot' => __('Payment screenshot (JPG, PNG, WEBP, max 4 MB)'),
                'renewSubmit' => __('Submit renewal proof'),
                'latestRenewal' => __('Latest renewal'),
                'noReasonProvided' => __('No specific reason was provided. Contact support for details.'),
                'updatedOn' => __('Updated on'),
                'appealTitle' => __('Request review / Resubmit proof'),
                'appealHint' => __('Explain how you resolved the issue or upload updated payment/verification proof for admin review.'),
                'appealNoteLabel' => __('Explanation / appeal note'),
                'appealPlanLabel' => __('Subscription plan'),
                'appealReferenceLabel' => __('Payment reference (optional)'),
                'appealProofLabel' => __('Upload updated payment proof (JPG, PNG, WEBP, PDF, max 5 MB)'),
                'appealPaymentHint' => __('Upload your updated Telebirr, CBE Birr, or bank payment proof so admin can verify and restore your store.'),
                'appealSubmit' => __('Submit review request'),
                'appealSubmittedBadge' => __('Appeal / Proof submitted'),
                'appealSubmittedNote' => __('Your review request was submitted and is awaiting admin review.'),
            ],
        ]);
    }

    public function submitAppeal(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user || $user->role !== 'vendor') {
            return redirect()->route('dashboard')->with('error', __('This section is for vendors only.'));
        }

        $vendor = Vendor::query()->where('user_id', $user->id)->firstOrFail();

        if (! in_array($vendor->status, ['suspended', 'rejected'], true)) {
            return redirect()->route('vendor.dashboard');
        }

        $isPaymentResolution = $vendor->isPaymentResolution();

        if ($isPaymentResolution) {
            $validated = $request->validate([
                'subscription_plan' => ['nullable', 'string', Rule::in(array_keys(Vendor::plans()))],
                'appeal_proof' => ['required', 'file', 'mimes:jpeg,png,jpg,webp,pdf', 'max:5120'],
                'appeal_reference' => ['nullable', 'string', 'max:120'],
                'appeal_note' => ['nullable', 'string', 'max:1000'],
            ]);
        } else {
            $validated = $request->validate([
                'appeal_note' => ['required', 'string', 'max:1000'],
            ]);
        }

        $proofPath = $vendor->appeal_proof_path;

        if ($isPaymentResolution && $request->hasFile('appeal_proof')) {
            if ($proofPath && Storage::disk('public')->exists($proofPath)) {
                Storage::disk('public')->delete($proofPath);
            }
            $proofPath = $request->file('appeal_proof')->store('vendor-appeals', 'public');
        }

        $planUpdates = [];
        if ($isPaymentResolution && filled($validated['subscription_plan'] ?? null)) {
            $planConfig = Vendor::planConfig($validated['subscription_plan']);
            $planUpdates = [
                'subscription_plan' => (string) $planConfig['key'],
                'plan_amount' => (int) $planConfig['amount'],
                'subscription_amount_etb' => (int) $planConfig['amount'],
            ];
        }

        $note = filled($validated['appeal_note'] ?? null)
            ? trim((string) $validated['appeal_note'])
            : ($isPaymentResolution ? __('Updated payment proof submitted.') : null);
        $reference = $isPaymentResolution && filled($validated['appeal_reference'] ?? null)
            ? trim((string) $validated['appeal_reference'])
            : null;
        $history = $vendor->appendModerationHistory(
            'appeal_submitted',
            trim(($reference ? "[{$reference}] " : '').($note ?? '')),
            $user->id,
        );

        $vendor->update([
            ...$planUpdates,
            'appeal_note' => $note,
            'appeal_reference' => $reference,
            'appeal_proof_path' => $isPaymentResolution ? $proofPath : null,
            'appeal_submitted_at' => now(),
            'moderation_history' => $history,
        ]);

        return redirect()->route('vendor.dashboard')
            ->with('success', __('Your review request has been submitted to admin.'));
    }

    public function renewSubscription(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user || $user->role !== 'vendor') {
            return redirect()->route('dashboard')->with('error', __('This section is for vendors only.'));
        }

        $vendor = Vendor::query()->where('user_id', $user->id)->firstOrFail();

        $validated = $request->validate([
            'payment_method' => ['required', 'string', 'in:telebirr,cbe_birr,bank_transfer'],
            'payment_reference' => [
                'nullable',
                'string',
                'max:120',
                Rule::unique('vendor_subscription_renewals', 'payment_reference'),
            ],
            'screenshot' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
        ]);

        $screenshotPath = $request->file('screenshot')->store('vendor-renewals', 'public');

        DB::transaction(function () use ($vendor, $validated, $screenshotPath): void {
            VendorSubscriptionRenewal::create([
                'vendor_id' => $vendor->id,
                'amount_etb' => (int) ($vendor->subscription_amount_etb ?: 500),
                'payment_method' => $validated['payment_method'],
                'payment_reference' => $validated['payment_reference'] ?? null,
                'screenshot_path' => $screenshotPath,
                'status' => 'pending',
            ]);

            $vendor->update([
                'subscription_status' => 'pending_renewal',
            ]);
        });

        return redirect()->route('vendor.dashboard')
            ->with('success', __('Subscription renewal proof submitted. Awaiting admin approval.'));
    }

    public function vendorIndex(Request $request): InertiaResponse|RedirectResponse
    {
        $user = $request->user();

        if ($user?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if (! $user || $user->role !== 'vendor') {
            return redirect()->route('login')->with('error', 'Please login as a vendor or admin to access this page.');
        }

        $vendor = Vendor::query()->where('user_id', $user->id)->first();

        if (! $vendor) {
            return redirect()->route('vendor.payment')->with('error', 'Please submit your vendor payment details.');
        }

        $salesByProduct = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('order_items.product_id', Product::query()->where('vendor_id', $vendor->id)->select('id'))
            ->selectRaw("
                order_items.product_id,
                SUM(CASE WHEN LOWER(orders.status) IN ('paid', 'completed') THEN order_items.quantity ELSE 0 END) as sold_units,
                SUM(CASE WHEN LOWER(orders.status) IN ('paid', 'completed') THEN order_items.price * order_items.quantity ELSE 0 END) as earned_revenue,
                SUM(CASE WHEN LOWER(orders.status) = 'pending' THEN order_items.price * order_items.quantity ELSE 0 END) as pending_revenue
            ")
            ->groupBy('order_items.product_id')
            ->get()
            ->keyBy('product_id');

        $products = Product::query()
            ->with('category:id,name')
            ->where('vendor_id', $vendor->id)
            ->latest()
            ->latest('id')
            ->paginate(12)
            ->through(static function (Product $product) use ($salesByProduct): array {
                $metrics = $salesByProduct->get($product->id);

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'category' => $product->category?->name,
                    'price' => (float) $product->price,
                    'stock' => $product->stock,
                    'soldUnits' => (int) ($metrics->sold_units ?? 0),
                    'revenue' => (float) ($metrics->earned_revenue ?? 0),
                    'pendingRevenue' => (float) ($metrics->pending_revenue ?? 0),
                    'createdAt' => $product->created_at?->format('M d, Y') ?? '',
                    'status' => ucfirst($product->status),
                    'image' => $product->imageUrl(),
                    'editUrl' => route('vendor.products.edit', $product->id),
                    'deleteUrl' => route('vendor.products.destroy', $product->id),
                ];
            });

        return Inertia::render('Vendor/Products/Index', [
            'products' => $products,
            'createUrl' => route('vendor.products.create'),
            'renewUrl' => route('vendor.dashboard'),
            'canManage' => $vendor->hasActiveSubscription(),
            'vendorStatus' => [
                'rawStatus' => strtolower(trim((string) $vendor->status)),
                'statusLabel' => __(ucfirst($vendor->status)),
                'statusReason' => $vendor->status_reason,
                'statusUpdatedAt' => $vendor->status_updated_at?->locale(app()->getLocale())->translatedFormat('M d, Y · H:i'),
                'resolutionType' => $vendor->isPaymentResolution() ? 'payment' : 'general',
                'appeal' => [
                    'note' => $vendor->appeal_note,
                    'reference' => $vendor->appeal_reference,
                    'proofUrl' => $vendor->appealProofUrl(),
                    'submittedAt' => $vendor->appeal_submitted_at?->locale(app()->getLocale())->translatedFormat('M d, Y · H:i'),
                ],
                'isApproved' => $vendor->status === 'approved',
                'isActiveSubscription' => $vendor->hasActiveSubscription(),
            ],
            'subscription' => $vendor->subscriptionSummary(),
            'labels' => [
                'pageTitle' => __('My products'),
                'productCount' => __(':count products', ['count' => $products->total()]),
                'expiredNotice' => __('Your monthly vendor subscription (500 ETB) has expired. Renew to add or edit products.'),
                'pendingNotice' => __('Your account is awaiting admin approval. You can manage your profile, but product selling features will become available after approval.'),
                'suspendedNotice' => __('Your store is currently suspended by admin.'),
                'rejectedNotice' => __('Your vendor application was rejected.'),
                'adminNote' => __('Admin note'),
                'renewCta' => __('Renew Subscription (500 ETB)'),
                'name' => __('Product'),
                'category' => __('Category'),
                'added' => __('Added'),
                'price' => __('Price'),
                'stock' => __('Stock'),
                'lowStock' => __('Low stock'),
                'sold' => __('Sold'),
                'revenue' => __('Payout / Revenue'),
                'earned' => __('Earned'),
                'pendingApproval' => __('Pending approval'),
                'status' => __('Status'),
                'actions' => __('Actions'),
                'edit' => __('Edit'),
                'delete' => __('Delete'),
                'deleteConfirm' => __('Are you sure you want to delete this product?'),
                'empty' => __('No products have been added yet.'),
                'addProduct' => __('Add product'),
                'dashboard' => __('Dashboard'),
            ],
        ]);
    }

    // Ã¢Å¾â€¢ Ã¡Å Â Ã¡â€¹Â²Ã¡Ë†Âµ Ã¡â€¹â€¢Ã¡â€°Æ’ Ã¡Ë†ËœÃ¡Å’Â«Ã¡Å â€º Ã¡ÂÅ½Ã¡Ë†Â­Ã¡Ë†Â Ã¡Ë†â€ºÃ¡Ë†Â³Ã¡â€¹Â«
    public function create(): InertiaResponse|RedirectResponse
    {
        $user = Auth::user();

        // Ã°Å¸â€â€™ Ã¡â€¹Â¨Ã¡â€¹Â°Ã¡Ë†â€¦Ã¡Å â€¢Ã¡Å ÂÃ¡â€°Âµ Ã¡Ë†â€ºÃ¡Ë†Â¨Ã¡Å’â€¹Ã¡Å’Ë†Ã¡Å’Â« (Security Check)
        if (! $user || ($user->role !== 'vendor' && ! $user->isAdmin())) {
            return redirect()->route('login')->with('error', 'Please login as a vendor or admin to access this page.');
        }

        $vendor = Vendor::where('user_id', $user->id)->first();

        if (! $vendor) {
            return redirect()->route('vendor.register')->with('error', __('Please register your shop first.'));
        }

        if ($vendor->status !== 'approved') {
            return redirect()->route('vendor.dashboard')
                ->with('error', __('Your vendor account is waiting for admin approval before adding products.'));
        }

        if (! $vendor->hasActiveSubscription()) {
            return redirect()->route('vendor.dashboard')
                ->with('error', __('Your monthly vendor subscription (500 ETB) has expired. Please renew to add or edit products.'));
        }

        return Inertia::render('Vendor/Products/Form', [
            'categories' => Category::groupedSelectOptions(),
            'submitUrl' => route('vendor.products.store'),
            'returnUrl' => route('vendor.products'),
            'method' => 'post',
            'product' => null,
            'canFeature' => false,
            'labels' => $this->productFormLabels(false),
        ]);
    }

    // Ã°Å¸â€™Â¾ Ã¡Å Â Ã¡â€¹Â²Ã¡Ë†Âµ Ã¡â€¹â€¢Ã¡â€°Æ’ Ã¡â€¹Â³Ã¡â€°Â³Ã¡â€°Â¤Ã¡â€¹Â Ã¡â€¹ÂÃ¡Ë†ÂµÃ¡Å’Â¥ Ã¡Ë†â€ºÃ¡Ë†ÂµÃ¡â€°â‚¬Ã¡Ë†ËœÃ¡Å’Â«
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        // Ã°Å¸â€â€™ Ã¡â€¹Â¨Ã¡â€¹Â°Ã¡Ë†â€¦Ã¡Å â€¢Ã¡Å ÂÃ¡â€°Âµ Ã¡Ë†â€ºÃ¡Ë†Â¨Ã¡Å’â€¹Ã¡Å’Ë†Ã¡Å’Â« (Security Check)
        if (! $user || ($user->role !== 'vendor' && ! $user->isAdmin())) {
            return redirect()->route('login')->with('error', 'Please login as a vendor or admin to access this page.');
        }

        $vendor = Vendor::where('user_id', $user->id)->first();

        if (! $vendor) {
            return redirect()->route('vendor.register')->with('error', __('Please register your shop first.'));
        }

        if ($vendor->status !== 'approved') {
            return redirect()->route('vendor.dashboard')
                ->with('error', __('Your vendor account is waiting for admin approval before adding products.'));
        }

        if (! $vendor->hasActiveSubscription()) {
            return redirect()->route('vendor.dashboard')
                ->with('error', __('Your monthly vendor subscription (500 ETB) has expired. Please renew to add or edit products.'));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'sizes' => ['nullable'],
            'is_ad' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'images' => ['sometimes', 'array', 'max:5'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }
        $galleryImages = collect($request->file('images', []))
            ->map(static fn ($image): string => $image->store('products', 'public'))
            ->all();

        $hasActiveSubscription = $vendor->hasActiveSubscription();
        $status = $hasActiveSubscription ? 'approved' : 'pending';

        $sizes = Product::normalizeSizes($request->input('sizes', []));

        Product::create([
            'vendor_id' => $vendor->id,
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.uniqid(),
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'sizes' => $sizes !== [] ? $sizes : null,
            'is_ad' => $request->boolean('is_ad'),
            'image' => $imagePath,
            'gallery_images' => $galleryImages,
            'status' => $status,
        ]);

        return redirect()->route('vendor.products')->with(
            'success',
            $status === 'approved'
                ? __('Product published successfully.')
                : __('Product submitted for approval.'),
        );
    }

    // Ã¢Å“ÂÃ¯Â¸Â 1. Ã¡Å Â Ã¡â€¹ÂµÃ¡Ë†Å¡Ã¡Å â€¢ Ã¡â€¹Â¨Ã¡Ë†ÂÃ¡Ë†Â­Ã¡â€°Âµ Ã¡Ë†â€ºÃ¡Ë†ÂµÃ¡â€°Â°Ã¡Å Â«Ã¡Å Â¨Ã¡â€¹Â« (Edit) Ã¡ÂÅ½Ã¡Ë†Â­Ã¡Ë†Â
    public function edit($id)
    {
        $product = Product::findOrFail($id);
        $categories = Category::all();

        return view('admin.products.edit', compact('product', 'categories'));
    }

    // Ã°Å¸â€â€ž 2. Ã¡Å Â Ã¡â€¹ÂµÃ¡Ë†Å¡Ã¡Å â€¢ Ã¡â€¹Â¨Ã¡Ë†ÂÃ¡Ë†Â­Ã¡â€°Âµ Ã¡Ë†ËœÃ¡Ë†Â¨Ã¡Å’Æ’ Ã¡Ë†â€ºÃ¡Ë†ÂµÃ¡â€°Â°Ã¡Å Â«Ã¡Å Â¨Ã¡â€¹Â« (Update)
    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'is_ad' => 'nullable|boolean',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'images' => ['sometimes', 'array', 'max:5'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ]);
        $existingGalleryImages = is_array($product->gallery_images) ? $product->gallery_images : [];
        $newGalleryImages = $request->file('images', []);
        if (count($existingGalleryImages) + count($newGalleryImages) > 5) {
            return back()->withErrors([
                'images' => __('A product can have up to :count gallery images.', ['count' => 5]),
            ]);
        }

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $product->image = $request->file('image')->store('products', 'public');
        }
        $galleryImages = array_merge(
            $existingGalleryImages,
            collect($newGalleryImages)
                ->map(static fn ($image): string => $image->store('products', 'public'))
                ->all(),
        );

        $product->update([
            'category_id' => $request->category_id,
            'name' => $request->name,
            'description' => $request->description,
            'price' => $request->price,
            'stock' => $request->stock,
            'is_ad' => $request->boolean('is_ad'),
            'image' => $product->image,
            'gallery_images' => $galleryImages,
        ]);

        return redirect()->route('admin.products.index')->with('success', __('Product updated successfully.'));
    }

    // ==========================================
    // Ã°Å¸ÂÂª Ã¡â€¹Â¨Ã¡Å ÂÃ¡Å’â€¹Ã¡â€¹Â´ (Vendor) Ã¡â€¹Â¨Ã¡Ë†Â«Ã¡Ë†Â± Ã¡Å Â¥Ã¡â€°Æ’Ã¡â€¹Å½Ã¡â€°Â½ Edit Ã¡Å Â¥Ã¡Å â€œ Update Ã¡ÂË†Ã¡Å â€¢Ã¡Å Â­Ã¡Ë†Â½Ã¡Å â€“Ã¡â€°Â½
    // ==========================================

    public function vendorEdit(int $id): InertiaResponse|RedirectResponse
    {
        $user = Auth::user();

        if (! $user || $user->role !== 'vendor') {
            return redirect()->route('dashboard')->with('error', __('This section is for vendors only.'));
        }

        $vendor = Vendor::where('user_id', $user->id)->first();

        if (! $vendor) {
            return redirect()->route('vendor.register')->with('error', __('Please register your shop first.'));
        }

        if (! $vendor->hasActiveSubscription()) {
            return redirect()->route('vendor.dashboard')
                ->with('error', __('Your monthly vendor subscription (500 ETB) has expired. Please renew to add or edit products.'));
        }

        $product = Product::where('id', $id)->where('vendor_id', $vendor->id)->firstOrFail();

        return Inertia::render('Vendor/Products/Form', [
            'categories' => Category::groupedSelectOptions(),
            'submitUrl' => route('vendor.products.update', $product->id),
            'returnUrl' => route('vendor.products'),
            'method' => 'put',
            'canFeature' => false,
            'product' => [
                'name' => $product->name,
                'categoryId' => $product->category_id,
                'description' => $product->description,
                'price' => (float) $product->price,
                'stock' => $product->stock,
                'sizes' => $product->normalizedSizes(),
                'image' => $product->image && Storage::disk('public')->exists($product->image)
                    ? '/storage/'.ltrim($product->image, '/')
                    : null,
                'galleryImages' => collect(is_array($product->gallery_images) ? $product->gallery_images : [])
                    ->filter(static fn ($path): bool => is_string($path) && Storage::disk('public')->exists($path))
                    ->map(static fn (string $path): array => [
                        'path' => $path,
                        'url' => '/storage/'.ltrim($path, '/'),
                    ])
                    ->values()
                    ->all(),
            ],
            'labels' => $this->productFormLabels(true),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function productFormLabels(bool $isEditing): array
    {
        return [
            'pageTitle' => $isEditing ? __('Edit product') : __('Add product'),
            'name' => __('Product name'),
            'category' => __('Category'),
            'chooseCategory' => __('Choose a category'),
            'description' => __('Description'),
            'price' => __('Price (ETB)'),
            'stock' => __('Stock quantity'),
            'sizes' => __('Sizes / Variants (optional)'),
            'sizesHint' => __('Toggle standard sizes or enter custom/footwear sizes separated by commas (e.g., 39, 40, 41). Leave empty if not applicable.'),
            'customSizesPlaceholder' => __('e.g. 39, 40, 41, 42 or One Size'),
            'addCustomSizes' => __('Add'),
            'image' => __('Main product image'),
            'galleryImages' => __('Additional product images'),
            'currentImage' => __('Current image'),
            'save' => $isEditing ? __('Update product') : __('Submit product'),
            'cancel' => __('Cancel'),
            'back' => __('Back to products'),
        ];
    }

    public function vendorUpdate(Request $request, int $id): RedirectResponse
    {
        $user = Auth::user();

        if (! $user || $user->role !== 'vendor') {
            return redirect()->route('dashboard')->with('error', __('This section is for vendors only.'));
        }

        $vendor = Vendor::where('user_id', $user->id)->first();

        if (! $vendor) {
            return redirect()->route('vendor.register')->with('error', __('Please register your shop first.'));
        }

        if (! $vendor->hasActiveSubscription()) {
            return redirect()->route('vendor.dashboard')
                ->with('error', __('Your monthly vendor subscription (500 ETB) has expired. Please renew to add or edit products.'));
        }

        $product = Product::where('id', $id)->where('vendor_id', $vendor->id)->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'sizes' => ['nullable'],
            'is_ad' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'images' => ['sometimes', 'array', 'max:5'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'removed_gallery_images' => ['sometimes', 'array'],
            'removed_gallery_images.*' => ['string'],
        ]);
        $removedGalleryImages = is_array($request->input('removed_gallery_images'))
            ? $request->input('removed_gallery_images')
            : [];
        $existingGalleryImages = array_values(array_filter(
            is_array($product->gallery_images) ? $product->gallery_images : [],
            static fn ($path): bool => is_string($path) && ! in_array($path, $removedGalleryImages, true),
        ));
        $newGalleryImages = $request->file('images', []);
        if (count($existingGalleryImages) + count($newGalleryImages) > 5) {
            return back()->withErrors([
                'images' => __('A product can have up to :count gallery images.', ['count' => 5]),
            ]);
        }

        $oldImagePath = $product->image;
        $newImagePath = null;
        if ($request->hasFile('image')) {
            $newImagePath = $request->file('image')->store('products', 'public');
            $existingGalleryImages = array_values(array_filter(
                $existingGalleryImages,
                static fn (string $path): bool => $path !== $oldImagePath,
            ));
        }
        $galleryImages = array_merge(
            $existingGalleryImages,
            collect($newGalleryImages)
                ->map(static fn ($image): string => $image->store('products', 'public'))
                ->all(),
        );

        $hasActiveSubscription = $vendor->hasActiveSubscription();
        $status = $product->status === 'approved' || $hasActiveSubscription
            ? 'approved'
            : $product->status;

        $sizes = Product::normalizeSizes($request->input('sizes', []));

        $product->update([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'sizes' => $sizes !== [] ? $sizes : null,
            'is_ad' => $request->boolean('is_ad'),
            'image' => $newImagePath ?? $oldImagePath,
            'gallery_images' => $galleryImages,
            'status' => $status,
        ]);

        if ($newImagePath && $oldImagePath && $oldImagePath !== $newImagePath) {
            Storage::disk('public')->delete($oldImagePath);
        }
        foreach ($removedGalleryImages as $removedPath) {
            if (is_string($removedPath) && Storage::disk('public')->exists($removedPath)) {
                Storage::disk('public')->delete($removedPath);
            }
        }

        return redirect()->route('vendor.products')->with('success', __('Product updated successfully.'));
    }

    // Ã°Å¸â€”â€˜Ã¯Â¸Â 3. Ã¡Ë†ÂÃ¡Ë†Â­Ã¡â€°Â±Ã¡Å â€¢ Ã¡Å Â¨Ã¡â€¹Â³Ã¡â€°Â³Ã¡â€°Â¤Ã¡â€¹Â Ã¡Ë†Ë†Ã¡Ë†â€ºÃ¡Å’Â¥Ã¡Ââ€¹Ã¡â€°Âµ (Destroy / Delete)
    public function vendorDestroy(int $id): RedirectResponse
    {
        $user = Auth::user();

        if (! $user || $user->role !== 'vendor') {
            return redirect()->route('dashboard')->with('error', __('This section is for vendors only.'));
        }

        $vendor = Vendor::where('user_id', $user->id)->first();

        if (! $vendor) {
            return redirect()->route('vendor.register')->with('error', __('Please register your shop first.'));
        }

        $product = Product::where('id', $id)->where('vendor_id', $vendor->id)->firstOrFail();

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }
        foreach ($product->gallery_images ?? [] as $galleryImage) {
            Storage::disk('public')->delete($galleryImage);
        }

        $product->delete();

        return redirect()->route('vendor.products')->with('success', __('Product deleted successfully.'));
    }

    // Ã°Å¸â€”â€˜Ã¯Â¸Â Ã¡â€¹Â¨Ã¡Å Â Ã¡â€¹ÂµÃ¡Ë†Å¡Ã¡Å â€¢ Ã¡Ë†ÂÃ¡Ë†Â­Ã¡â€°Âµ Ã¡Ë†â€ºÃ¡Å’Â¥Ã¡ÂÅ Ã¡â€¹Â« (Destroy) Ã¡ÂË†Ã¡Å â€¢Ã¡Å Â­Ã¡Ë†Â½Ã¡Å â€¢
    public function destroy($id)
    {
        $product = Product::findOrFail($id);

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return redirect()->route('admin.products.index')->with('success', __('Product deleted successfully.'));
    }

    // Ã¢Å“â€¦ Ã¡â€¹Â¨Ã¡Å Â Ã¡â€¹ÂµÃ¡Ë†Å¡Ã¡Å â€¢ Ã¡â€¹Â¨Ã¡Ë†ÂÃ¡Ë†Â­Ã¡â€°Âµ Ã¡Ë†â€ºÃ¡Å’Â½Ã¡â€¹Â°Ã¡â€°â€šÃ¡â€¹Â« (Approve) Ã¡ÂË†Ã¡Å â€¢Ã¡Å Â­Ã¡Ë†Â½Ã¡Å â€¢
    public function approve($id)
    {
        $product = Product::findOrFail($id);
        $product->status = 'approved';
        $product->save();

        return redirect()->back()->with('success', __('Product approved successfully.'));
    }

    // Ã°Å¸â€“Â¼Ã¯Â¸Â Ã¡â€¹Â¨Ã¡Å ÂÃ¡Å’â€¹Ã¡â€¹Â´ (Vendor) Profile Photo Ã¡Ë†â€ºÃ¡Ë†ÂµÃ¡Å’Ë†Ã¡â€°Â¢Ã¡â€¹Â« Ã¡Å Â¥Ã¡Å â€œ Ã¡Ë†ËœÃ¡â€°â‚¬Ã¡â€¹Â¨Ã¡Ë†ÂªÃ¡â€¹Â« Ã¡ÂË†Ã¡Å â€¢Ã¡Å Â­Ã¡Ë†Â½Ã¡Å â€¢
    public function updateVendorProfilePhoto(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if (! $user || $user->role !== 'vendor') {
            return redirect()->route('home')->with('error', 'This section is for vendors only.');
        }

        $request->validate([
            'profile_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $vendor = Vendor::where('user_id', $user->id)->first();

        if (! $vendor) {
            return back()->with('error', 'Vendor profile not found.');
        }

        if ($vendor->profile_photo && Storage::disk('public')->exists($vendor->profile_photo)) {
            Storage::disk('public')->delete($vendor->profile_photo);
        }

        $path = $request->file('profile_photo')->store('vendor-profiles', 'public');

        $vendor->profile_photo = $path;
        $vendor->save();

        return back()->with('success', __('Profile photo updated successfully.'));
    }
}
