<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\OrderStatusNotification;
use App\Models\Order;
use App\Services\OrderTrackingService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class OrderController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $validated = $request->validate([
            'tracking_number' => ['nullable', 'string', 'max:14'],
        ]);

        $orders = Order::query()
            ->with([
                'user:id,name,email',
                'items.product:id,name',
                'trackingEvents' => static fn (HasMany $query) => $query->oldest('created_at')->oldest('id'),
            ])
            ->when(
                filled($validated['tracking_number'] ?? null),
                static fn ($query) => $query->where('tracking_number', 'like', '%'.$validated['tracking_number'].'%'),
            )
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(static fn (Order $order): array => [
                'id' => $order->id,
                'customer' => $order->user?->name ?? $order->user?->email ?? __('Guest'),
                'email' => $order->user?->email,
                'status' => ucfirst(strtolower($order->status)),
                'total' => (float) $order->total_price,
                'createdAt' => $order->created_at->locale(app()->getLocale())->translatedFormat('M d, Y · H:i'),
                'trackingNumber' => $order->tracking_number,
                'deliveryStatus' => $order->delivery_status,
                'currentLocation' => $order->current_location,
                'shippingAddress' => $order->shipping_address,
                'phone' => $order->phone,
                'trackingUpdateUrl' => route('admin.orders.tracking.update', $order->id),
                'statusUpdateUrl' => route('admin.orders.updateStatus', $order->id),
                'trackingUrl' => route('track-order.index', ['tracking_number' => $order->tracking_number]),
                'items' => $order->items->map(static fn ($item): array => [
                    'id' => $item->id,
                    'name' => $item->product?->name ?? __('Item no longer available'),
                    'quantity' => $item->quantity,
                    'price' => (float) $item->price,
                ])->all(),
                'events' => $order->trackingEvents->map(static fn ($event): array => [
                    'id' => $event->id,
                    'status' => __($event->status),
                    'location' => $event->location,
                    'description' => $event->description,
                    'createdAt' => $event->created_at->locale(app()->getLocale())->translatedFormat('M d, Y · H:i'),
                ])->all(),
            ]);

        return Inertia::render('Admin/Orders', [
            'orders' => $orders,
            'searchUrl' => route('admin.orders.index'),
            'deliveryStatuses' => OrderTrackingService::STATUSES,
            'search' => $validated['tracking_number'] ?? '',
            'labels' => [
                'pageTitle' => __('Manage orders'),
                'search' => __('Search tracking number'),
                'searchAction' => __('Search'),
                'clear' => __('Clear'),
                'order' => __('Order'),
                'customer' => __('Customer'),
                'placed' => __('Placed'),
                'status' => __('Payment status'),
                'total' => __('Total amount'),
                'tracking' => __('Delivery tracking'),
                'deliveryStatus' => __('Delivery status'),
                'currentLocation' => __('Current location'),
                'saveTracking' => __('Save tracking update'),
                'trackingHistory' => __('Tracking history'),
                'items' => __('Order items'),
                'shippingAddress' => __('Shipping address'),
                'phone' => __('Phone'),
                'paymentStatus' => __('Update payment status'),
                'saveStatus' => __('Save payment status'),
                'empty' => __('No orders found.'),
                'adminDashboard' => __('Admin dashboard'),
            ],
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
