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

    public function index(): InertiaResponse
    {
        $products = Product::query()
            ->with(['vendor:id,shop_name', 'category:id,name'])
            ->latest()
            ->paginate(15)
            ->through(static fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category?->name,
                'vendor' => $product->vendor?->shop_name ?? __('Unknown'),
                'price' => (float) $product->price,
                'stock' => $product->stock,
                'status' => ucfirst($product->status),
                'image' => $product->imageUrl(),
                'editUrl' => route('admin.products.edit', $product->id),
                'approveUrl' => route('admin.products.approve', $product->id),
                'deleteUrl' => route('admin.products.destroy', $product->id),
            ]);

        return Inertia::render('Admin/Products/Index', [
            'products' => $products,
            'createUrl' => route('admin.products.create'),
            'labels' => [
                'pageTitle' => __('Products Management'),
                'productCount' => __(':count products', ['count' => $products->total()]),
                'name' => __('Product'),
                'category' => __('Category'),
                'vendor' => __('Store'),
                'price' => __('Price'),
                'stock' => __('Stock'),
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
        $categories = Category::query()->orderBy('name')->get(['id', 'name']);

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
        $categories = Category::query()->orderBy('name')->get(['id', 'name']);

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
                'isAd' => $product->is_ad,
                'image' => $product->image ? Storage::disk('public')->url($product->image) : null,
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
            'is_ad' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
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

        $validated['slug'] = $this->uniqueSlug($validated['name'], $product);
        $validated['is_ad'] = $request->boolean('is_ad');
        $validated['gallery_images'] = array_merge(
            $existingGalleryImages,
            collect($newGalleryImages)
                ->map(static fn ($image): string => $image->store('products', 'public'))
                ->all(),
        );
        unset($validated['images']);

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');

            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            $validated['image'] = $imagePath;
        }

        $product->update($validated);

        return redirect()->route('admin.products.index')->with('success', 'ምርቱ በተሳካ ሁኔታ ተስተካክሏል!');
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
