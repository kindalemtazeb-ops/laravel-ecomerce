<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'shop_name',
        'transaction_id',
        'status',
        'approved_at',
        'subscription_expires_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'subscription_expires_at' => 'datetime',
        ];
    }

    /**
     * @return array{status: string, billingCycle: string, expiresAt: ?string, remainingDays: ?int, remainingLabel: string, canAutoPublish: bool}
     */
    public function subscriptionSummary(): array
    {
        if ($this->status !== 'approved') {
            return [
                'status' => __('Pending'),
                'billingCycle' => __('Monthly (30 days)'),
                'expiresAt' => null,
                'remainingDays' => null,
                'remainingLabel' => __('Pending approval'),
                'canAutoPublish' => false,
            ];
        }

        $expiresAt = $this->subscription_expires_at
            ?? ($this->approved_at?->copy()->addDays(30))
            ?? ($this->updated_at?->copy()->addDays(30))
            ?? now()->addDays(30);

        $remainingDays = (int) now()->startOfDay()->diffInDays($expiresAt->copy()->startOfDay(), false);
        $isExpired = $remainingDays < 0;

        $remainingLabel = match (true) {
            $isExpired => __('Expired'),
            $remainingDays === 0 => __('Expires today'),
            default => __(':days days left', ['days' => $remainingDays]),
        };

        return [
            'status' => $isExpired ? __('Expired') : __('Active'),
            'billingCycle' => __('Monthly (30 days)'),
            'expiresAt' => $expiresAt->format('M d, Y'),
            'remainingDays' => max(0, $remainingDays),
            'remainingLabel' => $remainingLabel,
            'canAutoPublish' => ! $isExpired,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
