<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(): View
    {
        $cart = session('cart', []);
        $cartProducts = Product::query()
            ->select(['id', 'name', 'price', 'stock', 'status', 'image'])
            ->whereKey(array_keys($cart))
            ->get()
            ->keyBy('id');
        $cartIsAvailable = $cart !== [] && $cartProducts->count() === count($cart);

        foreach ($cart as $id => $details) {
            $product = $cartProducts->get($id);
            $quantity = is_array($details)
                ? filter_var($details['quantity'] ?? null, FILTER_VALIDATE_INT)
                : false;

            if (! $product || $product->status !== 'approved' || $quantity === false || $quantity < 1 || $quantity > $product->stock) {
                $cartIsAvailable = false;
            }
        }

        return view('cart.index', compact('cart', 'cartProducts', 'cartIsAvailable'));
    }

    public function add(Request $request, int $id): RedirectResponse
    {
        $product = Product::query()
            ->select(['id', 'name', 'price', 'stock', 'status', 'image'])
            ->findOrFail($id);
        abort_unless($product->status === 'approved', 404);

        $validated = $request->validate([
            'quantity' => ['sometimes', 'required', 'integer', 'min:1'],
        ], [
            'quantity.required' => __('Enter a valid quantity.'),
            'quantity.integer' => __('Enter a valid quantity.'),
            'quantity.min' => __('Enter a valid quantity.'),
        ]);
        $requestedQuantity = (int) ($validated['quantity'] ?? 1);
        $cart = session('cart', []);
        $currentQuantity = (int) ($cart[$id]['quantity'] ?? 0);

        if ($product->stock < $currentQuantity + $requestedQuantity) {
            return back()->withErrors([
                'quantity' => __('Only :count available in stock.', ['count' => $product->stock]),
            ]);
        }

        $cart[$id] = [
            'name' => $product->name,
            'quantity' => $currentQuantity + $requestedQuantity,
            'price' => $product->price,
            'image' => $product->image,
        ];

        session()->put('cart', $cart);

        return back()->with('success', __('Product added to cart.'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ], [
            'quantity.required' => __('Enter a valid quantity.'),
            'quantity.integer' => __('Enter a valid quantity.'),
            'quantity.min' => __('Enter a valid quantity.'),
        ]);

        $cart = session('cart', []);

        if (! isset($cart[$id])) {
            return back()->with('error', __('This product is no longer available.'));
        }

        $product = Product::query()
            ->select(['id', 'name', 'price', 'stock', 'status', 'image'])
            ->find($id);

        if (! $product || $product->status !== 'approved') {
            return back()->with('error', __('This product is no longer available.'));
        }

        if ((int) $validated['quantity'] > $product->stock) {
            return back()->withErrors([
                'quantity' => __('Only :count available in stock.', ['count' => $product->stock]),
            ]);
        }

        $cart[$id] = [
            'name' => $product->name,
            'quantity' => (int) $validated['quantity'],
            'price' => $product->price,
            'image' => $product->image,
        ];
        session()->put('cart', $cart);

        return back()->with('success', __('Cart updated.'));
    }

    public function remove(int $id): RedirectResponse
    {
        $cart = session('cart', []);
        unset($cart[$id]);

        if ($cart === []) {
            session()->forget('cart');
        } else {
            session()->put('cart', $cart);
        }

        return back()->with('success', __('Product removed from cart.'));
    }
}
