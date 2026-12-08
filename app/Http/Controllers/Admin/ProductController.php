<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with('vendor')->latest()->get();
        $vendors = Vendor::with('user:id,email')->get();
        $users = User::all();
        $orders = Order::with(['user', 'items.product'])->latest()->get();

        return view('admin.products.index', compact('products', 'vendors', 'users', 'orders'));
    }

    public function create()
    {
        $categories = Category::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.products.create', compact('categories'));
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

    public function edit(int $id): View
    {
        $product = Product::findOrFail($id);
        $categories = Category::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.products.edit', compact('product', 'categories'));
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
