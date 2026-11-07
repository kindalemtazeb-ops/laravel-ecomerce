<?php

namespace App\Http\Controllers;

use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WishlistController extends Controller
{
    // Wishlist ገጽን ለማሳየት
    public function index()
    {
        $wishlists = Auth::user()->wishlists()->with('product')->get();

        return view('wishlist.index', compact('wishlists'));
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
