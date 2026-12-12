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
            $vendor->update(['status' => 'approved']);
            $vendor->user?->update([
                'role' => 'vendor',
                'status' => 'approved',
            ]);
        });

        return back()->with('success', 'ነጋዴው በተሳካ ሁኔታ ጸድቋል (Approved)!');
    }
}
