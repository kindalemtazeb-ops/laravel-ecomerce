<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\SupportMessage;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ProductController extends Controller
{
    public function dashboard(): InertiaResponse
    {
        $supportMessages = SupportMessage::query()
            ->latest()
            ->paginate(10, ['*'], 'support_page')
            ->through(static fn (SupportMessage $supportMessage): array => [
                'id' => $supportMessage->id,
                'name' => $supportMessage->name,
                'email' => $supportMessage->email,
                'accountType' => ucfirst($supportMessage->account_type),
                'subject' => $supportMessage->subject,
                'message' => $supportMessage->message,
                'isRead' => $supportMessage->is_read,
                'createdAt' => $supportMessage->created_at?->format('M d, Y H:i') ?? '',
                'markReadUrl' => route('admin.support-messages.read', $supportMessage),
            ]);

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'products' => Product::query()->count(),
                'vendors' => Vendor::query()->count(),
                'pendingVendors' => Vendor::query()->where('status', '!=', 'approved')->count(),
                'orders' => Order::query()->count(),
                'users' => User::query()->count(),
                'unreadSupportMessages' => SupportMessage::query()->where('is_read', false)->count(),
            ],
            'supportMessages' => $supportMessages,
            'links' => [
                'products' => route('admin.products.index'),
                'categories' => route('admin.categories.index'),
                'orders' => route('admin.orders.index'),
                'vendors' => route('admin.vendors.index'),
                'supportMessages' => route('admin.support-messages.index'),
                'addAdmin' => route('admin.admins.create'),
            ],
            'labels' => [
                'pageTitle' => __('Admin dashboard'),
                'intro' => __('Manage marketplace operations and review platform activity.'),
                'products' => __('Products'),
                'vendors' => __('Vendors'),
                'pendingVendors' => __('Vendor approvals pending'),
                'orders' => __('Orders'),
                'users' => __('Users'),
                'unreadSupportMessages' => __('Unread support messages'),
                'manageProducts' => __('Manage products'),
                'manageCategories' => __('Manage categories'),
                'manageOrders' => __('Manage orders and tracking'),
                'manageVendors' => __('Review vendors'),
                'addAdmin' => __('Add another admin'),
                'supportMessagesTitle' => __('Support messages'),
                'supportMessagesSubtitle' => __('Recent inquiries submitted by shoppers, vendors, and visitors from the Help page.'),
                'viewAllSupportMessages' => __('View all messages'),
                'noSupportMessages' => __('No support messages received yet.'),
                'sender' => __('Sender'),
                'accountType' => __('Account'),
                'subject' => __('Subject & message'),
                'status' => __('Status'),
                'received' => __('Received'),
                'action' => __('Action'),
                'unread' => __('Unread'),
                'read' => __('Read'),
                'markAsRead' => __('Mark as read'),
                'previous' => __('Previous'),
                'next' => __('Next'),
            ],
        ]);
    }

    public function index(Request $request): InertiaResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'owner' => ['nullable', 'string', 'max:32'],
            'low_stock' => ['nullable', 'boolean'],
        ]);

        $salesByProduct = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->selectRaw("
                order_items.product_id,
                SUM(CASE WHEN LOWER(orders.status) IN ('paid', 'completed') THEN order_items.quantity ELSE 0 END) as sold_units,
                SUM(CASE WHEN LOWER(orders.status) IN ('paid', 'completed') THEN order_items.price * order_items.quantity ELSE 0 END) as earned_revenue,
                SUM(CASE WHEN LOWER(orders.status) = 'pending' THEN order_items.price * order_items.quantity ELSE 0 END) as pending_revenue
            ")
            ->groupBy('order_items.product_id')
            ->get()
            ->keyBy('product_id');

        $allProductsForGroups = Product::query()
            ->with('vendor:id,shop_name,status,subscription_status,approved_at,subscription_expires_at,subscription_amount_etb,updated_at')
            ->get(['id', 'vendor_id', 'stock']);

        $storeGroups = $allProductsForGroups
            ->groupBy(static fn (Product $product): string => $product->vendor_id ? 'vendor-'.$product->vendor_id : 'platform')
            ->map(static function ($groupProducts, string $key) use ($salesByProduct): array {
                $first = $groupProducts->first();
                $isPlatform = $key === 'platform';
                $vendor = $isPlatform ? null : $first?->vendor;
                $soldUnits = 0;
                $revenue = 0.0;
                $pendingRevenue = 0.0;

                foreach ($groupProducts as $p) {
                    $m = $salesByProduct->get($p->id);
                    $soldUnits += (int) ($m->sold_units ?? 0);
                    $revenue += (float) ($m->earned_revenue ?? 0);
                    $pendingRevenue += (float) ($m->pending_revenue ?? 0);
                }

                return [
                    'key' => $key,
                    'ownerParam' => $isPlatform ? 'platform' : (string) $vendor?->id,
                    'name' => $isPlatform ? __('HabeshaCart store') : ($vendor?->shop_name ?? __('HabeshaCart store')),
                    'isPlatform' => $isPlatform,
                    'subscription' => $vendor?->subscriptionSummary(),
                    'productCount' => $groupProducts->count(),
                    'totalStock' => (int) $groupProducts->sum('stock'),
                    'soldUnits' => $soldUnits,
                    'revenue' => $revenue,
                    'pendingRevenue' => $pendingRevenue,
                ];
            })
            ->sortByDesc('productCount')
            ->values()
            ->all();

        $search = trim((string) ($filters['search'] ?? ''));
        $owner = (string) ($filters['owner'] ?? '');
        $lowStock = $request->boolean('low_stock');

        $products = Product::query()
            ->with(['vendor:id,shop_name', 'category:id,name'])
            ->when($search !== '', static function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%");
            })
            ->when($owner === 'platform', static function ($query): void {
                $query->whereNull('vendor_id');
            })
            ->when($owner !== '' && $owner !== 'platform' && is_numeric($owner), static function ($query) use ($owner): void {
                $query->where('vendor_id', (int) $owner);
            })
            ->when($lowStock, static function ($query): void {
                $query->where('stock', '<=', 5);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(static function (Product $product) use ($salesByProduct): array {
                $metrics = $salesByProduct->get($product->id);
                $isPlatform = $product->vendor_id === null;

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'category' => $product->category?->name,
                    'vendor' => $isPlatform ? __('HabeshaCart store') : ($product->vendor?->shop_name ?? __('HabeshaCart store')),
                    'isPlatform' => $isPlatform,
                    'price' => (float) $product->price,
                    'stock' => $product->stock,
                    'soldUnits' => (int) ($metrics->sold_units ?? 0),
                    'revenue' => (float) ($metrics->earned_revenue ?? 0),
                    'pendingRevenue' => (float) ($metrics->pending_revenue ?? 0),
                    'createdAt' => $product->created_at?->format('M d, Y') ?? '',
                    'status' => ucfirst($product->status),
                    'image' => $product->imageUrl(),
                    'editUrl' => route('admin.products.edit', $product->id),
                    'approveUrl' => route('admin.products.approve', $product->id),
                    'deleteUrl' => route('admin.products.destroy', $product->id),
                ];
            });

        return Inertia::render('Admin/Products/Index', [
            'products' => $products,
            'storeGroups' => $storeGroups,
            'filters' => [
                'search' => $search,
                'owner' => $owner,
                'low_stock' => $lowStock,
            ],
            'indexUrl' => route('admin.products.index'),
            'createUrl' => route('admin.products.create'),
            'labels' => [
                'pageTitle' => __('Products Management'),
                'productCount' => __(':count products', ['count' => $products->total()]),
                'allProductsTab' => __('All products'),
                'bySellerTab' => __('By seller / store'),
                'searchPlaceholder' => __('Search product name...'),
                'allOwners' => __('All sellers & platform'),
                'lowStockOnly' => __('Low stock only (≤5)'),
                'clearFilters' => __('Clear'),
                'totalProducts' => __('Products'),
                'totalStock' => __('Total stock'),
                'totalSold' => __('Units sold'),
                'totalRevenue' => __('ETB revenue'),
                'name' => __('Product'),
                'category' => __('Category'),
                'vendor' => __('Store / Owner'),
                'platformStore' => __('Platform store'),
                'vendorStore' => __('Vendor'),
                'added' => __('Added'),
                'price' => __('Price'),
                'stock' => __('Stock'),
                'lowStock' => __('Low stock'),
                'sold' => __('Sold'),
                'revenue' => __('Revenue'),
                'pendingApproval' => __('Pending approval'),
                'earned' => __('Earned'),
                'status' => __('Status'),
                'actions' => __('Actions'),
                'edit' => __('Edit'),
                'approve' => __('Approve'),
                'delete' => __('Delete'),
                'deleteConfirm' => __('Are you sure you want to delete this product?'),
                'empty' => __('No products posted yet.'),
                'addProduct' => __('Add product'),
            ],
        ]);
    }

    public function create(): InertiaResponse
    {
        $categories = Category::groupedSelectOptions();

        return Inertia::render('Admin/Products/Form', [
            'categories' => $categories,
            'submitUrl' => route('admin.products.store'),
            'returnUrl' => route('admin.products.index'),
            'method' => 'post',
            'product' => null,
            'canFeature' => true,
            'labels' => $this->productFormLabels(false),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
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

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }
        $validated['gallery_images'] = collect($request->file('images', []))
            ->map(static fn ($image): string => $image->store('products', 'public'))
            ->all();
        unset($validated['images']);

        $validated['is_ad'] = $request->boolean('is_ad');
        $sizes = Product::normalizeSizes($request->input('sizes', []));
        $validated['sizes'] = $sizes !== [] ? $sizes : null;

        Product::create([
            ...$validated,
            'slug' => $this->uniqueSlug($validated['name']),
            'status' => 'approved',
        ]);

        return redirect()->route('admin.products.index')->with('success', 'ዕቃው በተሳካ ሁኔታ ተፈጥሯል!');
    }

    public function edit(int $id): InertiaResponse
    {
        $product = Product::findOrFail($id);
        $categories = Category::groupedSelectOptions();

        return Inertia::render('Admin/Products/Form', [
            'categories' => $categories,
            'submitUrl' => route('admin.products.update', $product->id),
            'returnUrl' => route('admin.products.index'),
            'method' => 'put',
            'canFeature' => true,
            'product' => [
                'name' => $product->name,
                'categoryId' => $product->category_id,
                'description' => $product->description,
                'price' => (float) $product->price,
                'stock' => $product->stock,
                'sizes' => $product->normalizedSizes(),
                'isAd' => $product->is_ad,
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

    public function update(Request $request, int $id): RedirectResponse
    {
        $product = Product::findOrFail($id);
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
        $validated['slug'] = $this->uniqueSlug($validated['name'], $product);
        $validated['is_ad'] = $request->boolean('is_ad');
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
            $validated['image'] = $imagePath;
            if ($oldImagePath && $oldImagePath !== $imagePath) {
                Storage::disk('public')->delete($oldImagePath);
            }
            $existingGalleryImages = array_values(array_filter(
                $existingGalleryImages,
                static fn (string $path): bool => $path !== $oldImagePath,
            ));
        }

        $validated['gallery_images'] = array_merge(
            $existingGalleryImages,
            collect($newGalleryImages)
                ->map(static fn ($image): string => $image->store('products', 'public'))
                ->all(),
        );
        $sizes = Product::normalizeSizes($request->input('sizes', []));
        $validated['sizes'] = $sizes !== [] ? $sizes : null;
        unset($validated['images'], $validated['removed_gallery_images']);

        $product->update($validated);

        foreach ($removedGalleryImages as $removedPath) {
            if (is_string($removedPath) && Storage::disk('public')->exists($removedPath)) {
                Storage::disk('public')->delete($removedPath);
            }
        }

        return redirect()->route('admin.products.index')->with('success', __('Product updated successfully.'));
    }

    public function approve($id)
    {
        $product = Product::findOrFail($id);
        $product->status = 'approved';
        $product->save();

        return redirect()->back()->with('success', 'ዕቃው በተሳካ ሁኔታ ጸድቋል!');
    }

    /**
     * @return array<string, string>
     */
    private function productFormLabels(bool $isEditing): array
    {
        return [
            'pageTitle' => $isEditing ? __('Edit product') : __('Add product'),
            'back' => __('Back'),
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
            'isAd' => __('Feature as an advertisement'),
            'image' => __('Main product image'),
            'galleryImages' => __('Additional product images'),
            'currentImage' => __('Current image'),
            'save' => $isEditing ? __('Update product') : __('Create product'),
            'cancel' => __('Cancel'),
        ];
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }
        foreach ($product->gallery_images ?? [] as $galleryImage) {
            Storage::disk('public')->delete($galleryImage);
        }

        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'ዕቃው በተሳካ ሁኔታ ተሰርዟል!');
    }

    private function uniqueSlug(string $name, ?Product $except = null): string
    {
        $baseSlug = Str::slug($name) ?: 'product';
        $slug = $baseSlug;
        $suffix = 1;

        while (Product::query()
            ->where('slug', $slug)
            ->when($except, fn ($query) => $query->where('id', '!=', $except->id))
            ->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        return $slug;
    }
}
