<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\OrderStatusNotification;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class OrderController extends Controller
{
    // ሁሉንም ትዕዛዞች በአድሚን ገጽ ማሳያ
    public function index()
    {
        $orders = Order::with('items')->latest()->get();

        return view('admin.orders.index', compact('orders'));
    }

    // የትዕዛዙን ሁኔታ (Status) ማስተካከያ እና ማሳወቂያ መላኪያ
    public function updateStatus(Request $request, $id)
    {
        $order = Order::findOrFail($id);

        $request->validate([
            'status' => 'required|string|in:Pending,Paid,Completed,Cancelled',
        ]);

        $order->update([
            'status' => $request->status,
        ]);

        // 📩 ለደንበኛው በኢሜይል የማሳወቂያ መልእክት መላክ
        if ($order->user && $order->user->email) {
            Mail::to($order->user->email)->send(new OrderStatusNotification($order));
        }

        return back()->with('success', 'የትዕዛዙ ሁኔታ በተሳካ ሁኔታ ተዘምኗል እና ለደንበኛው ማሳወቂያ ተልኳል!');
    }
}
