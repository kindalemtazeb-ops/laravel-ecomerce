<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'total_price',
        'shipping_address',
        'phone',
        'status',
        'payment_method',
        'transaction_id',
        'tracking_number',
        'delivery_status',
        'current_location',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            $order->tracking_number ??= static::generateTrackingNumber();
            $order->delivery_status ??= 'Order Placed';
            $order->current_location ??= 'Order Processing Center';
        });

        static::created(function (Order $order): void {
            $order->trackingEvents()->create([
                'status' => $order->delivery_status,
                'location' => $order->current_location,
                'description' => 'Order placed and awaiting processing.',
                'updated_by' => $order->user_id,
            ]);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(OrderTrackingEvent::class);
    }

    private static function generateTrackingNumber(): string
    {
        do {
            $trackingNumber = sprintf('HC-%s-%s', now()->format('Y'), Str::upper(Str::random(6)));
        } while (static::query()->where('tracking_number', $trackingNumber)->exists());

        return $trackingNumber;
    }
}
