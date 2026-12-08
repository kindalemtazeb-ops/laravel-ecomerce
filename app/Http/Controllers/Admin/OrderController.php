<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\OrderStatusNotification;
use App\Models\Order;
use App\Services\OrderTrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'tracking_number' => ['nullable', 'string', 'max:14'],
        ]);

        $orders = Order::query()
            ->with(['user', 'items.product', 'trackingEvents'])
            ->when(
                filled($validated['tracking_number'] ?? null),
                static fn ($query) => $query->where('tracking_number', 'like', '%'.$validated['tracking_number'].'%'),
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'deliveryStatuses' => OrderTrackingService::STATUSES,
        ]);
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $order = Order::query()->findOrFail($id);

        $request->validate([
            'status' => 'required|string|in:Pending,Paid,Completed,Cancelled',
        ]);

        $order->update([
            'status' => $request->status,
        ]);

        if ($order->user && $order->user->email) {
            Mail::to($order->user->email)->send(new OrderStatusNotification($order));
        }

        return back()->with('success', __('The order payment status was updated.'));
    }

    public function updateTracking(
        Request $request,
        Order $order,
        OrderTrackingService $trackingService,
    ): RedirectResponse {
        $validated = $request->validate([
            'delivery_status' => ['required', 'string', Rule::in(OrderTrackingService::STATUSES)],
            'location' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $trackingService->recordUpdate(
            $order,
            $validated['delivery_status'],
            $validated['location'],
            $validated['description'] ?? null,
            $request->user(),
        );

        return back()->with('success', __('Tracking update saved.'));
    }
}
