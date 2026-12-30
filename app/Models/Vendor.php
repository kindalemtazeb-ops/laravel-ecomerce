<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Vendor extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'shop_name',
        'transaction_id',
        'payment_method',
        'payment_screenshot_path',
        'phone_e164',
        'country_code',
        'verification_method',
        'status',
        'status_reason',
        'status_updated_at',
        'resolution_type',
        'appeal_note',
        'appeal_reference',
        'appeal_proof_path',
        'appeal_submitted_at',
        'moderation_history',
        'subscription_status',
        'subscription_plan',
        'plan_amount',
        'approved_at',
        'subscription_expires_at',
        'subscription_amount_etb',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'status_updated_at' => 'datetime',
            'appeal_submitted_at' => 'datetime',
            'moderation_history' => 'array',
            'subscription_expires_at' => 'datetime',
            'subscription_amount_etb' => 'integer',
            'plan_amount' => 'integer',
        ];
    }

    /**
     * @return array<string, array{key: string, label: string, days: int, amount: int}>
     */
    public static function plans(): array
    {
        return config('payments.vendor_plans', [
            'daily' => ['key' => 'daily', 'label' => 'Daily', 'days' => 1, 'amount' => 100],
            'weekly' => ['key' => 'weekly', 'label' => 'Weekly', 'days' => 7, 'amount' => 500],
            'monthly' => ['key' => 'monthly', 'label' => 'Monthly', 'days' => 30, 'amount' => 1000],
            'yearly' => ['key' => 'yearly', 'label' => 'Yearly', 'days' => 365, 'amount' => 10000],
        ]);
    }

    /**
     * @return array{key: string, label: string, days: int, amount: int}
     */
    public static function planConfig(?string $planKey): array
    {
        $plans = self::plans();
        $normalized = strtolower(trim((string) $planKey));

        return $plans[$normalized] ?? $plans['monthly'];
    }

    /**
     * @return list<array{key: string, label: string, days: int, amount: int, formattedAmount: string, durationLabel: string}>
     */
    public static function planOptions(): array
    {
        return array_values(array_map(static function (array $plan): array {
            $days = (int) $plan['days'];
            $amount = (int) $plan['amount'];

            return [
                'key' => (string) $plan['key'],
                'label' => __((string) $plan['label']),
                'days' => $days,
                'amount' => $amount,
                'formattedAmount' => number_format($amount).' ETB',
                'durationLabel' => $days === 1 ? __('1 day') : __(':days days', ['days' => $days]),
            ];
        }, self::plans()));
    }

    public function effectivePlan(): array
    {
        return self::planConfig($this->subscription_plan);
    }

    public function effectiveSubscriptionExpiresAt(): CarbonInterface
    {
        $days = (int) ($this->effectivePlan()['days'] ?? 30);

        return $this->subscription_expires_at
            ?? ($this->approved_at?->copy()->addDays($days))
            ?? ($this->updated_at?->copy()->addDays($days))
            ?? now()->addDays($days);
    }

    public function remainingSubscriptionDays(): int
    {
        if ($this->status !== 'approved') {
            return 0;
        }

        return (int) now()->startOfDay()->diffInDays($this->effectiveSubscriptionExpiresAt()->copy()->startOfDay(), false);
    }

    public function hasActiveSubscription(): bool
    {
        if ($this->status !== 'approved') {
            return false;
        }

        if (in_array($this->subscription_status, ['expired', 'rejected'], true)) {
            return false;
        }

        return $this->remainingSubscriptionDays() >= 0;
    }

    /**
     * @return array{status: string, billingCycle: string, amountEtb: int, expiresAt: ?string, remainingDays: ?int, remainingLabel: string, canAutoPublish: bool, isExpired: bool, isPendingRenewal: bool}
     */
    public function subscriptionSummary(): array
    {
        $plan = $this->effectivePlan();
        $amountEtb = (int) ($this->plan_amount ?: $this->subscription_amount_etb ?: $plan['amount']);
        $planLabel = __((string) $plan['label']);
        $days = (int) $plan['days'];
        $durationLabel = $days === 1 ? __('1 day') : __(':days days', ['days' => $days]);
        $billingCycle = "{$planLabel} ({$durationLabel})";
        $isPendingRenewal = $this->subscription_status === 'pending_renewal';

        if ($this->status !== 'approved') {
            return [
                'status' => __('Pending'),
                'planKey' => (string) $plan['key'],
                'planLabel' => $planLabel,
                'billingCycle' => $billingCycle,
                'amountEtb' => $amountEtb,
                'formattedAmount' => number_format($amountEtb).' ETB',
                'expiresAt' => null,
                'remainingDays' => null,
                'remainingLabel' => __('Pending approval'),
                'canAutoPublish' => false,
                'isExpired' => false,
                'isPendingRenewal' => $isPendingRenewal,
            ];
        }

        $expiresAt = $this->effectiveSubscriptionExpiresAt();
        $remainingDays = $this->remainingSubscriptionDays();
        $isExpired = ! $this->hasActiveSubscription();

        $remainingLabel = match (true) {
            $isExpired => __('Expired'),
            $remainingDays === 0 => __('Expires today'),
            default => __(':days days left', ['days' => $remainingDays]),
        };

        $statusLabel = match (true) {
            $isPendingRenewal => __('Pending renewal'),
            $isExpired => __('Expired'),
            default => __('Active'),
        };

        return [
            'status' => $statusLabel,
            'planKey' => (string) $plan['key'],
            'planLabel' => $planLabel,
            'billingCycle' => $billingCycle,
            'amountEtb' => $amountEtb,
            'formattedAmount' => number_format($amountEtb).' ETB',
            'expiresAt' => $expiresAt->locale(app()->getLocale())->translatedFormat('M d, Y'),
            'remainingDays' => max(0, $remainingDays),
            'remainingLabel' => $remainingLabel,
            'canAutoPublish' => ! $isExpired,
            'isExpired' => $isExpired,
            'isPendingRenewal' => $isPendingRenewal,
        ];
    }

    public function profilePhotoUrl(): ?string
    {
        if (! $this->profile_photo) {
            return null;
        }

        return Storage::disk('public')->url($this->profile_photo);
    }

    public function isPaymentResolution(): bool
    {
        if ($this->resolution_type === 'payment') {
            return true;
        }

        if ($this->resolution_type === 'general') {
            return false;
        }

        $reason = (string) ($this->status_reason ?? '');

        return preg_match('/\b(pay|payment|receipt|screenshot|cbe|telebirr|chapa|bank|proof|500\s*etb)\b/i', $reason) === 1;
    }

    /**
     * @return list<array{action: string, note: ?string, timestamp: string, actor_id: ?int}>
     */
    public function appendModerationHistory(string $action, ?string $note = null, ?int $actorId = null): array
    {
        $history = is_array($this->moderation_history) ? $this->moderation_history : [];

        array_unshift($history, [
            'action' => $action,
            'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
            'timestamp' => now()->toIso8601String(),
            'actor_id' => $actorId,
        ]);

        return array_slice($history, 0, 20);
    }

    public function appealProofUrl(): ?string
    {
        if (! $this->appeal_proof_path) {
            return null;
        }

        return Storage::disk('public')->url($this->appeal_proof_path);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function renewals(): HasMany
    {
        return $this->hasMany(VendorSubscriptionRenewal::class);
    }
}
