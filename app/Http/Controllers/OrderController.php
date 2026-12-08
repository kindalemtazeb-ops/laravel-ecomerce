<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(): View
    {
        // የገብውን ተጠቃሚ ትዕዛዞች ብቻ ከነእቃዎቻቸው ማምጣት
        $orders = Order::query()
            ->where('user_id', Auth::id())
            ->with(['items.product', 'trackingEvents'])
            ->latest()
            ->get();
        $manualPaymentMethods = array_filter(
            config('payments.manual_methods', []),
            static fn (array $method): bool => $method['enabled'],
        );

        return view('orders.index', compact('orders', 'manualPaymentMethods'));
    }
}
