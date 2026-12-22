<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use App\Models\VendorSubscriptionRenewal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class VendorController extends Controller
{
    // የተመዘገቡ ነጋዴዎች ዝርዝር ማሳያ
    public function index(): InertiaResponse
    {
        $vendors = Vendor::query()
            ->with('user:id,name,email')
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->through(static fn (Vendor $vendor): array => [
                'id' => $vendor->id,
                'shopName' => $vendor->shop_name,
                'name' => $vendor->user?->name,
                'email' => $vendor->user?->email,
                'transactionId' => $vendor->transaction_id,
                'status' => ucfirst($vendor->status),
                'subscription' => $vendor->subscriptionSummary(),
                'approveUrl' => route('admin.vendors.approve', $vendor->id),
            ]);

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
                'transactionId' => __('Transaction ID'),
                'status' => __('Status'),
                'subscription' => __('Subscription'),
                'remainingDays' => __('Remaining days'),
                'autoPublish' => __('Direct publish/edit'),
                'enabled' => __('Enabled'),
                'restricted' => __('Requires approval'),
                'action' => __('Action'),
                'approve' => __('Approve vendor'),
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
    public function approve(int $id): RedirectResponse
    {
        $vendor = Vendor::findOrFail($id);

        DB::transaction(function () use ($vendor) {
            $now = now();
            $vendor->update([
                'status' => 'approved',
                'approved_at' => $vendor->approved_at ?? $now,
                'subscription_expires_at' => $now->copy()->addMonth(),
            ]);
            $vendor->user?->update([
                'role' => 'vendor',
                'status' => 'approved',
            ]);
        });

        return back()->with('success', __('Vendor approved successfully.'));
    }

    public function approveRenewal(Request $request, VendorSubscriptionRenewal $renewal): RedirectResponse
    {
        DB::transaction(function () use ($request, $renewal): void {
            $vendor = $renewal->vendor()->lockForUpdate()->firstOrFail();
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
                'subscription_expires_at' => $baseDate->copy()->addDays(30),
            ]);
        });

        return back()->with('success', __('Vendor subscription extended by 30 days.'));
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
}
