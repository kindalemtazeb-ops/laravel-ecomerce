<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(Product $product): View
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

        return view('products.show', compact('product', 'relatedProducts'));
    }

    // Ã°Å¸Å’Â Ã¡â€¹Â¨Ã¡Å Â Ã¡â€¹ÂµÃ¡Ë†Å¡Ã¡Å â€¢ Ã¡â€¹Â¨Ã¡Ë†ÂÃ¡Ë†Â­Ã¡â€°Â¶Ã¡â€°Â½ Ã¡â€¹ÂÃ¡Ë†Â­Ã¡â€¹ÂÃ¡Ë†Â­
    public function index()
    {
        $products = Product::with('vendor')->latest()->get();
        $vendors = Vendor::all();
        $users = User::all();

        return view('admin.products.index', compact('products', 'vendors', 'users'));
    }

    public function vendorIndex(): View|RedirectResponse
    {
        $user = Auth::user();

        if ($user?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        // Ã°Å¸â€â€™ Ã¡â€¹Â¨Ã¡â€¹Â°Ã¡Ë†â€¦Ã¡Å â€¢Ã¡Å ÂÃ¡â€°Âµ Ã¡Ë†â€ºÃ¡Ë†Â¨Ã¡Å’â€¹Ã¡Å’Ë†Ã¡Å’Â« (Security Check)
        if (! $user || $user->role !== 'vendor') {
            return redirect()->route('login')->with('error', 'Please login as a vendor or admin to access this page.');
        }

        $vendor = Vendor::where('user_id', $user->id)->first();

        if (! $vendor) {
            return redirect()->route('vendor.payment')->with('error', 'Please submit your vendor payment details.');
        }

        // Ã¡â€¹Â¨Ã¡â€¹Å¡Ã¡Ë†â€¦Ã¡Å â€¢ Ã¡â€°Â¬Ã¡Å â€¢Ã¡â€¹Â°Ã¡Ë†Â­ Ã¡Ë†ÂÃ¡Ë†â€°Ã¡Ë†Â Ã¡Ë†ÂÃ¡Ë†Â­Ã¡â€°Â¶Ã¡â€°Â½ Ã¡â€°Â Ã¡Ë†â„¢Ã¡Ë†â€° Ã¡â€¹Â«Ã¡Ë†ËœÃ¡Å’Â£Ã¡Ë†Â
        $products = Product::query()
            ->with('category:id,name')
            ->where('vendor_id', $vendor->id)
            ->latest()
            ->paginate(12);

        return view('v-dashboard.index', compact('products', 'vendor'));
    }

    // Ã¢Å¾â€¢ Ã¡Å Â Ã¡â€¹Â²Ã¡Ë†Âµ Ã¡â€¹â€¢Ã¡â€°Æ’ Ã¡Ë†ËœÃ¡Å’Â«Ã¡Å â€º Ã¡ÂÅ½Ã¡Ë†Â­Ã¡Ë†Â Ã¡Ë†â€ºÃ¡Ë†Â³Ã¡â€¹Â«
    public function create(): View|RedirectResponse
    {
        $user = Auth::user();

        // Ã°Å¸â€â€™ Ã¡â€¹Â¨Ã¡â€¹Â°Ã¡Ë†â€¦Ã¡Å â€¢Ã¡Å ÂÃ¡â€°Âµ Ã¡Ë†â€ºÃ¡Ë†Â¨Ã¡Å’â€¹Ã¡Å’Ë†Ã¡Å’Â« (Security Check)
        if (! $user || ($user->role !== 'vendor' && ! $user->isAdmin())) {
            return redirect()->route('login')->with('error', 'Please login as a vendor or admin to access this page.');
        }

        $vendor = Vendor::where('user_id', $user->id)->first();

        if (! $vendor) {
            return redirect()->route('vendor.register')->with('error', 'Ã¡Å Â¥Ã¡â€°Â£Ã¡Å Â­Ã¡â€¹Å½ Ã¡â€°Â Ã¡Ë†ËœÃ¡Å’â‚¬Ã¡Ë†ËœÃ¡Ë†ÂªÃ¡â€¹Â« Ã¡Ë†Â±Ã¡â€°â€¦Ã¡â€¹Å½Ã¡Å â€¢ Ã¡â€¹Â­Ã¡Ë†ËœÃ¡â€¹ÂÃ¡Å’Ë†Ã¡â€°Â¡!');
        }

        if ($vendor->status !== 'approved') {
            return redirect()->route('vendor.dashboard')
                ->with('error', 'Ã¡Å Â Ã¡â€¹ÂµÃ¡Ë†Å¡Ã¡Å â€˜ Ã¡Å Â Ã¡Å Â«Ã¡â€¹ÂÃ¡Å â€¢Ã¡â€°ÂµÃ¡â€¹Å½Ã¡Å â€¢ Ã¡Å Â¥Ã¡Ë†ÂµÃ¡Å ÂªÃ¡â€¹Â«Ã¡Å’Â¸Ã¡â€¹ÂµÃ¡â€°â€¦ Ã¡â€¹ÂµÃ¡Ë†Â¨Ã¡Ë†Âµ Ã¡Ë†ÂÃ¡Ë†Â­Ã¡â€°Âµ Ã¡Ë†ËœÃ¡Å’Â«Ã¡Å â€¢ Ã¡Å Â Ã¡â€¹Â­Ã¡â€°Â½Ã¡Ë†â€°Ã¡Ë†ÂÃ¡ÂÂ¢');
        }

        $categories = Category::query()->orderBy('name')->get();

        return view('vendor.products.create', compact('categories'));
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
            return redirect()->route('vendor.register')->with('error', 'Ã¡Å Â¥Ã¡â€°Â£Ã¡Å Â­Ã¡â€¹Å½ Ã¡â€°Â Ã¡Ë†ËœÃ¡Å’â‚¬Ã¡Ë†ËœÃ¡Ë†ÂªÃ¡â€¹Â« Ã¡Ë†Â±Ã¡â€°â€¦Ã¡â€¹Å½Ã¡Å â€¢ Ã¡â€¹Â­Ã¡Ë†ËœÃ¡â€¹ÂÃ¡Å’Ë†Ã¡â€°Â¡!');
        }

        if ($vendor->status !== 'approved') {
            return redirect()->route('vendor.dashboard')
                ->with('error', 'Ã¡Å Â Ã¡â€¹ÂµÃ¡Ë†Å¡Ã¡Å â€˜ Ã¡Å Â Ã¡Å Â«Ã¡â€¹ÂÃ¡Å â€¢Ã¡â€°ÂµÃ¡â€¹Å½Ã¡Å â€¢ Ã¡Ë†ÂµÃ¡Ë†â€¹Ã¡Ë†â€¹Ã¡Å’Â¸Ã¡â€¹Â°Ã¡â€°â‚¬Ã¡â€¹Â Ã¡Ë†ÂÃ¡Ë†Â­Ã¡â€°Âµ Ã¡Ë†ËœÃ¡Ë†Ë†Ã¡Å’Â Ã¡ÂÂ Ã¡Å Â Ã¡â€¹Â­Ã¡â€°Â½Ã¡Ë†â€°Ã¡Ë†ÂÃ¡ÂÂ¢');
        }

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

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }
        $galleryImages = collect($request->file('images', []))
            ->map(static fn ($image): string => $image->store('products', 'public'))
            ->all();

        Product::create([
            'vendor_id' => $vendor->id,
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.uniqid(),
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'is_ad' => $request->boolean('is_ad'),
            'image' => $imagePath,
            'gallery_images' => $galleryImages,
            'status' => 'pending',
        ]);

        return redirect()->route('vendor.products')->with('success', 'Product submitted for approval.');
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

        return redirect()->route('admin.products.index')->with('success', 'Ã¡Ë†ÂÃ¡Ë†Â­Ã¡â€°Â± Ã¡â€°Â Ã¡â€°Â°Ã¡Ë†Â³Ã¡Å Â« Ã¡Ë†ÂÃ¡Å â€Ã¡â€°Â³ Ã¡â€°Â°Ã¡Ë†ÂµÃ¡â€°Â°Ã¡Å Â«Ã¡Å Â­Ã¡Ë†ÂÃ¡Ë†Â!');
    }

    // ==========================================
    // Ã°Å¸ÂÂª Ã¡â€¹Â¨Ã¡Å ÂÃ¡Å’â€¹Ã¡â€¹Â´ (Vendor) Ã¡â€¹Â¨Ã¡Ë†Â«Ã¡Ë†Â± Ã¡Å Â¥Ã¡â€°Æ’Ã¡â€¹Å½Ã¡â€°Â½ Edit Ã¡Å Â¥Ã¡Å â€œ Update Ã¡ÂË†Ã¡Å â€¢Ã¡Å Â­Ã¡Ë†Â½Ã¡Å â€“Ã¡â€°Â½
    // ==========================================

    public function vendorEdit(int $id): View|RedirectResponse
    {
        $user = Auth::user();

        if (! $user || ($user->role !== 'vendor' && ! $user->isAdmin())) {
            return redirect()->route('login')->with('error', 'Please login as a vendor or admin to access this page.');
        }

        $vendor = Vendor::where('user_id', $user->id)->first();

        if (! $vendor) {
            return redirect()->route('vendor.register')->with('error', 'Ã¡Å Â¥Ã¡â€°Â£Ã¡Å Â­Ã¡â€¹Å½ Ã¡â€°Â Ã¡Ë†ËœÃ¡Å’â‚¬Ã¡Ë†ËœÃ¡Ë†ÂªÃ¡â€¹Â« Ã¡Ë†Â±Ã¡â€°â€¦Ã¡â€¹Å½Ã¡Å â€¢ Ã¡â€¹Â­Ã¡Ë†ËœÃ¡â€¹ÂÃ¡Å’Ë†Ã¡â€°Â¡!');
        }

        $product = Product::where('id', $id)->where('vendor_id', $vendor->id)->firstOrFail();
        $categories = Category::query()->orderBy('name')->get();

        return view('v-dashboard.edit', compact('product', 'categories'));
    }

    public function vendorUpdate(Request $request, int $id): RedirectResponse
    {
        $user = Auth::user();

        if (! $user || ($user->role !== 'vendor' && ! $user->isAdmin())) {
            return redirect()->route('login')->with('error', 'Please login as a vendor or admin to access this page.');
        }

        $vendor = Vendor::where('user_id', $user->id)->first();

        if (! $vendor) {
            return redirect()->route('vendor.register')->with('error', 'Ã¡Å Â¥Ã¡â€°Â£Ã¡Å Â­Ã¡â€¹Å½ Ã¡â€°Â Ã¡Ë†ËœÃ¡Å’â‚¬Ã¡Ë†ËœÃ¡Ë†ÂªÃ¡â€¹Â« Ã¡Ë†Â±Ã¡â€°â€¦Ã¡â€¹Å½Ã¡Å â€¢ Ã¡â€¹Â­Ã¡Ë†ËœÃ¡â€¹ÂÃ¡Å’Ë†Ã¡â€°Â¡!');
        }

        $product = Product::where('id', $id)->where('vendor_id', $vendor->id)->firstOrFail();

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

        $oldImagePath = $product->image;
        $newImagePath = null;
        if ($request->hasFile('image')) {
            $newImagePath = $request->file('image')->store('products', 'public');
        }
        $galleryImages = array_merge(
            $existingGalleryImages,
            collect($newGalleryImages)
                ->map(static fn ($image): string => $image->store('products', 'public'))
                ->all(),
        );

        $product->update([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'is_ad' => $request->boolean('is_ad'),
            'image' => $newImagePath ?? $oldImagePath,
            'gallery_images' => $galleryImages,
            'status' => 'pending',
        ]);

        if ($newImagePath && $oldImagePath) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()->route('vendor.products')->with('success', 'Product updated and submitted for approval.');
    }

    // Ã°Å¸â€”â€˜Ã¯Â¸Â 3. Ã¡Ë†ÂÃ¡Ë†Â­Ã¡â€°Â±Ã¡Å â€¢ Ã¡Å Â¨Ã¡â€¹Â³Ã¡â€°Â³Ã¡â€°Â¤Ã¡â€¹Â Ã¡Ë†Ë†Ã¡Ë†â€ºÃ¡Å’Â¥Ã¡Ââ€¹Ã¡â€°Âµ (Destroy / Delete)
    public function vendorDestroy(int $id): RedirectResponse
    {
        $user = Auth::user();

        if (! $user || ($user->role !== 'vendor' && ! $user->isAdmin())) {
            return redirect()->route('login')->with('error', 'Please login as a vendor or admin to access this page.');
        }

        if ($user->isAdmin()) {
            $product = Product::findOrFail($id);
        } else {
            $vendor = Vendor::where('user_id', $user->id)->first();

            if (! $vendor) {
                return redirect()->route('vendor.register')->with('error', 'Ã¡Å Â¥Ã¡â€°Â£Ã¡Å Â­Ã¡â€¹Å½ Ã¡â€°Â Ã¡Ë†ËœÃ¡Å’â‚¬Ã¡Ë†ËœÃ¡Ë†ÂªÃ¡â€¹Â« Ã¡Ë†Â±Ã¡â€°â€¦Ã¡â€¹Å½Ã¡Å â€¢ Ã¡â€¹Â­Ã¡Ë†ËœÃ¡â€¹ÂÃ¡Å’Ë†Ã¡â€°Â¡!');
            }

            $product = Product::where('id', $id)->where('vendor_id', $vendor->id)->firstOrFail();
        }

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }
        foreach ($product->gallery_images ?? [] as $galleryImage) {
            Storage::disk('public')->delete($galleryImage);
        }

        $product->delete();

        if ($user->isAdmin()) {
            return redirect()->route('admin.products.index')->with('success', 'Ã¡Ë†ÂÃ¡Ë†Â­Ã¡â€°Â± Ã¡â€°Â Ã¡Å Â Ã¡â€¹ÂµÃ¡Ë†Å¡Ã¡Å â€¢ Ã¡â€°Â Ã¡â€°Â°Ã¡Ë†Â³Ã¡Å Â« Ã¡Ë†ÂÃ¡Å â€Ã¡â€°Â³ Ã¡Å’Â Ã¡ÂÂÃ¡â€°Â·Ã¡Ë†Â! Ã°Å¸â€”â€˜Ã¯Â¸Â');
        }

        return redirect()->route('vendor.products')->with('success', 'Ã¡Ë†ÂÃ¡Ë†Â­Ã¡â€°Â± Ã¡â€°Â Ã¡â€°Â°Ã¡Ë†Â³Ã¡Å Â« Ã¡Ë†ÂÃ¡Å â€Ã¡â€°Â³ Ã¡Å’Â Ã¡ÂÂÃ¡â€°Â·Ã¡Ë†Â! Ã°Å¸â€”â€˜Ã¯Â¸Â');
    }

    // Ã°Å¸â€”â€˜Ã¯Â¸Â Ã¡â€¹Â¨Ã¡Å Â Ã¡â€¹ÂµÃ¡Ë†Å¡Ã¡Å â€¢ Ã¡Ë†ÂÃ¡Ë†Â­Ã¡â€°Âµ Ã¡Ë†â€ºÃ¡Å’Â¥Ã¡ÂÅ Ã¡â€¹Â« (Destroy) Ã¡ÂË†Ã¡Å â€¢Ã¡Å Â­Ã¡Ë†Â½Ã¡Å â€¢
    public function destroy($id)
    {
        $product = Product::findOrFail($id);

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Ã¡Ë†ÂÃ¡Ë†Â­Ã¡â€°Â± Ã¡â€°Â Ã¡Å Â Ã¡â€¹ÂµÃ¡Ë†Å¡Ã¡Å â€˜ Ã¡â€°Â Ã¡â€°Â°Ã¡Ë†Â³Ã¡Å Â« Ã¡Ë†ÂÃ¡Å â€Ã¡â€°Â³ Ã¡Å’Â Ã¡ÂÂÃ¡â€°Â·Ã¡Ë†Â! Ã°Å¸â€”â€˜Ã¯Â¸Â');
    }

    // Ã¢Å“â€¦ Ã¡â€¹Â¨Ã¡Å Â Ã¡â€¹ÂµÃ¡Ë†Å¡Ã¡Å â€¢ Ã¡â€¹Â¨Ã¡Ë†ÂÃ¡Ë†Â­Ã¡â€°Âµ Ã¡Ë†â€ºÃ¡Å’Â½Ã¡â€¹Â°Ã¡â€°â€šÃ¡â€¹Â« (Approve) Ã¡ÂË†Ã¡Å â€¢Ã¡Å Â­Ã¡Ë†Â½Ã¡Å â€¢
    public function approve($id)
    {
        $product = Product::findOrFail($id);
        $product->status = 'approved';
        $product->save();

        return redirect()->back()->with('success', 'Ã¡Ë†ÂÃ¡Ë†Â­Ã¡â€°Â± Ã¡â€°Â Ã¡â€°Â°Ã¡Ë†Â³Ã¡Å Â« Ã¡Ë†ÂÃ¡Å â€Ã¡â€°Â³ Ã¡Å’Â¸Ã¡â€¹ÂµÃ¡â€°â€¹Ã¡Ë†Â! Ã¢Å“â€¦');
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

        return back()->with('success', 'Ã¡â€¹Â¨Ã¡Ââ€¢Ã¡Ë†Â®Ã¡Ââ€¹Ã¡â€¹Â­Ã¡Ë†Â Ã¡ÂÅ½Ã¡â€°Â¶ Ã¡â€°Â Ã¡â€°Â°Ã¡Ë†Â³Ã¡Å Â« Ã¡Ë†ÂÃ¡Å â€Ã¡â€°Â³ Ã¡â€°Â°Ã¡â€°â‚¬Ã¡â€¹Â­Ã¡Ë†Â¯Ã¡Ë†Â! Ã¢Å“â€¦');
    }
}
