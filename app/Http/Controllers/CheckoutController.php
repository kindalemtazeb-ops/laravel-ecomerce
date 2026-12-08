<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $cart = session('cart', []);

        if ($cart === []) {
            return redirect()->route('cart.index')->with('error', __('Your cart is empty'));
        }

        $cartProducts = Product::query()
            ->whereKey(array_keys($cart))
            ->get()
            ->keyBy('id');
        $total = 0;
        $cartIsAvailable = true;
        $manualPaymentMethods = $this->configuredManualPaymentMethods();

        foreach ($cart as $id => $details) {
            $product = $cartProducts->get($id);
            $quantity = is_array($details)
                ? filter_var($details['quantity'] ?? null, FILTER_VALIDATE_INT)
                : false;

            if (! $product || $product->status !== 'approved' || $quantity === false || $quantity < 1 || $quantity > $product->stock) {
                $cartIsAvailable = false;

                continue;
            }

            $total += (float) $product->price * $quantity;
        }

        return view('checkout.index', compact('cart', 'cartProducts', 'total', 'cartIsAvailable', 'manualPaymentMethods'));
    }

    public function store(Request $request): RedirectResponse
    {
        $manualPaymentMethods = $this->configuredManualPaymentMethods();
        $validated = $request->validate([
            'shipping_address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'payment_method' => [
                'required',
                Rule::in(array_merge(['chapa', 'telebirr'], array_keys($manualPaymentMethods))),
            ],
        ], [
            'shipping_address.required' => __('Enter a shipping address.'),
            'shipping_address.max' => __('The shipping address may not be greater than :max characters.'),
            'phone.required' => __('Enter a phone number.'),
            'phone.max' => __('The phone number may not be greater than :max characters.'),
            'payment_method.required' => __('Choose a payment method.'),
            'payment_method.in' => __('Choose a valid payment method.'),
        ]);

        $cart = session('cart', []);

        if ($cart === []) {
            return redirect()->route('cart.index')->with('error', __('Your cart is empty'));
        }

        $user = Auth::user();

        $order = DB::transaction(function () use ($cart, $user, $validated): Order {
            $products = [];
            $totalAmount = 0;

            foreach ($cart as $id => $details) {
                $quantity = is_array($details)
                    ? filter_var($details['quantity'] ?? null, FILTER_VALIDATE_INT)
                    : false;

                if (! is_numeric($id) || $quantity === false || $quantity < 1) {
                    throw ValidationException::withMessages([
                        'cart' => __('The cart contains an invalid item.'),
                    ]);
                }

                $product = Product::query()->lockForUpdate()->find($id);

                if (! $product || $product->status !== 'approved') {
                    throw ValidationException::withMessages([
                        'cart' => __('This product is no longer available.'),
                    ]);
                }

                if ($quantity > $product->stock) {
                    throw ValidationException::withMessages([
                        'cart' => __('Only :count available in stock for :product.', [
                            'count' => $product->stock,
                            'product' => $product->name,
                        ]),
                    ]);
                }

                $products[$id] = ['product' => $product, 'quantity' => $quantity];
                $totalAmount += (float) $product->price * $quantity;
            }

            $order = Order::create([
                'user_id' => $user->id,
                'total_price' => $totalAmount,
                'status' => 'pending',
                'phone' => $validated['phone'],
                'shipping_address' => $validated['shipping_address'],
                'payment_method' => $validated['payment_method'],
            ]);

            foreach ($products as ['product' => $product, 'quantity' => $quantity]) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'price' => $product->price,
                ]);

                $product->decrement('stock', $quantity);
            }

            return $order;
        });

        $totalAmount = (float) $order->total_price;

        if ($validated['payment_method'] === 'telebirr') {
            return $this->processTelebirrPayment($order, $totalAmount);
        }

        if (array_key_exists($validated['payment_method'], $manualPaymentMethods)) {
            return $this->processManualPayment();
        }

        return $this->processChapaPayment($order, $totalAmount, $user);
    }

    private function configuredManualPaymentMethods(): array
    {
        return array_filter(
            config('payments.manual_methods', []),
            static fn (array $method): bool => $method['enabled'],
        );
    }

    private function processManualPayment(): RedirectResponse
    {
        session()->forget('cart');

        return redirect()->route('orders.index')
            ->with('success', __('Your order was placed. Complete payment using the details shown in your orders.'));
    }

    protected function processChapaPayment(Order $order, float $totalAmount, User $user): RedirectResponse
    {
        $transactionReference = 'HC-'.uniqid();

        $response = Http::withToken(config('services.chapa.secret_key'))->post(config('services.chapa.url'), [
            'amount' => $totalAmount,
            'currency' => 'ETB',
            'email' => $user->email,
            'first_name' => $user->name,
            'last_name' => 'Customer',
            'tx_ref' => $transactionReference,
            'callback_url' => route('payment.success', $order->id),
            'return_url' => route('payment.success', $order->id),
        ]);

        $result = $response->json();

        if ($response->successful() && is_array($result) && isset($result['data']['checkout_url'])) {
            session()->forget('cart');

            return redirect($result['data']['checkout_url']);
        }

        DB::transaction(function () use ($order): void {
            $order->load('items');

            foreach ($order->items as $item) {
                $product = Product::query()->lockForUpdate()->find($item->product_id);
                $product?->increment('stock', $item->quantity);
            }

            $order->delete();
        });

        return back()->with('error', __('Could not initialize payment with Chapa. Please try again.'));
    }

    protected function processTelebirrPayment(Order $order, float $totalAmount): RedirectResponse
    {
        session()->forget('cart');

        $order->update(['transaction_id' => 'TELE-'.uniqid()]);

        return redirect()->route('orders.index')->with('success', __('Order successfully placed using Telebirr. Please complete your transfer.'));
    }

    public function success(int $orderId): RedirectResponse
    {
        $order = Order::query()
            ->where('user_id', Auth::id())
            ->findOrFail($orderId);
        $order->update(['status' => 'paid']);

        return redirect()->route('orders.index')->with('success', __('Payment completed successfully.'));
    }
}
