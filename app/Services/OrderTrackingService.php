<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderTrackingEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
        ?string $carrierName = null,
        ?string $carrierTrackingCode = null,
    ): OrderTrackingEvent {
        return DB::transaction(function () use (
            $order,
            $status,
            $location,
            $description,
            $updatedBy,
            $carrierName,
            $carrierTrackingCode,
        ): OrderTrackingEvent {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            $updates = [
                'delivery_status' => $status,
                'current_location' => trim($location),
                'delivered_at' => strtolower(trim($status)) === 'delivered'
                    ? ($lockedOrder->delivered_at ?? now())
                    : null,
            ];

            if ($carrierName !== null) {
                $trimmedCarrier = trim($carrierName);
                $updates['carrier_name'] = $trimmedCarrier !== '' ? $trimmedCarrier : null;
            }

            if ($carrierTrackingCode !== null) {
                $trimmedCode = trim($carrierTrackingCode);
                $updates['carrier_tracking_code'] = $trimmedCode !== '' ? Str::upper($trimmedCode) : null;
            }

            $lockedOrder->update($updates);

            return $lockedOrder->trackingEvents()->create([
                'status' => $status,
                'location' => trim($location),
                'description' => $description,
                'updated_by' => $updatedBy->id,
            ]);
        });
    }
}
