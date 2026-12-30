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
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VendorRegisterController extends Controller
{
    // የነጋዴ መመዝገቢያ ፎርም ማሳያ
    public function showRegisterForm(Request $request): View
    {
        $targetNumber = filter_var($request->session()->get('vendor_registration_challenge'), FILTER_VALIDATE_INT);

        if ($targetNumber === false || $targetNumber < 1 || $targetNumber > 9) {
            $targetNumber = random_int(1, 9);
            $request->session()->put('vendor_registration_challenge', $targetNumber);
        }

        $startingNumber = random_int(1, 9);

        while ($startingNumber === $targetNumber) {
            $startingNumber = random_int(1, 9);
        }

        $securityToken = hash_hmac(
            'sha256',
            $targetNumber.'|'.$request->session()->getId(),
            (string) config('app.key'),
        );

        return view('vendor.register', compact('startingNumber', 'targetNumber', 'securityToken'));
    }

    // ነጋዴ ሲመዘገብ
    public function register(Request $request, VendorVerificationService $verification): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', new ValidPersonName],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'security_answer' => ['required', 'integer', 'between:1,9'],
            'security_token' => ['nullable', 'string'],
        ]);

        $expectedAnswer = filter_var($request->session()->get('vendor_registration_challenge'), FILTER_VALIDATE_INT);
        $expectedToken = $expectedAnswer !== false
            ? hash_hmac('sha256', $expectedAnswer.'|'.$request->session()->getId(), (string) config('app.key'))
            : '';
        $providedToken = (string) $request->input('security_token', '');
        $tokenValid = $providedToken === '' || ($expectedToken !== '' && hash_equals($expectedToken, $providedToken));

        if ($expectedAnswer === false || (int) $request->input('security_answer') !== $expectedAnswer || ! $tokenValid) {
            $request->session()->put('vendor_registration_challenge', random_int(1, 9));

            return redirect()->route('vendor.register')
                ->withErrors(['security_answer' => __('The security puzzle answer did not match. Please try again.')])
                ->withInput($request->except(['password', 'password_confirmation']));
        }

        $existingUser = User::where('email', $request->input('email'))->first();

        if ($existingUser) {
            $isIncompleteVendor = $existingUser->role === 'vendor' && (
                ! $existingUser->hasVerifiedEmail()
                || ! $existingUser->vendor_phone_verified_at
                || ! $existingUser->vendor_onboarding_completed_at
                || ! Vendor::where('user_id', $existingUser->id)->exists()
            );

            if ($isIncompleteVendor && Hash::check((string) $request->input('password'), $existingUser->password)) {
                $request->session()->forget('vendor_registration_challenge');
                Auth::login($existingUser);
                $request->session()->regenerate();

                if (! $existingUser->hasVerifiedEmail()) {
                    $verification->issueEmailCode($existingUser);

                    return redirect()->route('vendor.verification.email')
                        ->with('success', __('Welcome back. Verify your email to continue.'));
                }

                if (! $existingUser->vendor_phone_verified_at) {
                    return redirect()->route('vendor.verification.phone')
                        ->with('success', __('Welcome back. Verify your mobile number to continue.'));
                }

                if (! $existingUser->vendor_onboarding_completed_at) {
                    return redirect()->route('vendor.onboarding.welcome');
                }

                return redirect()->route('vendor.payment');
            }

            if ($isIncompleteVendor) {
                return redirect()->route('vendor.register')
                    ->withErrors(['email' => __('An account with this email already exists and has pending verification.')])
                    ->with('vendor_existing_login_url', route('login', ['intent' => 'vendor']))
                    ->withInput($request->except(['password', 'password_confirmation']));
            }

            return redirect()->route('vendor.register')
                ->withErrors(['email' => __('validation.unique', ['attribute' => __('email')])])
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
    public function showPaymentForm(Request $request): View|RedirectResponse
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

        $requestedMethod = strtolower((string) $request->query('method', $request->session()->get('vendor_selected_payment_method', 'telebirr')));
        $selectedMethod = in_array($requestedMethod, ['telebirr', 'cbe', 'chapa'], true) ? $requestedMethod : 'telebirr';
        $request->session()->put('vendor_selected_payment_method', $selectedMethod);

        $plans = Vendor::planOptions();
        $requestedPlan = strtolower((string) $request->query('plan', $vendor?->subscription_plan ?: $request->session()->get('vendor_selected_plan', 'monthly')));
        $selectedPlan = array_key_exists($requestedPlan, Vendor::plans()) ? $requestedPlan : 'monthly';
        $request->session()->put('vendor_selected_plan', $selectedPlan);

        return view('vendor.payment', [
            'selectedMethod' => $selectedMethod,
            'selectedPlan' => $selectedPlan,
            'plans' => $plans,
            'telebirr' => config('payments.telebirr', [
                'account_name' => 'Kindalem Tazeb Belete',
                'account_number' => '0919967772',
            ]),
            'cbe' => config('payments.cbe', [
                'bank_name' => 'Commercial Bank of Ethiopia',
                'account_name' => 'Kindalem Tazeb Belete',
                'account_number' => '1000774355654',
            ]),
        ]);
    }

    // ነጋዴው የክፍያ ትራንዛክሽን ቁጥር ሲልክ
    public function submitPayment(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user->role !== 'vendor') {
            abort(403, 'Only vendor accounts can submit vendor payment details.');
        }

        $hasExplicitMethod = $request->filled('payment_method');
        $method = strtolower((string) $request->input('payment_method', 'telebirr'));
        $planKeys = array_keys(Vendor::plans());

        $validated = $request->validate([
            'subscription_plan' => ['nullable', 'string', Rule::in($planKeys)],
            'payment_method' => ['nullable', 'string', Rule::in(['telebirr', 'cbe', 'chapa'])],
            'transaction_id' => ['nullable', 'string', 'max:255'],
            'payment_screenshot' => [
                Rule::requiredIf(fn (): bool => $hasExplicitMethod && in_array($method, ['telebirr', 'cbe'], true)),
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],
        ]);

        $planConfig = Vendor::planConfig($validated['subscription_plan'] ?? $request->session()->get('vendor_selected_plan', 'monthly'));
        $planKey = (string) $planConfig['key'];
        $planAmount = (int) $planConfig['amount'];

        $existingVendor = Vendor::where('user_id', $user->id)->first();

        if ($existingVendor && $existingVendor->status === 'approved') {
            return redirect()->route('vendor.dashboard')
                ->with('success', __('Your vendor account is already approved.'));
        }

        $transactionId = filled($validated['transaction_id'] ?? null)
            ? trim((string) $validated['transaction_id'])
            : ($method === 'chapa'
                ? 'CHAPA-'.strtoupper(Str::random(10))
                : 'SCREENSHOT-'.now()->format('YmdHis'));

        $screenshotPath = $existingVendor?->payment_screenshot_path;
        if ($request->hasFile('payment_screenshot')) {
            $screenshotPath = $request->file('payment_screenshot')->store('vendor-payments', 'public');
        }

        DB::transaction(function () use ($user, $method, $transactionId, $screenshotPath, $planKey, $planAmount) {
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
                    'transaction_id' => $transactionId,
                    'payment_method' => $method,
                    'payment_screenshot_path' => $method === 'chapa' ? null : $screenshotPath,
                    'phone_e164' => $phoneE164 ?: null,
                    'country_code' => $user->vendor_phone_country_code,
                    'verification_method' => $verificationMethod,
                    'subscription_plan' => $planKey,
                    'plan_amount' => $planAmount,
                    'subscription_amount_etb' => $planAmount,
                    'status' => 'pending',
                ]
            );

            $user->update(['status' => 'pending']);
        });

        $request->session()->put('vendor_selected_payment_method', $method);
        $request->session()->put('vendor_selected_plan', $planKey);

        $flashMessage = $method === 'chapa'
            ? __('Chapa subscription payment submitted. Your account is now awaiting admin approval.')
            : __('Your payment proof has been submitted. Please wait for admin approval.');

        return redirect()->route('vendor.dashboard')
            ->with('success', $flashMessage);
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
