<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class OrderController extends Controller
{
    public function index(): InertiaResponse
    {
        $manualPaymentMethods = array_filter(
            config('payments.manual_methods', []),
            static fn (array $method): bool => $method['enabled'],
        );
        $orders = Order::query()
            ->where('user_id', Auth::id())
            ->with([
                'items.product:id,vendor_id,name',
                'items.product.vendor:id,shop_name',
                'trackingEvents' => static fn (HasMany $query) => $query->oldest('created_at')->oldest('id'),
            ])
            ->latest()
            ->get()
            ->map(static function (Order $order) use ($manualPaymentMethods): array {
                return [
                    'id' => $order->id,
                    'status' => ucfirst(strtolower($order->status)),
                    'createdAt' => $order->created_at->locale(app()->getLocale())->translatedFormat('M d, Y · H:i'),
                    'trackingNumber' => $order->tracking_number,
                    'deliveryStatus' => __($order->delivery_status),
                    'currentLocation' => $order->current_location,
                    'trackingUrl' => route('track-order.index', ['tracking_number' => $order->tracking_number]),
                    'shippingAddress' => $order->shipping_address,
                    'phone' => $order->phone,
                    'paymentMethod' => $order->payment_method,
                    'paymentMethodLabel' => match ($order->payment_method) {
                        'cbe_birr' => __('CBE Birr'),
                        'bank_transfer' => __('Bank transfer'),
                        'telebirr' => 'Telebirr',
                        'chapa' => 'Chapa',
                        'cash_on_delivery' => __('Cash on delivery'),
                        default => $order->payment_method,
                    },
                    'paymentDetails' => $manualPaymentMethods[$order->payment_method] ?? null,
                    'paymentVerificationState' => $order->paymentVerificationState(),
                    'paymentVerificationLabel' => $order->paymentVerificationLabel(),
                    'total' => (float) $order->total_price,
                    'items' => $order->items->map(static fn ($item): array => [
                        'id' => $item->id,
                        'name' => $item->product?->name ?? __('Item no longer available'),
                        'quantity' => $item->quantity,
                        'unitPrice' => (float) $item->price,
                        'lineTotal' => (float) $item->price * $item->quantity,
                        ...$order->itemSourceDetails($item),
                    ])->all(),
                    'events' => $order->trackingEvents->map(static fn ($event): array => [
                        'id' => $event->id,
                        'status' => __($event->status),
                        'location' => $event->location,
                        'createdAt' => $event->created_at->locale(app()->getLocale())->translatedFormat('M d, Y · H:i'),
                    ])->all(),
                ];
            });

        return Inertia::render('Customer/Orders', [
            'orders' => $orders->all(),
            'shopUrl' => route('products.index'),
            'labels' => [
                'pageTitle' => __('My order history'),
                'intro' => __('Track the status and details of your orders in real time.'),
                'order' => __('Order'),
                'placed' => __('Placed'),
                'trackOrder' => __('Track order'),
                'deliveryStatus' => __('Delivery status'),
                'currentLocation' => __('Current location'),
                'shippingAddress' => __('Shipping address'),
                'phone' => __('Phone number'),
                'paymentMethod' => __('Payment method'),
                'paymentAwaiting' => __('Payment awaiting confirmation'),
                'sendPayment' => __('Send the payment to the account below:'),
                'bank' => __('Bank:'),
                'accountName' => __('Account name:'),
                'accountNumber' => __('Account number:'),
                'paymentReference' => __('Use order #:id as the payment reference.'),
                'adminConfirmation' => __('An administrator will confirm the payment after checking the transfer.'),
                'items' => __('Order items'),
                'quantity' => __('Quantity'),
                'total' => __('Total amount'),
                'emptyTitle' => __('No orders yet'),
                'emptyDescription' => __("You haven't placed any orders yet."),
                'startShopping' => __('Start shopping'),
            ],
        ]);
    }
}
