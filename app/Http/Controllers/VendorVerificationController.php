<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\ValidPhoneNumber;
use App\Services\SmsService;
use App\Services\VendorVerificationService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VendorVerificationController extends Controller
{
    public function showEmail(Request $request): View|RedirectResponse
    {
        $user = $this->vendor($request);

        if ($user->hasVerifiedEmail()) {
            return $this->nextStep($user);
        }

        return view('vendor.verification.email', [
            'email' => $user->email,
            'codeAvailable' => $user->vendor_email_otp_hash !== null
                && $user->vendor_email_otp_expires_at?->isFuture(),
        ]);
    }

    public function verifyEmail(Request $request, VendorVerificationService $verification): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $user = $this->vendor($request);

        if (! $verification->verifyEmailCode($user, (string) $request->input('code'))) {
            $error = __('That code is invalid or expired. Request a new code and try again.');

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $error,
                    'errors' => ['code' => [$error]],
                ], 422);
            }

            return back()->withErrors([
                'code' => $error,
            ]);
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        $redirectUrl = route('vendor.verification.phone');

        if ($request->expectsJson()) {
            return response()->json([
                'verified' => true,
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect($redirectUrl)
            ->with('success', __('Email verified. Add a mobile number to continue.'));
    }

    public function resendEmail(Request $request, VendorVerificationService $verification): RedirectResponse
    {
        $user = $this->vendor($request);

        if ($user->hasVerifiedEmail()) {
            return $this->nextStep($user);
        }

        $verification->issueEmailCode($user);

        return redirect()->route('vendor.verification.email')
            ->with('success', __('A new verification code has been sent to your email.'));
    }

    public function showChangeEmailForm(Request $request): View|RedirectResponse
    {
        $user = $this->vendor($request);

        if ($user->hasVerifiedEmail()) {
            return $this->nextStep($user);
        }

        return view('vendor.verification.email-change', ['email' => $user->email]);
    }

    public function changeEmail(Request $request, VendorVerificationService $verification): RedirectResponse
    {
        $user = $this->vendor($request);

        if ($user->hasVerifiedEmail()) {
            return $this->nextStep($user);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $user->forceFill([
            'email' => $validated['email'],
            'email_verified_at' => null,
            'vendor_email_otp_hash' => null,
            'vendor_email_otp_expires_at' => null,
            'vendor_email_otp_attempts' => 0,
            'vendor_phone_country_code' => null,
            'vendor_phone_number' => null,
            'vendor_phone_verified_at' => null,
            'vendor_phone_otp_hash' => null,
            'vendor_phone_otp_expires_at' => null,
            'vendor_phone_otp_attempts' => 0,
            'two_factor_verified' => false,
            'two_factor_method' => null,
            'two_factor_secret' => null,
            'two_factor_otp_hash' => null,
            'two_factor_otp_expires_at' => null,
            'two_factor_otp_attempts' => 0,
        ])->save();

        $verification->issueEmailCode($user);

        return redirect()->route('vendor.verification.email')
            ->with('success', __('Your email was updated. A new verification code has been sent.'));
    }

    public function showPhone(Request $request): View|RedirectResponse
    {
        $user = $this->vendor($request);

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('vendor.verification.email');
        }

        if ($user->vendor_phone_verified_at) {
            return redirect()->route('vendor.onboarding.welcome');
        }

        return view('vendor.verification.phone', [
            'countryCodes' => config('countries.dial_codes', []),
            'phoneCountryCode' => $user->vendor_phone_country_code ?? '+251',
            'phoneNumber' => $user->vendor_phone_number,
        ]);
    }

    public function sendPhoneCode(Request $request, VendorVerificationService $verification, SmsService $sms): RedirectResponse
    {
        $user = $this->vendor($request);

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('vendor.verification.email');
        }

        if ($user->vendor_phone_verified_at) {
            return redirect()->route('vendor.onboarding.welcome');
        }

        $validated = $request->validate([
            'country_code' => [
                'required',
                'string',
                Rule::in(array_column(config('countries.dial_codes', []), 'code')),
            ],
            'phone' => ['required', 'string', 'max:20', new ValidPhoneNumber($request->input('country_code'))],
            'channel' => ['nullable', 'string', Rule::in(['both', 'sms', 'email'])],
        ]);

        $channel = $validated['channel'] ?? 'both';
        $normalizedE164 = $sms->normalizePhoneNumber($validated['phone'], $validated['country_code']);

        $user->forceFill([
            'vendor_phone_country_code' => $validated['country_code'],
            'vendor_phone_number' => $validated['phone'],
            'vendor_phone_verified_at' => null,
            'vendor_phone_otp_hash' => null,
            'vendor_phone_otp_expires_at' => null,
            'vendor_phone_otp_attempts' => 0,
            'two_factor_verified' => false,
            'two_factor_method' => null,
            'two_factor_secret' => null,
            'two_factor_otp_hash' => null,
            'two_factor_otp_expires_at' => null,
            'two_factor_otp_attempts' => 0,
        ])->save();

        $request->session()->put('vendor_phone_channel', $channel);
        $request->session()->put('vendor_phone_e164', $normalizedE164);

        $code = $verification->issuePhoneCode($user, $channel);

        if ($code === null) {
            return back()->withErrors([
                'phone' => __('SMS delivery is not configured for this environment. Please contact support to complete phone verification.'),
            ]);
        }

        $flashMessage = $channel === 'email'
            ? __('A verification code has been sent to your email.')
            : __('A verification code has been sent to your mobile number.');

        return redirect()->route('vendor.verification.phone-code')
            ->with('success', $flashMessage);
    }

    public function showPhoneCode(Request $request, SmsService $sms): View|RedirectResponse
    {
        $user = $this->vendor($request);

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('vendor.verification.email');
        }

        if ($user->vendor_phone_verified_at) {
            return redirect()->route('vendor.onboarding.welcome');
        }

        if (! $user->vendor_phone_number) {
            return redirect()->route('vendor.verification.phone');
        }

        $e164 = $sms->normalizePhoneNumber((string) $user->vendor_phone_number, $user->vendor_phone_country_code);

        return view('vendor.verification.phone-code', [
            'phone' => $e164 ?: ($user->vendor_phone_country_code.' '.$user->vendor_phone_number),
            'email' => $user->email,
            'channel' => (string) $request->session()->get('vendor_phone_channel', 'both'),
        ]);
    }

    public function verifyPhoneCode(Request $request, VendorVerificationService $verification): RedirectResponse
    {
        $cleanCode = preg_replace('/\D+/', '', (string) $request->input('code')) ?? '';
        $request->merge(['code' => $cleanCode]);

        $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $user = $this->vendor($request);
        $user->refresh();

        if (! $user->hasVerifiedEmail() || ! $user->vendor_phone_number || $user->vendor_phone_verified_at) {
            return back()->withErrors([
                'code' => __('No active phone verification session was found. Request a new code and try again.'),
            ]);
        }

        $result = $verification->verifyPhoneCodeWithReason($user, $cleanCode);

        if (! $result['verified']) {
            $message = match ($result['reason']) {
                'expired' => __('Your verification code has expired. Click Resend code to get a new one.'),
                'too_many_attempts' => __('Too many incorrect attempts. Click Resend code to request a fresh code.'),
                'missing_otp' => __('No active verification code was found. Click Resend code to generate a new one.'),
                default => __('The verification code did not match. Check the latest code and try again.'),
            };

            return back()->withErrors([
                'code' => $message,
            ]);
        }

        $user->forceFill([
            'vendor_phone_verified_at' => now(),
            'two_factor_verified' => true,
            'two_factor_method' => $user->two_factor_method ?: 'mobile',
        ])->save();

        return $this->afterVerificationRedirect($user)
            ->with('success', __('Mobile number verified. Continue with seller onboarding.'));
    }

    public function resendPhoneCode(Request $request, VendorVerificationService $verification): RedirectResponse
    {
        $user = $this->vendor($request);

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('vendor.verification.email');
        }

        if (! $user->vendor_phone_number || $user->vendor_phone_verified_at) {
            return redirect()->route('vendor.verification.phone');
        }

        $channel = (string) $request->input('channel', $request->session()->get('vendor_phone_channel', 'both'));
        if (! in_array($channel, ['both', 'sms', 'email'], true)) {
            $channel = 'both';
        }
        $request->session()->put('vendor_phone_channel', $channel);

        $code = $verification->issuePhoneCode($user, $channel);

        if ($code === null) {
            return back()->withErrors([
                'code' => __('SMS delivery is not configured for this environment. Please contact support.'),
            ]);
        }

        return redirect()->route('vendor.verification.phone-code')
            ->with('success', __('A new verification code has been sent.'));
    }

    public function showTwoFactor(Request $request): View|RedirectResponse
    {
        $user = $this->vendor($request);

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('vendor.verification.email');
        }

        if (! $user->vendor_phone_verified_at) {
            return redirect()->route('vendor.verification.phone');
        }

        if ($user->two_factor_verified) {
            return redirect()->route('vendor.onboarding.welcome');
        }

        return view('vendor.verification.two-factor');
    }

    public function chooseTwoFactor(Request $request, VendorVerificationService $verification): RedirectResponse
    {
        $user = $this->vendor($request);

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('vendor.verification.email');
        }

        if (! $user->vendor_phone_verified_at) {
            return redirect()->route('vendor.verification.phone');
        }

        $validated = $request->validate([
            'method' => ['required', Rule::in(['mobile', 'authenticator'])],
        ]);

        if ($validated['method'] === 'mobile') {
            $user->forceFill([
                'two_factor_verified' => false,
                'two_factor_method' => 'mobile',
                'two_factor_secret' => null,
                'two_factor_otp_hash' => null,
                'two_factor_otp_expires_at' => null,
                'two_factor_otp_attempts' => 0,
            ])->save();

            $code = $verification->issueTwoFactorCode($user);

            if ($code === null) {
                return back()->withErrors([
                    'method' => __('SMS delivery is not configured for this environment. Please contact support.'),
                ]);
            }

            return redirect()->route('vendor.verification.two-factor-mobile')
                ->with('success', __('A 2-Step Verification code has been sent to your verified mobile number.'));
        }

        $secret = $verification->createAuthenticatorSecret();
        $user->forceFill([
            'two_factor_verified' => false,
            'two_factor_method' => 'authenticator',
            'two_factor_secret' => $secret,
            'two_factor_otp_hash' => null,
            'two_factor_otp_expires_at' => null,
            'two_factor_otp_attempts' => 0,
        ])->save();

        return redirect()->route('vendor.verification.authenticator');
    }

    public function showTwoFactorMobile(Request $request): View|RedirectResponse
    {
        $user = $this->vendor($request);

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('vendor.verification.email');
        }

        if (! $user->vendor_phone_verified_at) {
            return redirect()->route('vendor.verification.phone');
        }

        if ($user->two_factor_method !== 'mobile') {
            return redirect()->route('vendor.verification.two-factor');
        }

        return view('vendor.verification.two-factor-mobile', [
            'phone' => $user->vendor_phone_country_code.' '.$user->vendor_phone_number,
        ]);
    }

    public function resendTwoFactorCode(Request $request, VendorVerificationService $verification): RedirectResponse
    {
        $user = $this->vendor($request);

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('vendor.verification.email');
        }

        if (! $user->vendor_phone_verified_at) {
            return redirect()->route('vendor.verification.phone');
        }

        if ($user->two_factor_method !== 'mobile' || $user->two_factor_verified) {
            return redirect()->route('vendor.verification.two-factor');
        }

        $code = $verification->issueTwoFactorCode($user);

        if ($code === null) {
            return back()->withErrors([
                'code' => __('SMS delivery is not configured for this environment. Please contact support.'),
            ]);
        }

        return redirect()->route('vendor.verification.two-factor-mobile')
            ->with('success', __('A new 2-Step Verification code has been sent.'));
    }

    public function verifyTwoFactorCode(Request $request, VendorVerificationService $verification): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $user = $this->vendor($request);

        if (
            ! $user->hasVerifiedEmail()
            || ! $user->vendor_phone_verified_at
            || $user->two_factor_method !== 'mobile'
            || ! $verification->verifyTwoFactorCode($user, (string) $request->input('code'))
        ) {
            return back()->withErrors([
                'code' => __('That code is invalid or expired. Request a new code and try again.'),
            ]);
        }

        $user->forceFill(['two_factor_verified' => true])->save();

        return redirect()->route('vendor.onboarding.welcome')
            ->with('success', __('Security verification is complete. Continue with seller onboarding.'));
    }

    public function showAuthenticator(Request $request, VendorVerificationService $verification): View|RedirectResponse
    {
        $user = $this->vendor($request);

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('vendor.verification.email');
        }

        if (! $user->vendor_phone_verified_at) {
            return redirect()->route('vendor.verification.phone');
        }

        if ($user->two_factor_verified) {
            return redirect()->route('vendor.onboarding.welcome');
        }

        if ($user->two_factor_method !== 'authenticator' || ! $user->two_factor_secret) {
            return redirect()->route('vendor.verification.two-factor');
        }

        return view('vendor.verification.two-factor-authenticator', [
            'secret' => $user->two_factor_secret,
            'authenticatorUri' => $verification->authenticatorUri($user, $user->two_factor_secret),
        ]);
    }

    public function verifyAuthenticator(Request $request, VendorVerificationService $verification): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $user = $this->vendor($request);

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('vendor.verification.email');
        }

        if (! $user->vendor_phone_verified_at) {
            return redirect()->route('vendor.verification.phone');
        }

        if (
            $user->two_factor_method !== 'authenticator'
            || ! $user->two_factor_secret
            || ! $verification->verifyAuthenticatorCode($user, (string) $request->input('code'))
        ) {
            return back()->withErrors([
                'code' => __('That authenticator code is invalid. Check your device clock and try again.'),
            ]);
        }

        $user->forceFill(['two_factor_verified' => true])->save();

        return redirect()->route('vendor.onboarding.welcome')
            ->with('success', __('Security verification is complete. Continue with seller onboarding.'));
    }

    private function vendor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role === 'vendor', 403);

        return $user;
    }

    private function nextStep(User $user): RedirectResponse
    {
        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('vendor.verification.email');
        }

        if (! $user->vendor_phone_verified_at) {
            return redirect()->route('vendor.verification.phone');
        }

        return $this->afterVerificationRedirect($user);
    }

    private function afterVerificationRedirect(User $user): RedirectResponse
    {
        if (
            $user->vendor_onboarding_completed_at
            && $user->vendor_business_information_completed_at
            && $user->vendor_primary_contact_completed_at
        ) {
            return redirect()->route('vendor.payment');
        }

        return redirect()->route('vendor.onboarding.welcome');
    }
}
