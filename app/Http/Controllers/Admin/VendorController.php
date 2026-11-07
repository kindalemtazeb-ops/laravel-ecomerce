<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;

class VendorController extends Controller
{
    // የተመዘገቡ ነጋዴዎች ዝርዝር ማሳያ
    public function index()
    {
        $vendors = Vendor::all(); // ወይም Paginate

        return view('admin.vendors.index', compact('vendors'));
    }

    // ነጋዴውን ማጽደቅ (Approve ማድረግ)
    public function approve($id)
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
