<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderTrackingEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderTrackingService
{
    public const STATUSES = [
        'Pending Payment',
        'Payment Approved',
        'Order Placed',
        'Packed',
        'In Transit',
        'Out for Delivery',
        'Delivered',
    ];

    public function recordUpdate(
        Order $order,
        string $status,
        string $location,
        ?string $description,
        User $updatedBy,
    ): OrderTrackingEvent {
        return DB::transaction(function () use ($order, $status, $location, $description, $updatedBy): OrderTrackingEvent {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            $lockedOrder->update([
                'delivery_status' => $status,
                'current_location' => $location,
            ]);

            return $lockedOrder->trackingEvents()->create([
                'status' => $status,
                'location' => $location,
                'description' => $description,
                'updated_by' => $updatedBy->id,
            ]);
        });
    }
}
