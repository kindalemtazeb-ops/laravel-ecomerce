<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;

class OrderController extends Controller
{
    // ሁሉንም ትዕዛዞች ማሳየት
    public function index()
    {
        $orders = Order::with('user', 'items')->latest()->get();
        return view('admin.orders.index', compact('orders'));
    }

    // የትዕዛዝ Status መቀየር (Pending -> Completed)
    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:pending,processing,completed,cancelled'
        ]);

        $order->update([
            'status' => $request->status
        ]);

        return redirect()->back()->with('success', 'Order status updated successfully!');
    }
}