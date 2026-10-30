<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckoutController extends Controller
{
    // የ Checkout ገጽን ማሳየት (Logged in የሆኑ ተጠቃሚዎች ብቻ)
    public function index()
    {
        $cart = session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('products.index')->with('error', 'Your cart is empty.');
        }
        return view('checkout.index', compact('cart'));
    }

    // ትዕዛዙን መቀበል እና ወደ Database ማስቀመጥ
    public function store(Request $request)
    {
        $request->validate([
            'shipping_address' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
        ]);

        $cart = session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('products.index')->with('error', 'Your cart is empty.');
        }

        try {
            DB::beginTransaction();

            // ጠቅላላ ዋጋ ማስላት
            $totalPrice = 0;
            foreach ($cart as $item) {
                $totalPrice += $item['price'] * $item['quantity'];
            }

            // Order መፍጠር
            $order = Order::create([
                'user_id'          => Auth::id(),
                'total_price'       => $totalPrice,
                'shipping_address' => $request->shipping_address,
                'phone'            => $request->phone,
                'status'           => 'pending'
            ]);

            // Order Items ማስገባት
            foreach ($cart as $id => $details) {
                OrderItem::create([
                    'order_id'   => $order->id,
                    'product_id' => $id,
                    'quantity'   => $details['quantity'],
                    'price'      => $details['price']
                ]);
            }

            DB::commit();

            // Cart ማጽዳት (Clear session)
            session()->forget('cart');

            return redirect()->route('products.index')->with('success', 'Order placed successfully! Thank you for shopping.');

        } catch (\Exception $e) {
            DB::rollBack();
            
            // የስህተቱን ዝርዝር በ storage/logs/laravel.log ውስጥ እንዲመዘግብ ማድረግ
            Log::error('Checkout Error: ' . $e->getMessage());

            // ትክክለኛውን የስህተት መልእክት በስክሪኑ ላይ ለማየት (ለ Debugging)
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }
}