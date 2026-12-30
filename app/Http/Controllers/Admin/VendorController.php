<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorSubscriptionRenewal;
use App\Rules\ValidPersonName;
use App\Services\SmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class VendorController extends Controller
{
    // የተመዘገቡ ነጋዴዎች ዝርዝር ማሳያ
    public function index(SmsService $sms): InertiaResponse
    {
        $vendors = Vendor::query()
            ->with('user:id,name,email,email_verified_at,vendor_phone_country_code,vendor_phone_number,vendor_phone_verified_at,two_factor_method')
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->through(static function (Vendor $vendor) use ($sms): array {
                $user = $vendor->user;
                $countryCode = $vendor->country_code ?: $user?->vendor_phone_country_code;
                $phoneE164 = $vendor->phone_e164 ?: (
                    filled($user?->vendor_phone_number)
                        ? $sms->normalizePhoneNumber((string) $user->vendor_phone_number, $countryCode)
                        : null
                );
                $verificationMethod = $vendor->verification_method ?: match (true) {
                    $user?->email_verified_at !== null && $user?->vendor_phone_verified_at !== null => 'both',
                    $user?->vendor_phone_verified_at !== null => 'sms',
                    $user?->email_verified_at !== null => 'email',
                    default => 'unverified',
                };

                return [
                    'id' => $vendor->id,
                    'shopName' => $vendor->shop_name,
                    'name' => $user?->name,
                    'email' => $user?->email,
                    'phoneE164' => $phoneE164,
                    'countryCode' => $countryCode,
                    'emailVerifiedAt' => $user?->email_verified_at?->locale(app()->getLocale())->translatedFormat('M d, Y H:i'),
                    'phoneVerifiedAt' => $user?->vendor_phone_verified_at?->locale(app()->getLocale())->translatedFormat('M d, Y H:i'),
                    'verificationMethod' => $verificationMethod,
                    'verificationMethodLabel' => match ($verificationMethod) {
                        'both' => __('Email + Mobile OTP'),
                        'sms' => __('Mobile OTP'),
                        'email' => __('Email OTP'),
                        default => __('Pending verification'),
                    },
                    'transactionId' => $vendor->transaction_id,
                    'paymentMethod' => $vendor->payment_method,
                    'paymentMethodLabel' => match (strtolower((string) $vendor->payment_method)) {
                        'telebirr' => 'Telebirr',
                        'cbe' => 'CBE Birr',
                        'chapa' => 'Chapa',
                        default => $vendor->payment_method ? ucfirst((string) $vendor->payment_method) : '—',
                    },
                    'paymentScreenshotUrl' => filled($vendor->payment_screenshot_path)
                        ? '/storage/'.ltrim((string) $vendor->payment_screenshot_path, '/')
                        : null,
                    'status' => __(ucfirst($vendor->status)),
                    'rawStatus' => strtolower(trim((string) $vendor->status)),
                    'statusReason' => $vendor->status_reason,
                    'statusUpdatedAt' => $vendor->status_updated_at?->locale(app()->getLocale())->translatedFormat('M d, Y · H:i'),
                    'resolutionType' => $vendor->isPaymentResolution() ? 'payment' : 'general',
                    'appealNote' => $vendor->appeal_note,
                    'appealReference' => $vendor->appeal_reference,
                    'appealProofUrl' => $vendor->appealProofUrl(),
                    'appealSubmittedAt' => $vendor->appeal_submitted_at?->locale(app()->getLocale())->translatedFormat('M d, Y · H:i'),
                    'moderationHistory' => collect(is_array($vendor->moderation_history) ? $vendor->moderation_history : [])
                        ->map(static fn (array $entry): array => [
                            'action' => __(ucfirst(str_replace('_', ' ', (string) ($entry['action'] ?? 'update')))),
                            'note' => $entry['note'] ?? null,
                            'timestamp' => isset($entry['timestamp'])
                                ? \Carbon\Carbon::parse((string) $entry['timestamp'])->locale(app()->getLocale())->translatedFormat('M d, Y · H:i')
                                : '',
                        ])
                        ->values()
                        ->all(),
                    'rawSubscriptionStatus' => strtolower((string) ($vendor->subscription_status ?: 'active')),
                    'subscriptionExpiresAt' => $vendor->subscription_expires_at?->format('Y-m-d') ?? '',
                    'subscriptionPlan' => $vendor->effectivePlan()['key'],
                    'subscription' => $vendor->subscriptionSummary(),
                    'approveUrl' => route('admin.vendors.approve', $vendor->id),
                    'rejectUrl' => route('admin.vendors.reject', $vendor->id),
                    'suspendUrl' => route('admin.vendors.suspend', $vendor->id),
                    'updateUrl' => route('admin.vendors.update', $vendor->id),
                    'deleteUrl' => route('admin.vendors.destroy', $vendor->id),
                ];
            });

        $renewals = VendorSubscriptionRenewal::query()
            ->with('vendor.user:id,name,email')
            ->latest()
            ->take(20)
            ->get()
            ->map(static fn (VendorSubscriptionRenewal $renewal): array => [
                'id' => $renewal->id,
                'shopName' => $renewal->vendor?->shop_name ?? __('Vendor'),
                'vendorEmail' => $renewal->vendor?->user?->email ?? '',
                'amountEtb' => $renewal->amount_etb,
                'paymentMethod' => $renewal->payment_method,
                'paymentReference' => $renewal->payment_reference,
                'screenshotUrl' => $renewal->screenshotUrl(),
                'status' => ucfirst($renewal->status),
                'rejectionReason' => $renewal->rejection_reason,
                'createdAt' => $renewal->created_at?->format('M d, Y H:i') ?? '',
                'approveUrl' => route('admin.vendors.renewals.approve', $renewal->id),
                'rejectUrl' => route('admin.vendors.renewals.reject', $renewal->id),
            ])
            ->all();

        return Inertia::render('Admin/Vendors', [
            'vendors' => $vendors,
            'renewals' => $renewals,
            'labels' => [
                'pageTitle' => __('Vendor approvals'),
                'shop' => __('Shop'),
                'user' => __('User'),
                'email' => __('Email'),
                'phone' => __('Phone'),
                'verification' => __('Verification'),
                'emailVerified' => __('Email verified'),
                'phoneVerified' => __('Phone verified'),
                'notVerified' => __('Not verified'),
                'transactionId' => __('Transaction ID'),
                'paymentMethod' => __('Payment method'),
                'paymentProof' => __('Payment proof'),
                'status' => __('Status'),
                'subscription' => __('Subscription'),
                'remainingDays' => __('Remaining days'),
                'autoPublish' => __('Direct publish/edit'),
                'enabled' => __('Enabled'),
                'restricted' => __('Requires approval'),
                'action' => __('Action'),
                'approve' => __('Approve vendor'),
                'restore' => __('Restore / Re-approve'),
                'reject' => __('Reject'),
                'suspend' => __('Suspend'),
                'edit' => __('Edit'),
                'delete' => __('Delete'),
                'deleteConfirm' => __('Are you sure you want to delete this vendor? Their products will be detached from the store.'),
                'saveChanges' => __('Save changes'),
                'cancel' => __('Cancel'),
                'editVendorTitle' => __('Edit vendor'),
                'expiresAt' => __('Subscription expiry date'),
                'renewalsTitle' => __('Monthly subscription renewals (500 ETB)'),
                'viewScreenshot' => __('View full screenshot'),
                'approveRenewal' => __('Approve (+30 days)'),
                'rejectRenewal' => __('Reject'),
                'rejectionReason' => __('Rejection reason'),
                'empty' => __('No registered vendors found.'),
                'adminDashboard' => __('Admin dashboard'),
            ],
        ]);
    }

    // ነጋዴውን ማጽደቅ (Approve ማድረግ)
    public function approve(Request $request, int $id): RedirectResponse
    {
        $vendor = Vendor::findOrFail($id);

        DB::transaction(function () use ($request, $vendor) {
            $now = now();
            $plan = $vendor->effectivePlan();
            $days = (int) ($plan['days'] ?? 30);
            $amount = (int) ($plan['amount'] ?? 1000);
            $wasBlocked = in_array(strtolower((string) $vendor->status), ['suspended', 'rejected'], true);
            $auditNote = $vendor->status_reason ?: $vendor->appeal_note;
            $history = $vendor->appendModerationHistory(
                $wasBlocked ? 'restored' : 'approved',
                $auditNote,
                $request->user()?->id,
            );

            $vendor->update([
                'status' => 'approved',
                'status_reason' => null,
                'status_updated_at' => $now,
                'resolution_type' => null,
                'appeal_note' => null,
                'appeal_reference' => null,
                'appeal_proof_path' => null,
                'appeal_submitted_at' => null,
                'moderation_history' => $history,
                'subscription_status' => 'active',
                'subscription_plan' => (string) $plan['key'],
                'plan_amount' => $amount,
                'subscription_amount_etb' => $amount,
                'approved_at' => $vendor->approved_at ?? $now,
                'subscription_expires_at' => $vendor->subscription_expires_at && $vendor->subscription_expires_at->isFuture() && ! $wasBlocked
                    ? $vendor->subscription_expires_at
                    : $now->copy()->addDays($days),
            ]);
            $vendor->user?->update([
                'role' => 'vendor',
                'status' => 'approved',
            ]);
        });

        return back()->with('success', __('Vendor approved successfully.'));
    }

    public function reject(Request $request, Vendor $vendor): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
            'resolution_type' => ['nullable', 'string', 'in:payment,general'],
        ]);

        DB::transaction(function () use ($request, $vendor, $validated): void {
            $reason = filled($validated['reason'] ?? null) ? trim((string) $validated['reason']) : null;
            $resolutionType = $validated['resolution_type']
                ?? (preg_match('/\b(pay|payment|receipt|screenshot|cbe|telebirr|chapa|bank|proof|500\s*etb)\b/i', (string) $reason) === 1 ? 'payment' : 'general');
            $history = $vendor->appendModerationHistory('rejected', $reason, $request->user()?->id);

            $vendor->update([
                'status' => 'rejected',
                'status_reason' => $reason,
                'status_updated_at' => now(),
                'resolution_type' => $resolutionType,
                'moderation_history' => $history,
            ]);
            $vendor->user?->update([
                'status' => 'rejected',
            ]);
        });

        return back()->with('success', __('Vendor rejected successfully.'));
    }

    public function suspend(Request $request, Vendor $vendor): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
            'resolution_type' => ['nullable', 'string', 'in:payment,general'],
        ]);

        DB::transaction(function () use ($request, $vendor, $validated): void {
            $reason = filled($validated['reason'] ?? null) ? trim((string) $validated['reason']) : null;
            $resolutionType = $validated['resolution_type']
                ?? (preg_match('/\b(pay|payment|receipt|screenshot|cbe|telebirr|chapa|bank|proof|500\s*etb)\b/i', (string) $reason) === 1 ? 'payment' : 'general');
            $history = $vendor->appendModerationHistory('suspended', $reason, $request->user()?->id);

            $vendor->update([
                'status' => 'suspended',
                'status_reason' => $reason,
                'status_updated_at' => now(),
                'resolution_type' => $resolutionType,
                'moderation_history' => $history,
            ]);
            $vendor->user?->update([
                'status' => 'suspended',
            ]);
        });

        return back()->with('success', __('Vendor suspended successfully.'));
    }

    public function approveRenewal(Request $request, VendorSubscriptionRenewal $renewal): RedirectResponse
    {
        DB::transaction(function () use ($request, $renewal): void {
            $vendor = $renewal->vendor()->lockForUpdate()->firstOrFail();
            $plan = $vendor->effectivePlan();
            $days = (int) ($plan['days'] ?? 30);
            $baseDate = ($vendor->subscription_expires_at && $vendor->subscription_expires_at->isFuture())
                ? $vendor->subscription_expires_at
                : now();

            $renewal->update([
                'status' => 'approved',
                'rejection_reason' => null,
                'reviewed_by' => $request->user()?->id,
                'reviewed_at' => now(),
            ]);

            $vendor->update([
                'status' => 'approved',
                'subscription_status' => 'active',
                'approved_at' => $vendor->approved_at ?? now(),
                'subscription_expires_at' => $baseDate->copy()->addDays($days),
            ]);
        });

        return back()->with('success', __('Vendor subscription extended.'));
    }

    public function rejectRenewal(Request $request, VendorSubscriptionRenewal $renewal): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $renewal, $validated): void {
            $renewal->update([
                'status' => 'rejected',
                'rejection_reason' => $validated['rejection_reason'],
                'reviewed_by' => $request->user()?->id,
                'reviewed_at' => now(),
            ]);

            $renewal->vendor()->update([
                'subscription_status' => 'expired',
            ]);
        });

        return back()->with('success', __('Subscription renewal rejected.'));
    }

    public function update(Request $request, Vendor $vendor): RedirectResponse
    {
        $validated = $request->validate([
            'shop_name' => ['required', 'string', 'max:255'],
            'user_name' => ['nullable', 'string', 'max:255', new ValidPersonName],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($vendor->user_id)],
            'status' => ['required', 'string', 'in:pending,approved,rejected,suspended'],
            'subscription_status' => ['required', 'string', 'in:active,pending_renewal,expired,rejected'],
            'subscription_expires_at' => ['nullable', 'date'],
        ]);

        DB::transaction(function () use ($vendor, $validated): void {
            $vendor->update([
                'shop_name' => trim($validated['shop_name']),
                'status' => $validated['status'],
                'status_reason' => $validated['status'] === 'approved' ? null : $vendor->status_reason,
                'subscription_status' => $validated['subscription_status'],
                'approved_at' => $validated['status'] === 'approved' ? ($vendor->approved_at ?? now()) : $vendor->approved_at,
                'subscription_expires_at' => $validated['subscription_expires_at'] ?? $vendor->subscription_expires_at,
            ]);

            if ($vendor->user) {
                $userUpdates = [
                    'status' => $validated['status'],
                ];
                if (filled($validated['user_name'] ?? null)) {
                    $userUpdates['name'] = trim((string) $validated['user_name']);
                }
                if (filled($validated['email'] ?? null)) {
                    $userUpdates['email'] = strtolower(trim((string) $validated['email']));
                }
                $vendor->user->update($userUpdates);
            }
        });

        return back()->with('success', __('Vendor updated successfully.'));
    }

    public function destroy(Vendor $vendor): RedirectResponse
    {
        $renewalPaths = $vendor->renewals()->pluck('screenshot_path')->filter()->all();
        $profilePhoto = $vendor->profile_photo;

        DB::transaction(function () use ($vendor): void {
            $vendor->products()->update([
                'vendor_id' => null,
                'status' => 'pending',
            ]);
            $vendor->renewals()->delete();
            $vendor->user?->update([
                'role' => 'customer',
                'status' => 'approved',
            ]);
            $vendor->delete();
        });

        foreach ($renewalPaths as $path) {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }
        if ($profilePhoto && Storage::disk('public')->exists($profilePhoto)) {
            Storage::disk('public')->delete($profilePhoto);
        }

        return back()->with('success', __('Vendor deleted successfully.'));
    }
}
