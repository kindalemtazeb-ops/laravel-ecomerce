<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    public function index()
    {
        // የገብውን ተጠቃሚ ትዕዛዞች ብቻ ከነእቃዎቻቸው ማምጣት
        $orders = Order::where('user_id', Auth::id())->with('items.product')->latest()->get();

        return view('orders.index', compact('orders'));
    }
}
