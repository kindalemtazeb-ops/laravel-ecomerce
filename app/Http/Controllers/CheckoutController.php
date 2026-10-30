<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    public function index()
    {
        $cart = session()->get('cart', []);
        $total = 0;
        foreach($cart as $details) {
            $total += $details['price'] * $details['quantity'];
        }

        return view('checkout.index', compact('cart', 'total'));
    }

    public function store(Request $request)
    {
        // 1. ፎርሙ ላይ ያሉትን ኢንፑቶች ማረጋገጥ
        $request->validate([
            'shipping_address' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'payment_method' => 'required|in:chapa,telebirr', // የክፍያ አማራጩን መቀበል
        ]);

        $cart = session()->get('cart', []);
        if(empty($cart)) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty!');
        }

        $totalAmount = 0;
        foreach($cart as $details) {
            $totalAmount += $details['price'] * $details['quantity'];
        }

        $user = Auth::user();

        // 2. ኦርደሩን በዳታቤዝ ውስጥ ማስቀመጥ
        DB::beginTransaction();
        try {
            $order = Order::create([
                'user_id' => $user->id,
                'total_price' => $totalAmount,
                'status' => 'pending',
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $request->phone,
                'shipping_address' => $request->shipping_address,
                'payment_method' => $request->payment_method,
            ]);

            foreach($cart as $id => $details) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $id,
                    'quantity' => $details['quantity'],
                    'price' => $details['price'],
                ]);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Something went wrong: ' . $e->getMessage());
        }

        // 3. እንደመረጠው የክፍያ አማራጭ መክፈት (Chapa ወይስ Telebirr)
        if ($request->payment_method === 'telebirr') {
            return $this->processTelebirrPayment($order, $totalAmount);
        }

        // Chapa API ማነጋገር
        return $this->processChapaPayment($order, $totalAmount, $user);
    }

    protected function processChapaPayment($order, $totalAmount, $user)
    {
        $tx_ref = 'CHEAP--' . uniqid();
        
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

        if (!$response->successful()) {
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
        // የካርት ክፍለ ጊዜውን ባዶ ማድረግ
        session()->forget('cart');

        // ለጊዜው በቴሌብር በኩል ትዕዛዙ ሲመዘገብ ወደ Success ገጽ ወይም Orders ገጽ መውሰድ
        $order->update(['transaction_id' => 'TELE-' . uniqid()]);

        return redirect()->route('orders.index')->with('success', 'Order successfully placed using Telebirr! Please complete your transfer.');
    }

    public function success($orderId)
    {
        $order = Order::findOrFail($orderId);
        $order->update(['status' => 'paid']);

        return redirect()->route('orders.index')->with('success', 'Payment completed successfully!');
    }
}