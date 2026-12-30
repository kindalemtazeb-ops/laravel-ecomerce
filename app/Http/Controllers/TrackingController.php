<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderTrackingEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class TrackingController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $order = null;
        $trackingNumber = null;

        if ($request->query('tracking_number') !== null) {
            $validated = $request->validate([
                'tracking_number' => ['required', 'string', 'min:3', 'max:120'],
            ]);
            $trackingNumber = Str::upper(trim((string) $validated['tracking_number']));
            $order = Order::query()
                ->where(function ($query) use ($trackingNumber): void {
                    $query->whereRaw('UPPER(tracking_number) = ?', [$trackingNumber])
                        ->orWhereRaw('UPPER(carrier_tracking_code) = ?', [$trackingNumber]);
                })
                ->with([
                    'items.product:id,vendor_id,name',
                    'items.product.vendor:id,shop_name',
                    'trackingEvents' => static fn ($query) => $query->oldest('created_at')->oldest('id'),
                ])
                ->first();
        }

        $isDelivered = $order !== null && strtolower((string) $order->delivery_status) === 'delivered';
        $deliveredAt = $isDelivered
            ? ($order->delivered_at ?? $order->updated_at)?->locale(app()->getLocale())->translatedFormat('M d, Y · H:i')
            : null;

        $orderDetails = $order ? [
            'trackingNumber' => $order->tracking_number,
            'statusKey' => $order->delivery_status,
            'status' => __($order->delivery_status),
            'currentLocation' => $order->current_location,
            'carrierName' => $order->carrier_name,
            'carrierTrackingCode' => $order->carrier_tracking_code,
            'isDelivered' => $isDelivered,
            'deliveredAt' => $deliveredAt,
            'updatedAt' => $order->updated_at->locale(app()->getLocale())->translatedFormat('M d, Y · H:i'),
            'total' => (float) $order->total_price,
            'items' => $order->items->map(static fn (OrderItem $item): array => [
                'id' => $item->id,
                'name' => $item->product?->name ?? __('Item no longer available'),
                'quantity' => $item->quantity,
                'size' => $item->size,
                'unitPrice' => (float) $item->price,
                'lineTotal' => (float) $item->price * $item->quantity,
                ...$order->itemSourceDetails($item),
            ])->all(),
            'events' => $order->trackingEvents->map(static fn (OrderTrackingEvent $event): array => [
                'id' => $event->id,
                'status' => __($event->status),
                'location' => $event->location,
                'description' => $event->description,
                'createdAt' => $event->created_at->locale(app()->getLocale())->translatedFormat('M d, Y · H:i'),
            ])->all(),
        ] : null;

        return Inertia::render('TrackOrder', [
            'trackingNumber' => $trackingNumber,
            'searchUrl' => route('track-order.index'),
            'order' => $orderDetails,
            'labels' => [
                'pageTitle' => __('Track your order'),
                'eyebrow' => __('HabeshaCart delivery updates'),
                'intro' => __('Enter the tracking number from your order confirmation to see its latest delivery status.'),
                'trackingNumber' => __('Tracking number'),
                'trackOrder' => __('Track order'),
                'notFound' => __('No order was found for tracking number :number.', ['number' => ':number']),
                'currentLocation' => __('Current location'),
                'lastUpdated' => __('Last updated'),
                'trackingHistory' => __('Tracking history'),
                'orderSummary' => __('Order summary'),
                'itemsInOrder' => __('Items in this order'),
                'quantity' => __('Qty'),
                'subtotal' => __('Subtotal'),
                'total' => __('Total'),
                'trackingUpdates' => __('Tracking updates will appear here.'),
                'viewOrders' => __('View your orders'),
                'allPurchases' => __('Looking for all your purchases?'),
            ],
        ]);
    }
}
