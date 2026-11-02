<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;

class CartController extends Controller
{
    // 1. የካርት ገጹን ማሳያ
    public function index()
    {
        $cart = session()->get('cart', []);
        return view('cart.index', compact('cart'));
    }

    // 2. ዕቃ ወደ ካርት መጨመሪያ
    public function add(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $cart = session()->get('cart', []);

        // ዕቃው አስቀድሞ ካርቱ ውስጥ ካለ ብዛቱን (Quantity) በ 1 መጨመር
        if(isset($cart[$id])) {
            $cart[$id]['quantity']++;
        } else {
            // አዲስ ዕቃ ወደ ካርት መጨመር
            $cart[$id] = [
                "name" => $product->name,
                "quantity" => 1,
                "price" => $product->price,
                "image" => $product->image
            ];
        }

        session()->put('cart', $cart);
        return redirect()->back()->with('success', 'The item was added into the cart');
    }

    // 3. የዕቃ ብዛት ማስተካከያ (Update Quantity) - በትክክል እንዲያስተካክል ተደርጓል
    public function update(Request $request, $id)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1'
        ]);

        $cart = session()->get('cart', []);

        if(isset($cart[$id])) {
            $cart[$id]['quantity'] = $request->quantity;
            session()->put('cart', $cart);
        }

        return redirect()->back()->with('success', 'Cart updated successfully');
    }

    // 4. ዕቃ ከካርት ማጥፊያ (Remove) - ከ Route ጋር እንዲስማማ በ URL parameter ($id) ተስተካክሏል
    public function remove($id)
    {
        if($id) {
            $cart = session()->get('cart', []);
            if(isset($cart[$id])) {
                unset($cart[$id]);
                session()->put('cart', $cart);
            }
        }

        return redirect()->back()->with('success', 'Product removed successfully');
    }
}