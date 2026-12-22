<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VendorSubscriptionRenewal extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'amount_etb',
        'payment_method',
        'payment_reference',
        'screenshot_path',
        'status',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_etb' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function screenshotUrl(): ?string
    {
        $path = trim((string) $this->screenshot_path);
        if ($path === '') {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        return Storage::disk('public')->exists($path)
            ? route('media.vendor-renewal-proof', $this->id, absolute: false)
            : null;
    }
}
