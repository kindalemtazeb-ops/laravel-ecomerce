<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class VendorRegisterController extends Controller
{
    // የነጋዴ መመዝገቢያ ፎርም ማሳያ
    public function showRegisterForm()
    {
        return view('vendor.register');
    }

    // ነጋዴ ሲመዘገብ
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'vendor',
            'status' => 'pending',
        ]);

        Auth::login($user);

        return redirect()->route('vendor.payment')->with('success', 'አካውንትዎ ተፈጥሯል! እቃ መለጠፍ ለመጀመር እባክዎ ክፍያ ይፈጽሙ።');
    }

    // የክፍያ ገጽ ማሳያ
    public function showPaymentForm()
    {
        $user = Auth::user();
        if ($user) {
            $vendor = Vendor::where('user_id', $user->id)->first();

            // Approved vendors do not need to submit payment details again.
            if ($vendor && ! empty($vendor->transaction_id) && $vendor->status === 'approved') {
                return redirect()->route('vendor.dashboard');
            }
        }

        return view('vendor.payment');
    }

    // ነጋዴው የክፍያ ትራንዛክሽን ቁጥር ሲልክ
    public function submitPayment(Request $request)
    {
        $request->validate([
            'transaction_id' => 'required|string|max:255',
        ]);

        $user = Auth::user();

        if ($user->role !== 'vendor') {
            abort(403, 'Only vendor accounts can submit vendor payment details.');
        }

        $existingVendor = Vendor::where('user_id', $user->id)->first();

        if ($existingVendor && $existingVendor->status === 'approved') {
            return redirect()->route('vendor.dashboard')
                ->with('success', 'Your vendor account is already approved.');
        }

        DB::transaction(function () use ($user, $request) {
            Vendor::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'shop_name' => $user->name,
                    'transaction_id' => $request->transaction_id,
                    'status' => 'pending',
                ]
            );

            $user->update(['status' => 'pending']);
        });

        return redirect()->route('vendor.dashboard')
            ->with('success', 'የክፍያ መረጃዎ ተልኳል። አድሚኑ እስኪያጸድቅ ድረስ እባክዎ ይጠብቁ።');
    }

    // የነጋዴው ዳሽቦርድ ማሳያ እና ስታተስ ማረጋገጫ
    public function dashboard()
    {
        $user = Auth::user();
        $vendor = Vendor::where('user_id', $user->id)->first();

        if (! $vendor) {
            return redirect()->route('vendor.payment')->with('error', 'እባክዎ የክፍያ መረጃዎን ያስገቡ!');
        }

        $productsCount = Product::where('vendor_id', $vendor->id)->count();

        return view('v-dashboard.index', compact('vendor', 'productsCount'));
    }
}
