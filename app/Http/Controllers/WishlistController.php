<?php

namespace App\Http\Controllers;

use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class WishlistController extends Controller
{
    // Wishlist ገጽን ለማሳየት
    public function index(): InertiaResponse
    {
        $items = Auth::user()->wishlists()
            ->whereHas('product')
            ->with('product')
            ->latest()
            ->get()
            ->map(static fn (Wishlist $wishlist): array => [
                'id' => $wishlist->id,
                'name' => $wishlist->product->name,
                'slug' => $wishlist->product->slug,
                'price' => (float) $wishlist->product->price,
                'image' => $wishlist->product->imageUrl(),
                'productUrl' => route('product.show', ['product' => $wishlist->product->slug]),
                'addToCartUrl' => route('cart.add', $wishlist->product->id),
                'removeUrl' => route('wishlist.toggle', $wishlist->product->id),
            ]);

        return Inertia::render('Customer/Wishlist', [
            'items' => $items->all(),
            'shopUrl' => route('products.index'),
            'labels' => [
                'pageTitle' => __('My wishlist'),
                'empty' => __('Your wishlist is empty.'),
                'browseProducts' => __('Browse products'),
                'addToCart' => __('Add to cart'),
                'remove' => __('Remove from wishlist'),
                'added' => __('Product added to cart.'),
            ],
        ]);
    }

    // Wishlist ውስጥ ለመጨመር ወይም ለማጥፋት
    public function toggle(Request $request, $productId)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $userId = Auth::id();

        $wishlist = Wishlist::where('user_id', $userId)->where('product_id', $productId)->first();

        if ($wishlist) {
            $wishlist->delete();

            return back()->with('success', 'Product removed from wishlist.');
        } else {
            Wishlist::create([
                'user_id' => $userId,
                'product_id' => $productId,
            ]);

            return back()->with('success', 'Product added to wishlist!');
        }
    }
}
