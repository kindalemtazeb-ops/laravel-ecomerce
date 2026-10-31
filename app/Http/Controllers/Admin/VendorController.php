<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    // የተመዘገቡ ነጋዴዎች ዝርዝር ማሳያ
    public function index()
    {
        // ከ User ሞዴል ጋር በማቀናጀት መረጃውን ማምጣት
        $vendors = Vendor::with('user')->latest()->get();
        return view('admin.vendors.index', compact('vendors'));
    }

    // ነጋዴውን ማጽደቅ (Approve ማድረግ)
    public function approve($id)
    {
        $vendor = Vendor::findOrFail($id);
        $vendor->status = 'approved';
        $vendor->save();

        return back()->with('success', 'ነጋዴው በተሳካ ሁኔታ ጸድቋል (Approved)!');
    }
}