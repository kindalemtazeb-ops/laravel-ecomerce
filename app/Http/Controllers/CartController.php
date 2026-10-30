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

        if(isset($cart[$id])) {
            $cart[$id]['quantity']++;
        } else {
            $cart[$id] = [
                "name" => $product->name,
                "quantity" => 1,
                "price" => $product->price,
                "image" => $product->image ?? null
            ];
        }

        session()->put('cart', $cart);

        // 👇 ይህንን መስመር መጨመር ግዴታ ነው! (እቃው እንደተጨመረ ወደ ራሱ ገጽ እንዲመልስ)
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