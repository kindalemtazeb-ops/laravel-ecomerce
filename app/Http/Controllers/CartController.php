<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    // የ Cart ገጽን ማሳየት
    public function index()
    {
        $cart = session()->get('cart', []);
        return view('cart.index', compact('cart'));
    }

    // ምርት ወደ Cart መጨመር
   public function add($id)
{
    $product = Product::findOrFail($id);
    
    $cart = session()->get('cart', []);

    // ምርቱ ከዚህ በፊት ካርት ውስጥ ካለ Quanty መጨመር
    if(isset($cart[$id])) {
        $cart[$id]['quantity']++;
    } else {
        // ከሌለ አዲስ ማስገባት
        $cart[$id] = [
            "name" => $product->name,
            "quantity" => 1,
            "price" => $product->price,
            "image" => $product->image
        ];
    }
  
    session()->put('cart', $cart);

    return redirect()->back()->with('success', 'Product added to cart successfully!');
}
    // ከ Cart ማጥፋት
    public function remove(Request $request)
    {
        if ($request->id) {
            $cart = session()->get('cart');
            if (isset($cart[$request->id])) {
                unset($cart[$request->id]);
                session()->put('cart', $cart);
            }
        }
        return redirect()->back()->with('success', 'Product removed successfully!');
    }
}