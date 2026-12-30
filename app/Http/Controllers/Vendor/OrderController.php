<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Vendor;
use App\Services\OrderTrackingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class OrderController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $vendor = Vendor::query()->where('user_id', $request->user()->id)->firstOrFail();
        $orders = Order::query()
            ->whereHas('items.product', static fn (Builder $query) => $query->where('vendor_id', $vendor->id))
            ->with([
                'user:id,name,email',
                'items' => static fn (HasMany $query) => $query->whereHas(
                    'product',
                    static fn (Builder $productQuery) => $productQuery->where('vendor_id', $vendor->id),
                ),
                'items.product:id,vendor_id,name,slug,stock',
                'items.product.vendor:id,shop_name',
                'trackingEvents' => static fn (HasMany $query) => $query->oldest('created_at')->oldest('id'),
            ])
            ->latest()
            ->paginate(15)
            ->through(static fn (Order $order): array => [
                'id' => $order->id,
                'customer' => $order->recipient_name ?: ($order->user?->name ?? $order->user?->email ?? __('Guest')),
                'email' => $order->user?->email,
                'trackingNumber' => $order->tracking_number,
                'createdAt' => $order->created_at->locale(app()->getLocale())->translatedFormat('M d, Y · H:i'),
                'status' => ucfirst(strtolower($order->status)),
                'paymentMethod' => $order->paymentMethodLabel(),
                'paymentScreenshotUrl' => $order->paymentScreenshotUrl(),
                'paymentVerificationState' => $order->paymentVerificationState(),
                'paymentVerificationLabel' => $order->paymentVerificationLabel(),
                'paymentRejectionReason' => $order->payment_rejection_reason,
                'deliveryStatus' => $order->delivery_status,
                'currentLocation' => $order->current_location,
                'carrierName' => $order->carrier_name,
                'carrierTrackingCode' => $order->carrier_tracking_code,
                'shippingAddress' => $order->shipping_address,
                'phone' => $order->phone,
                'trackingUrl' => route('track-order.index', ['tracking_number' => $order->tracking_number]),
                'updateUrl' => route('vendor.orders.tracking.update', $order->id),
                'items' => $order->items->map(static fn ($item): array => [
                    'id' => $item->id,
                    'productId' => $item->product_id,
                    'sku' => $item->product?->slug ?: ($item->product_id ? 'HC-'.$item->product_id : '—'),
                    'name' => $item->product?->name ?? __('Item no longer available'),
                    'quantity' => $item->quantity,
                    'size' => $item->size,
                    'price' => (float) $item->price,
                    'lineSubtotal' => round((float) $item->price * (int) $item->quantity, 2),
                    'stock' => $item->product?->stock,
                    'stockLabel' => match (true) {
                        $item->product === null => __('Unavailable'),
                        $item->product->stock <= 0 => __('Out of stock'),
                        $item->product->stock <= 5 => __('Low stock (:count)', ['count' => $item->product->stock]),
                        default => __('In stock (:count)', ['count' => $item->product->stock]),
                    },
                    'stockState' => match (true) {
                        $item->product === null || $item->product->stock <= 0 => 'out',
                        $item->product->stock <= 5 => 'low',
                        default => 'ok',
                    },
                    'vendorId' => $item->product?->vendor_id,
                    ...$order->itemSourceDetails($item),
                ])->all(),
                'events' => $order->trackingEvents->map(static fn ($event): array => [
                    'id' => $event->id,
                    'status' => __($event->status),
                    'location' => $event->location,
                    'description' => $event->description,
                    'createdAt' => $event->created_at->locale(app()->getLocale())->translatedFormat('M d, Y · H:i'),
                ])->all(),
            ]);

        return Inertia::render('Vendor/Orders', [
            'orders' => $orders,
            'deliveryStatuses' => OrderTrackingService::STATUSES,
            'labels' => [
                'pageTitle' => __('Manage orders'),
                'intro' => __('Update shipment status and location for orders containing your products.'),
                'order' => __('Order'),
                'customer' => __('Customer'),
                'buyerDetails' => __('Buyer details'),
                'email' => __('Email'),
                'placed' => __('Placed'),
                'tracking' => __('Tracking number'),
                'deliveryStatus' => __('Delivery status'),
                'currentLocation' => __('Current location'),
                'items' => __('Your items in this order'),
                'quantity' => __('Quantity'),
                'address' => __('Delivery address'),
                'phone' => __('Phone'),
                'paymentMethod' => __('Payment method'),
                'paymentScreenshot' => __('Payment screenshot'),
                'viewScreenshot' => __('View full screenshot'),
                'trackingLink' => __('View public tracking page'),
                'updateStatus' => __('Update shipment tracking'),
                'note' => __('Update note'),
                'save' => __('Save tracking update'),
                'history' => __('Tracking history'),
                'empty' => __('No orders for your products yet'),
                'dashboard' => __('Dashboard'),
            ],
        ]);
    }

    public function updateTracking(
        Request $request,
        Order $order,
        OrderTrackingService $trackingService,
    ): RedirectResponse {
        $vendor = Vendor::query()->where('user_id', $request->user()->id)->firstOrFail();
        abort_unless(
            $order->items()->whereHas(
                'product',
                static fn (Builder $query) => $query->where('vendor_id', $vendor->id),
            )->exists(),
            404,
        );

        $validated = $request->validate([
            'delivery_status' => ['required', 'string', Rule::in(OrderTrackingService::STATUSES)],
            'location' => ['required', 'string', 'max:255'],
            'carrier_name' => ['nullable', 'string', 'max:120'],
            'carrier_tracking_code' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $trackingService->recordUpdate(
            $order,
            $validated['delivery_status'],
            $validated['location'],
            $validated['description'] ?? null,
            $request->user(),
            $validated['carrier_name'] ?? null,
            $validated['carrier_tracking_code'] ?? null,
        );

        return redirect()->route('vendor.orders.index')->with('success', __('Tracking update saved.'));
    }
}
