<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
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

        return Inertia::render('Admin/Vendors', [
            'vendors' => $vendors,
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
}
