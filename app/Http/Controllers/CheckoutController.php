<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function index()
    {
        $cart = session()->get('cart', []);
        $total = 0;
        $manualPaymentMethods = $this->configuredManualPaymentMethods();

        foreach ($cart as $details) {
            $total += ($details['price'] * $details['quantity']);
        }

        return view('checkout.index', compact('cart', 'total', 'manualPaymentMethods'));
    }

    public function store(Request $request)
    {
        $manualPaymentMethods = $this->configuredManualPaymentMethods();
        $validated = $request->validate([
            'shipping_address' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'payment_method' => [
                'required',
                Rule::in(array_merge(['chapa', 'telebirr'], array_keys($manualPaymentMethods))),
            ],
        ]);

        $cart = session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty!');
        }

        $user = Auth::user();

        DB::beginTransaction();
        try {
            $totalAmount = 0;

            // 1. በመጀመሪያ የሁሉንም እቃዎች ክምችት (Stock) ማረጋገጥ እና ድምር ማስላት
            foreach ($cart as $id => $details) {
                $qty = (int) ($details['quantity'] ?? 1);
                if ($qty < 1) {
                    DB::rollBack();

                    return back()->with('error', 'የእቃ ብዛት ቢያንስ 1 መሆን አለበት።');
                }

                $product = Product::lockForUpdate()->find($id);
                if (! $product) {
                    DB::rollBack();

                    return back()->with('error', 'አንዱ እቃ በሲስተሙ ውስጥ አልተገኘም።');
                }

                $availableStock = (int) ($product->stock ?? 0);

                if ($availableStock <= 0) {
                    DB::rollBack();

                    return back()->with('error', "\"{$product->name}\" አሁን ክምችት ላይ የለም (Out of stock)።");
                }

                if ($qty > $availableStock) {
                    DB::rollBack();

                    return back()->with('error', "ለ \"{$product->name}\" በክምችት ያለው ብዛት {$availableStock} ብቻ ነው። ከ {$availableStock} በላይ ማዘዝ አይቻልም።");
                }

                $totalAmount += ((float) $product->price) * $qty;
            }

            // 2. ኦርደሩን መፍጠር
            $order = Order::create([
                'user_id' => $user->id,
                'total_price' => $totalAmount,
                'status' => 'pending',
                'phone' => $validated['phone'],
                'shipping_address' => $validated['shipping_address'],
                'payment_method' => $validated['payment_method'],
            ]);

            // 3. OrderItem ማስቀመጥ እና Stock መቀነስ (10 ቢገዛ ወደ 0 ይወርዳል)
            foreach ($cart as $id => $details) {
                $qty = (int) ($details['quantity'] ?? 1);
                $product = Product::lockForUpdate()->findOrFail($id);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'price' => $product->price,
                ]);

                $product->decrement('stock', $qty);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->with('error', 'Something went wrong: '.$e->getMessage());
        }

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

    protected function processChapaPayment($order, $totalAmount, $user)
    {
        $tx_ref = 'CHEAP--'.uniqid();

        $response = Http::withToken(env('CHAPA_SECRET_KEY'))->post(env('CHAPA_URL'), [
            'amount' => $totalAmount,
            'currency' => 'ETB',
            'email' => $user->email,
            'first_name' => $user->name,
            'last_name' => 'Customer',
            'tx_ref' => $tx_ref,
            'callback_url' => route('payment.success', $order->id),
            'return_url' => route('payment.success', $order->id),
        ]);

        $result = $response->json();

        if (! $response->successful()) {
            dd($result);
        }

        if (isset($result['data']['checkout_url'])) {
            session()->forget('cart');

            return redirect($result['data']['checkout_url']);
        }

        return back()->with('error', 'Could not initialize payment with Chapa. Please try again.');
    }

    protected function processTelebirrPayment($order, $totalAmount)
    {
        session()->forget('cart');

        $order->update(['transaction_id' => 'TELE-'.uniqid()]);

        return redirect()->route('orders.index')->with('success', 'Order successfully placed using Telebirr! Please complete your transfer.');
    }

    public function success($orderId)
    {
        $order = Order::findOrFail($orderId);
        $order->update(['status' => 'paid']);

        return redirect()->route('orders.index')->with('success', 'Payment completed successfully!');
    }
}
