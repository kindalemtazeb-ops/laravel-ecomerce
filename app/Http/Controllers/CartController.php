<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class CartController extends Controller
{
    public function index(): InertiaResponse
    {
        $cart = session('cart', []);
        $productIds = collect($cart)
            ->map(static fn (mixed $details, int|string $key): int => is_array($details) && isset($details['product_id'])
                ? (int) $details['product_id']
                : (int) Str::before((string) $key, '::'))
            ->filter(static fn (int $productId): bool => $productId > 0)
            ->unique()
            ->values()
            ->all();

        $cartProducts = Product::query()
            ->select(['id', 'name', 'price', 'stock', 'status', 'image', 'sizes'])
            ->whereKey($productIds)
            ->get()
            ->keyBy('id');

        $items = collect($cart)->map(function (mixed $details, int|string $id) use ($cartProducts): array {
            $productId = is_array($details) && isset($details['product_id'])
                ? (int) $details['product_id']
                : (int) Str::before((string) $id, '::');
            $product = $cartProducts->get($productId);
            $quantity = is_array($details)
                ? filter_var($details['quantity'] ?? null, FILTER_VALIDATE_INT)
                : false;
            $quantity = $quantity === false ? 0 : $quantity;
            $size = is_array($details) && is_string($details['size'] ?? null) && trim($details['size']) !== ''
                ? trim($details['size'])
                : null;
            $isAvailable = $product
                && $product->status === 'approved'
                && $quantity > 0
                && $quantity <= $product->stock;
            $unitPrice = $product ? (float) $product->price : 0;

            return [
                'id' => (string) $id,
                'productId' => $productId,
                'size' => $size,
                'name' => $product?->name
                    ?? (is_array($details) && is_string($details['name'] ?? null)
                        ? $details['name']
                        : __('Item no longer available')),
                'image' => $product?->imageUrl() ?? asset('images/products/electronics.jpg'),
                'quantity' => $quantity,
                'stock' => $product?->stock ?? 0,
                'unitPrice' => $unitPrice,
                'lineTotal' => $isAvailable ? $unitPrice * $quantity : 0,
                'isAvailable' => $isAvailable,
                'canUpdate' => $product?->status === 'approved' && $product->stock > 0,
                'updateUrl' => route('cart.update', ['id' => (string) $id]),
                'removeUrl' => route('cart.remove', ['id' => (string) $id]),
            ];
        })->values();
        $subtotal = $items->sum('lineTotal');
        $cartIsAvailable = $items->isNotEmpty()
            && $items->every(static fn (array $item): bool => $item['isAvailable']);

        return Inertia::render('Cart', [
            'items' => $items->all(),
            'subtotal' => $subtotal,
            'shipping' => 0,
            'total' => $subtotal,
            'cartIsAvailable' => $cartIsAvailable,
            'shopUrl' => route('products.index'),
            'checkoutUrl' => route('checkout.index'),
            'labels' => [
                'pageTitle' => __('Your shopping cart'),
                'continueShopping' => __('Continue shopping'),
                'emptyCart' => __('Your cart is empty'),
                'emptyDescription' => __("You haven't added any products to your cart yet."),
                'startShopping' => __('Start shopping'),
                'item' => __('Product item'),
                'price' => __('Price'),
                'quantity' => __('Quantity'),
                'size' => __('Size'),
                'stock' => __('In stock'),
                'unavailable' => __('This product is no longer available.'),
                'remove' => __('Remove item'),
                'subtotal' => __('Subtotal'),
                'shipping' => __('Shipping'),
                'free' => __('Free'),
                'total' => __('Total'),
                'proceedToCheckout' => __('Proceed to checkout'),
                'unavailableItems' => __('Please update or remove unavailable items before checkout.'),
                'secureCheckout' => __('Secure checkout with local payment options'),
                'cartUpdated' => __('Cart updated.'),
                'productRemoved' => __('Product removed from cart.'),
            ],
        ]);
    }

    public function add(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $product = Product::query()
            ->select(['id', 'name', 'price', 'stock', 'status', 'image', 'sizes'])
            ->findOrFail($id);
        abort_unless($product->status === 'approved', 404);

        $availableSizes = $product->normalizedSizes();
        $sizeRules = $availableSizes !== []
            ? ['required', 'string', Rule::in($availableSizes)]
            : ['nullable', 'string', 'max:40'];

        $validated = $request->validate([
            'quantity' => ['sometimes', 'required', 'integer', 'min:1'],
            'size' => $sizeRules,
        ], [
            'quantity.required' => __('Enter a valid quantity.'),
            'quantity.integer' => __('Enter a valid quantity.'),
            'quantity.min' => __('Enter a valid quantity.'),
            'size.required' => __('Please select a size before adding to cart.'),
            'size.in' => __('Please select a valid size.'),
        ]);
        $requestedQuantity = (int) ($validated['quantity'] ?? 1);
        $selectedSize = isset($validated['size']) && trim((string) $validated['size']) !== ''
            ? trim((string) $validated['size'])
            : null;
        $cartKey = $selectedSize !== null ? "{$id}::{$selectedSize}" : (string) $id;
        $cart = session('cart', []);
        $currentQuantity = (int) ($cart[$cartKey]['quantity'] ?? 0);
        $totalProductQuantity = $this->totalProductQuantityInCart($cart, $id);

        if ($product->stock < $totalProductQuantity + $requestedQuantity) {
            $message = __('Only :count available in stock.', ['count' => $product->stock]);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'errors' => ['quantity' => [$message]],
                ], 422);
            }

            return back()->withErrors([
                'quantity' => $message,
            ]);
        }

        $cart[$cartKey] = [
            'product_id' => $product->id,
            'size' => $selectedSize,
            'name' => $product->name,
            'quantity' => $currentQuantity + $requestedQuantity,
            'price' => $product->price,
            'image' => $product->image,
        ];

        session()->put('cart', $cart);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('Product added to cart.'),
                'cartCount' => $this->cartCountFromSession($cart),
                'item' => [
                    'id' => $cartKey,
                    'productId' => $product->id,
                    'size' => $selectedSize,
                    'quantity' => $cart[$cartKey]['quantity'],
                ],
            ]);
        }

        return back()->with('success', __('Product added to cart.'));
    }

    public function update(Request $request, string $id): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __('This product is no longer available.'),
                ], 404);
            }

            return back()->with('error', __('This product is no longer available.'));
        }

        $entry = $cart[$id];
        $productId = is_array($entry) && isset($entry['product_id'])
            ? (int) $entry['product_id']
            : (int) Str::before($id, '::');
        $product = Product::query()
            ->select(['id', 'name', 'price', 'stock', 'status', 'image'])
            ->find($productId);

        if (! $product || $product->status !== 'approved') {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __('This product is no longer available.'),
                ], 404);
            }

            return back()->with('error', __('This product is no longer available.'));
        }

        $otherSizesQuantity = $this->totalProductQuantityInCart($cart, $productId, $id);
        if ((int) $validated['quantity'] + $otherSizesQuantity > $product->stock) {
            $message = __('Only :count available in stock.', ['count' => $product->stock]);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'errors' => ['quantity' => [$message]],
                ], 422);
            }

            return back()->withErrors([
                'quantity' => $message,
            ]);
        }

        $cart[$id] = [
            'product_id' => $product->id,
            'size' => is_array($entry) ? ($entry['size'] ?? null) : null,
            'name' => $product->name,
            'quantity' => (int) $validated['quantity'],
            'price' => $product->price,
            'image' => $product->image,
        ];
        session()->put('cart', $cart);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('Cart updated.'),
                'quantity' => (int) $validated['quantity'],
                'cartCount' => $this->cartCountFromSession($cart),
            ]);
        }

        return back()->with('success', __('Cart updated.'));
    }

    public function remove(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $cart = session('cart', []);
        unset($cart[$id]);

        if ($cart === []) {
            session()->forget('cart');
        } else {
            session()->put('cart', $cart);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('Product removed from cart.'),
                'cartCount' => $this->cartCountFromSession($cart),
            ]);
        }

        return back()->with('success', __('Product removed from cart.'));
    }

    private function cartCountFromSession(array $cart): int
    {
        $total = 0;

        foreach ($cart as $item) {
            if (! is_array($item)) {
                continue;
            }

            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);

            if ($quantity !== false && $quantity > 0) {
                $total += $quantity;
            }
        }

        return $total;
    }

    private function totalProductQuantityInCart(array $cart, int $productId, ?string $exceptKey = null): int
    {
        $total = 0;

        foreach ($cart as $key => $details) {
            if ($exceptKey !== null && (string) $key === $exceptKey) {
                continue;
            }

            $itemProductId = is_array($details) && isset($details['product_id'])
                ? (int) $details['product_id']
                : (int) Str::before((string) $key, '::');

            if ($itemProductId === $productId && is_array($details)) {
                $total += max(0, (int) ($details['quantity'] ?? 0));
            }
        }

        return $total;
    }
}
