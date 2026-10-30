<?php

namespace App\Http\Controllers;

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
            'status' => 'pending', // አድሚኑ ክፍያውን እስኪያረጋግጥ pending ይሆናል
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

        // እዚህ ጋር ለግዜው መልእክት ሰጥተን ወደ ዳሽቦርድ ወይም ማሳወቂያ እንመልሰዋለን
        return back()->with('success', 'የክፍያ መረጃዎ (Transaction ID: ' . $request->transaction_id . ') ተልኳል! አድሚኑ አረጋግጦ አካውንትዎን አክቲቭ ያደርገዋል።');
    }
}