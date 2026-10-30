<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    // ሁሉንም ትዕዛዞች በአድሚን ገጽ ማሳያ
    public function index()
    {
        $orders = Order::with('items')->latest()->get();
        return view('admin.orders.index', compact('orders'));
    }

    // የትዕዛዙን ሁኔታ (Status) ማስተካከያ
    public function updateStatus(Request $request, $id)
    {
        $order = Order::findOrFail($id);
        
        $request->validate([
            'status' => 'required|string|in:Pending,Paid,Completed,Cancelled'
        ]);

        $order->update([
            'status' => $request->status
        ]);

        return back()->with('success', 'የትዕዛዙ ሁኔታ በተሳካ ሁኔታ ተዘምኗል!');
    }
}