<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\OrderStatusNotification;
use App\Models\Order;
use App\Models\Product;
use App\Models\Vendor;
use App\Rules\ValidPhoneNumber;
use App\Services\OrderTrackingService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class OrderController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $validated = $request->validate([
            'tracking_number' => ['nullable', 'string', 'max:14'],
            'owner' => ['nullable', 'string', 'max:32'],
        ]);
        $owner = (string) ($validated['owner'] ?? '');

        $orders = Order::query()
            ->with([
                'user:id,name,email',
                'items.product:id,vendor_id,name,slug,stock',
                'items.product.vendor:id,shop_name',
                'trackingEvents' => static fn (HasMany $query) => $query->oldest('created_at')->oldest('id'),
            ])
            ->when(
                filled($validated['tracking_number'] ?? null),
                static fn ($query) => $query->where('tracking_number', 'like', '%'.$validated['tracking_number'].'%'),
            )
            ->when($owner === 'platform', static function ($query): void {
                $query->whereHas('items.product', static fn ($q) => $q->whereNull('vendor_id'));
            })
            ->when($owner !== '' && $owner !== 'platform' && is_numeric($owner), static function ($query) use ($owner): void {
                $query->whereHas('items.product', static fn ($q) => $q->where('vendor_id', (int) $owner));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(static fn (Order $order): array => [
                'id' => $order->id,
                'customer' => $order->recipient_name ?: ($order->user?->name ?? $order->user?->email ?? __('Guest')),
                'email' => $order->user?->email,
                'status' => ucfirst(strtolower($order->status)),
                'paymentMethod' => $order->paymentMethodLabel(),
                'transactionId' => $order->transaction_id,
                'paymentScreenshotUrl' => $order->paymentScreenshotUrl(),
                'paymentVerificationState' => $order->paymentVerificationState(),
                'paymentVerificationLabel' => $order->paymentVerificationLabel(),
                'paymentRejectionReason' => $order->payment_rejection_reason,
                'total' => (float) $order->total_price,
                'createdAt' => $order->created_at->locale(app()->getLocale())->translatedFormat('M d, Y · H:i'),
                'trackingNumber' => $order->tracking_number,
                'deliveryStatus' => $order->delivery_status,
                'currentLocation' => $order->current_location,
                'carrierName' => $order->carrier_name,
                'carrierTrackingCode' => $order->carrier_tracking_code,
                'shippingAddress' => $order->shipping_address,
                'phone' => $order->phone,
                'trackingUpdateUrl' => route('admin.orders.tracking.update', $order->id),
                'statusUpdateUrl' => route('admin.orders.updateStatus', $order->id),
                'updateUrl' => route('admin.orders.update', $order->id),
                'deleteUrl' => route('admin.orders.destroy', $order->id),
                'trackingUrl' => route('track-order.index', ['tracking_number' => $order->tracking_number]),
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
                    'isPlatform' => $item->product?->vendor_id === null,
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

        $owners = Vendor::query()
            ->orderBy('shop_name')
            ->get(['id', 'shop_name'])
            ->map(static fn (Vendor $vendor): array => [
                'value' => (string) $vendor->id,
                'label' => $vendor->shop_name,
            ])
            ->all();

        return Inertia::render('Admin/Orders', [
            'orders' => $orders,
            'searchUrl' => route('admin.orders.index'),
            'deliveryStatuses' => OrderTrackingService::STATUSES,
            'search' => $validated['tracking_number'] ?? '',
            'owner' => $owner,
            'owners' => $owners,
            'labels' => [
                'pageTitle' => __('Manage orders'),
                'allOrders' => __('All orders'),
                'platformStore' => __('Platform store'),
                'vendorLabel' => __('Vendor'),
                'search' => __('Search tracking number'),
                'searchAction' => __('Search'),
                'clear' => __('Clear'),
                'order' => __('Order'),
                'customer' => __('Customer'),
                'buyerDetails' => __('Buyer details'),
                'email' => __('Email'),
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
                'paymentMethod' => __('Payment method'),
                'paymentScreenshot' => __('Payment screenshot'),
                'viewScreenshot' => __('View full screenshot'),
                'approvePayment' => __('Approve payment'),
                'rejectPayment' => __('Reject payment'),
                'rejectionReason' => __('Rejection reason'),
                'paymentStatus' => __('Update payment status'),
                'saveStatus' => __('Save payment status'),
                'editOrder' => __('Edit order'),
                'deleteOrder' => __('Delete order'),
                'deleteConfirm' => __('Are you sure you want to delete this order?'),
                'saveChanges' => __('Save changes'),
                'cancel' => __('Cancel'),
                'paymentReference' => __('Payment reference / transaction ID'),
                'empty' => __('No orders found.'),
                'adminDashboard' => __('Admin dashboard'),
            ],
        ]);
    }

    public function updateStatus(Request $request, int $id, OrderTrackingService $trackingService): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:Pending,Paid,Completed,Cancelled'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $nextStatus = $validated['status'];
        $rejectionReason = $nextStatus === 'Cancelled'
            ? (trim((string) ($validated['rejection_reason'] ?? '')) ?: null)
            : null;

        $order = DB::transaction(function () use ($id, $nextStatus, $rejectionReason, $request): Order {
            $lockedOrder = Order::query()->with('items')->lockForUpdate()->findOrFail($id);
            $wasCancelled = strtolower((string) $lockedOrder->status) === 'cancelled';

            if (! $wasCancelled && $nextStatus === 'Cancelled') {
                foreach ($lockedOrder->items as $item) {
                    $product = Product::query()->lockForUpdate()->find($item->product_id);
                    $product?->increment('stock', $item->quantity);
                }
            }

            $lockedOrder->update([
                'status' => $nextStatus,
                'payment_rejection_reason' => $rejectionReason,
                'payment_reviewed_at' => now(),
                'payment_reviewed_by' => $request->user()?->id,
            ]);

            return $lockedOrder;
        });

        if ($nextStatus === 'Paid' && in_array($order->delivery_status, ['Pending Payment', 'Order Placed', null, ''], true)) {
            $trackingService->recordUpdate(
                $order,
                __('Payment Approved'),
                $order->current_location ?: __('Order Processing Center'),
                __('Payment verified and approved by admin.'),
                $request->user(),
            );
        }

        if ($order->user && $order->user->email) {
            try {
                Mail::to($order->user->email)->send(new OrderStatusNotification($order));
            } catch (\Throwable $e) {
                report($e);
            }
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

        return back()->with('success', __('Tracking update saved.'));
    }

    public function update(Request $request, Order $order, OrderTrackingService $trackingService): RedirectResponse
    {
        $validated = $request->validate([
            'shipping_address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', new ValidPhoneNumber($order->country)],
            'transaction_id' => ['nullable', 'string', 'max:120', Rule::unique('orders', 'transaction_id')->ignore($order->id)],
            'status' => ['required', 'string', 'in:Pending,Paid,Completed,Cancelled'],
            'delivery_status' => ['required', 'string', Rule::in(OrderTrackingService::STATUSES)],
            'current_location' => ['required', 'string', 'max:255'],
        ]);

        $order->update([
            'shipping_address' => $validated['shipping_address'],
            'phone' => $validated['phone'],
            'transaction_id' => $validated['transaction_id'] ?? null,
            'status' => $validated['status'],
        ]);

        if (
            $order->delivery_status !== $validated['delivery_status']
            || $order->current_location !== $validated['current_location']
        ) {
            $trackingService->recordUpdate(
                $order,
                $validated['delivery_status'],
                $validated['current_location'],
                __('Order details updated by admin.'),
                $request->user(),
            );
        }

        return back()->with('success', __('Order updated successfully.'));
    }

    public function destroy(Order $order): RedirectResponse
    {
        $screenshotPath = $order->payment_screenshot;

        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);
            $isFinalized = $lockedOrder->delivery_status === 'Delivered'
                || strtolower((string) $lockedOrder->status) === 'cancelled';

            if (! $isFinalized) {
                foreach ($lockedOrder->items as $item) {
                    $product = Product::query()->lockForUpdate()->find($item->product_id);
                    $product?->increment('stock', $item->quantity);
                }
            }

            $lockedOrder->items()->delete();
            $lockedOrder->trackingEvents()->delete();
            $lockedOrder->delete();
        });

        if ($screenshotPath && Storage::disk('public')->exists($screenshotPath)) {
            Storage::disk('public')->delete($screenshotPath);
        }

        return back()->with('success', __('Order deleted successfully.'));
    }
}
