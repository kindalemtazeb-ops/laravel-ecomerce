<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Rules\ValidPersonName;
use App\Services\SmsService;
use App\Services\VendorVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class VendorRegisterController extends Controller
{
    // የነጋዴ መመዝገቢያ ፎርም ማሳያ
    public function showRegisterForm(Request $request): View
    {
        $targetNumber = $request->session()->get('vendor_registration_challenge');

        if (! is_int($targetNumber) || $targetNumber < 1 || $targetNumber > 9) {
            $targetNumber = random_int(1, 9);
            $request->session()->put('vendor_registration_challenge', $targetNumber);
        }

        $startingNumber = random_int(1, 9);

        while ($startingNumber === $targetNumber) {
            $startingNumber = random_int(1, 9);
        }

        return view('vendor.register', compact('startingNumber', 'targetNumber'));
    }

    // ነጋዴ ሲመዘገብ
    public function register(Request $request, VendorVerificationService $verification): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', new ValidPersonName],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'security_answer' => ['required', 'integer', 'between:1,9'],
        ]);

        $expectedAnswer = $request->session()->get('vendor_registration_challenge');

        if (! is_int($expectedAnswer) || (int) $request->input('security_answer') !== $expectedAnswer) {
            return redirect()->route('vendor.register')
                ->withErrors(['security_answer' => __('The security puzzle answer did not match. Please try again.')])
                ->withInput($request->except(['password', 'password_confirmation']));
        }

        $request->session()->forget('vendor_registration_challenge');

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'vendor',
            'status' => 'pending',
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $verification->issueEmailCode($user);

        return redirect()->route('vendor.verification.email')
            ->with('success', __('Your account was created. Verify your email to continue.'));
    }

    // የክፍያ ገጽ ማሳያ
    public function showPaymentForm(): View|RedirectResponse
    {
        $user = Auth::user();

        if (! $user || $user->role !== 'vendor') {
            return redirect()->route('dashboard')
                ->with('error', __('Only vendor accounts can submit vendor payment details.'));
        }

        $vendor = Vendor::where('user_id', $user->id)->first();

        // Approved vendors do not need to submit payment details again.
        if ($vendor && ! empty($vendor->transaction_id) && $vendor->status === 'approved') {
            return redirect()->route('vendor.dashboard');
        }

        return view('vendor.payment');
    }

    // ነጋዴው የክፍያ ትራንዛክሽን ቁጥር ሲልክ
    public function submitPayment(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user->role !== 'vendor') {
            abort(403, 'Only vendor accounts can submit vendor payment details.');
        }

        $validated = $request->validate([
            'transaction_id' => ['required', 'string', 'max:255'],
        ]);

        $existingVendor = Vendor::where('user_id', $user->id)->first();

        if ($existingVendor && $existingVendor->status === 'approved') {
            return redirect()->route('vendor.dashboard')
                ->with('success', __('Your vendor account is already approved.'));
        }

        DB::transaction(function () use ($user, $validated) {
            $sms = app(SmsService::class);
            $phoneE164 = filled($user->vendor_phone_number)
                ? $sms->normalizePhoneNumber((string) $user->vendor_phone_number, $user->vendor_phone_country_code)
                : null;
            $verificationMethod = match (true) {
                $user->email_verified_at !== null && $user->vendor_phone_verified_at !== null => 'both',
                $user->vendor_phone_verified_at !== null => 'sms',
                $user->email_verified_at !== null => 'email',
                default => null,
            };

            Vendor::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'shop_name' => $user->name,
                    'transaction_id' => $validated['transaction_id'],
                    'phone_e164' => $phoneE164 ?: null,
                    'country_code' => $user->vendor_phone_country_code,
                    'verification_method' => $verificationMethod,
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
