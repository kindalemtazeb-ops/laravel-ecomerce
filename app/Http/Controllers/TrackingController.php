<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function index(Request $request): View
    {
        $order = null;
        $trackingNumber = null;

        if ($request->query('tracking_number') !== null) {
            $validated = $request->validate([
                'tracking_number' => ['required', 'string', 'regex:/^HC-\d{4}-[A-Z0-9]{6}$/i'],
            ]);
            $trackingNumber = Str::upper($validated['tracking_number']);
            $order = Order::query()
                ->where('tracking_number', $trackingNumber)
                ->with([
                    'items.product',
                    'trackingEvents' => static fn ($query) => $query->oldest('created_at')->oldest('id'),
                ])
                ->first();
        }

        return view('tracking.index', compact('order', 'trackingNumber'));
    }
}
