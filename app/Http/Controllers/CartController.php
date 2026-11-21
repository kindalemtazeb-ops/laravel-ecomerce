<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    private function availableStock(Product $product): int
    {
        return (int) ($product->stock ?? $product->quantity ?? 0);
    }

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
        $maxStock = $this->availableStock($product);

        if ($maxStock <= 0) {
            return redirect()->back()->with('error', 'ይህ እቃ አሁን ክምችት ላይ የለም (Out of stock)።');
        }

        $cart = session()->get('cart', []);
        $currentQty = isset($cart[$id]) ? (int) $cart[$id]['quantity'] : 0;
        $requestedAdd = max(1, (int) $request->input('quantity', 1));
        $newQty = $currentQty + $requestedAdd;

        if ($newQty > $maxStock) {
            return redirect()->back()->with(
                'error',
                "በክምችት ያለው ብዛት {$maxStock} ብቻ ነው። ከ {$maxStock} በላይ ማዘዝ አይቻልም።"
            );
        }

        $cart[$id] = [
            'name' => $product->name,
            'quantity' => $newQty,
            'price' => $product->price,
            'image' => $product->image,
        ];

        session()->put('cart', $cart);

        return redirect()->back()->with('success', 'The item was added into the cart');
    }

    // 3. የካርት ብዛት ማዘመኛ (Update)
    public function update(Request $request, $id)
    {
        $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $product = Product::findOrFail($id);
        $maxStock = $this->availableStock($product);

        if ($maxStock <= 0) {
            return back()->with('error', 'ይህ እቃ አሁን ክምችት ላይ የለም (Out of stock)።');
        }

        if ((int) $request->quantity > $maxStock) {
            return back()->with(
                'error',
                "በክምችት ያለው ብዛት {$maxStock} ብቻ ነው። ከ {$maxStock} በላይ ማዘዝ አይቻልም።"
            );
        }

        $cart = session()->get('cart', []);
        if (isset($cart[$id])) {
            $cart[$id]['quantity'] = (int) $request->quantity;
            $cart[$id]['price'] = $product->price;
            session()->put('cart', $cart);
        }

        return back()->with('success', 'የእቃ ብዛት በትክክል ተዘምኗል።');
    }

    // 4. ዕቃ ከካርት ማጥፊያ (Remove)
    public function remove($id)
    {
        if ($id) {
            $cart = session()->get('cart', []);
            if (isset($cart[$id])) {
                unset($cart[$id]);
                session()->put('cart', $cart);
            }
        }

        return redirect()->back()->with('success', 'Product removed successfully');
    }
}