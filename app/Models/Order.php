<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'recipient_name',
        'country',
        'city',
        'total_price',
        'shipping_address',
        'phone',
        'status',
        'payment_method',
        'transaction_id',
        'payment_screenshot',
        'payment_rejection_reason',
        'payment_reviewed_at',
        'payment_reviewed_by',
        'tracking_number',
        'delivery_status',
        'current_location',
        'carrier_name',
        'carrier_tracking_code',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'payment_reviewed_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function paymentScreenshotUrl(): ?string
    {
        $path = trim((string) $this->payment_screenshot);
        if ($path === '') {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        return Storage::disk('public')->exists($path)
            ? route('media.order-payment-proof', $this->id, absolute: false)
            : null;
    }

    public function paymentVerificationState(): string
    {
        return match (strtolower((string) $this->status)) {
            'paid', 'completed' => 'approved',
            'cancelled' => 'rejected',
            default => 'pending',
        };
    }

    public function paymentVerificationLabel(): string
    {
        return match ($this->paymentVerificationState()) {
            'approved' => __('Payment approved'),
            'rejected' => __('Rejected'),
            default => __('Pending verification'),
        };
    }

    public function paymentMethodLabel(): string
    {
        return match ($this->payment_method) {
            'telebirr' => __('Telebirr'),
            'cbe' => __('Commercial Bank of Ethiopia (CBE)'),
            'cbe_birr' => __('CBE Birr'),
            'bank_transfer' => __('Bank transfer'),
            'cash_on_delivery' => __('Cash on delivery'),
            'chapa' => 'Chapa',
            default => (string) ($this->payment_method ?: '—'),
        };
    }

    /**
     * @return array{soldBy: string, sourceType: string, revenueStatus: string}
     */
    public function itemSourceDetails(OrderItem $item): array
    {
        $vendorName = $item->product?->vendor?->shop_name;
        $isVendorProduct = filled($item->product?->vendor_id) && filled($vendorName);

        if (! $isVendorProduct) {
            return [
                'soldBy' => __('HabeshaCart store'),
                'sourceType' => __('Platform / Store product'),
                'revenueStatus' => __('Platform-owned (no vendor payout)'),
            ];
        }

        $revenueStatus = match ($this->paymentVerificationState()) {
            'approved' => __('Approved (counted in vendor sales)'),
            'rejected' => __('Cancelled / rejected'),
            default => __('Pending admin payment approval'),
        };

        return [
            'soldBy' => $vendorName,
            'sourceType' => __('Vendor product'),
            'revenueStatus' => $revenueStatus,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            $order->tracking_number ??= static::generateTrackingNumber();
            $order->delivery_status ??= 'Order Placed';
            $order->current_location ??= __('Order Processing Center');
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
