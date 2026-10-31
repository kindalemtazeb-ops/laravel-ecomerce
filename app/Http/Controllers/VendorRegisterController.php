<?php

namespace App\Http\Controllers;
use App\Models\Vendor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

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
        return view('vendor.payment');
    }

    // ነጋዴው የክፍያ ትራንዛክሽን ቁጥር ሲልክ
    public function submitPayment(Request $request)
    {
        $request->validate([
            'transaction_id' => 'required|string|max:255',
        ]);

        $user = Auth::user();

        Vendor::updateOrCreate(
            ['user_id' => $user->id],
            [
                'shop_name' => $user->name,
                'transaction_id' => $request->transaction_id,
                'status' => 'pending',
            ]
        );

        return back()->with('success', 'የክፍያ መረጃዎ (Transaction ID: ' . $request->transaction_id . ') ተልኳል! አድሚኑ አረጋግጦ አካውንትዎን አክቲቭ ያደርገዋል።');
    }

    // የነጋዴው ዳሽቦርድ ማሳያ እና ስተተስ ማረጋገጫ
  public function dashboard()
    {
        $user = Auth::user();
        $vendor = Vendor::where('user_id', $user->id)->first();

        if (!$vendor) {
            return redirect()->route('vendor.register')->with('error', 'እባክዎ በመጀመሪያ ሱቅዎን ይመዝገቡ!');
        }

        // በግልጽ በሪሌሽን ወይም በሞዴል በመቁጠር
        $productsCount = \App\Models\Product::where('vendor_id', $vendor->id)->count();

        return view('v-dashboard.index', compact('vendor', 'productsCount'));
    }}