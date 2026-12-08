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
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $vendor = Vendor::query()->where('user_id', $request->user()->id)->firstOrFail();
        $orders = Order::query()
            ->whereHas('items.product', static fn (Builder $query) => $query->where('vendor_id', $vendor->id))
            ->with([
                'items' => static fn (HasMany $query) => $query->whereHas(
                    'product',
                    static fn (Builder $productQuery) => $productQuery->where('vendor_id', $vendor->id),
                ),
                'items.product',
                'trackingEvents' => static fn (HasMany $query) => $query->oldest('created_at')->oldest('id'),
            ])
            ->latest()
            ->paginate(15);

        return view('vendor.orders.index', [
            'orders' => $orders,
            'deliveryStatuses' => OrderTrackingService::STATUSES,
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
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $trackingService->recordUpdate(
            $order,
            $validated['delivery_status'],
            $validated['location'],
            $validated['description'] ?? null,
            $request->user(),
        );

        return redirect()->route('vendor.orders.index')->with('success', __('Tracking update saved.'));
    }
}
