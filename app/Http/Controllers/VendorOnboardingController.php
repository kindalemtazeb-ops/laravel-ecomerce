<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VendorOnboardingController extends Controller
{
    private const COUNTRIES = [
        'Ethiopia',
        'Australia',
        'Austria',
        'Bangladesh',
        'Belgium',
        'Brazil',
        'Canada',
        'China',
        'Denmark',
        'Djibouti',
        'Egypt',
        'Eritrea',
        'Finland',
        'France',
        'Germany',
        'Ghana',
        'India',
        'Indonesia',
        'Ireland',
        'Israel',
        'Italy',
        'Japan',
        'Kenya',
        'Kuwait',
        'Malaysia',
        'Mexico',
        'Netherlands',
        'New Zealand',
        'Nigeria',
        'Norway',
        'Pakistan',
        'Philippines',
        'Poland',
        'Portugal',
        'Qatar',
        'Russia',
        'Saudi Arabia',
        'Singapore',
        'Somalia',
        'South Africa',
        'South Korea',
        'Spain',
        'Sri Lanka',
        'Sudan',
        'Sweden',
        'Switzerland',
        'Tanzania',
        'Thailand',
        'Turkey',
        'Uganda',
        'United Arab Emirates',
        'United Kingdom',
        'United States',
        'Yemen',
    ];

    private const BUSINESS_TYPES = [
        'individual' => "Individual (I don't have a registered business)",
        'privately_owned' => 'Privately-owned business',
        'state_owned' => 'State-owned business',
        'publicly_listed' => 'Publicly-listed business',
        'charity' => 'Charity',
    ];

    private const PRODUCT_TYPES = [
        'own_brand' => 'Products branded by my business',
        'other_brand' => 'Products branded by another business',
        'generic_or_local' => 'Non-branded generic products / Local crafts',
        'none_yet' => "I don't have any products to sell yet",
    ];

    public function welcome(Request $request): View|RedirectResponse
    {
        $user = $this->vendor($request);

        if ($this->onboardingIsComplete($user)) {
            return redirect()->route('vendor.setup.index', ['step' => 'business-information']);
        }

        return view('vendor.onboarding.welcome', [
            'canResume' => $user->vendor_onboarding_agreed_at !== null,
        ]);
    }

    public function start(Request $request): RedirectResponse
    {
        $user = $this->vendor($request);

        if ($this->onboardingIsComplete($user)) {
            return redirect()->route('vendor.payment');
        }

        return redirect()->route(
            $user->vendor_onboarding_agreed_at
                ? $this->resumeRoute($user)
                : 'vendor.onboarding.agreement',
        );
    }

    public function agreement(Request $request): View|RedirectResponse
    {
        $user = $this->vendor($request);

        if ($this->onboardingIsComplete($user)) {
            return redirect()->route('vendor.payment');
        }

        if ($user->vendor_onboarding_agreed_at) {
            return redirect()->route($this->resumeRoute($user));
        }

        return view('vendor.onboarding.agreement');
    }

    public function agree(Request $request): RedirectResponse
    {
        $user = $this->vendor($request);

        if ($redirect = $this->redirectIfComplete($user)) {
            return $redirect;
        }

        $request->validate([
            'agreement' => ['accepted'],
        ]);

        $user->forceFill([
            'vendor_onboarding_agreed_at' => $user->vendor_onboarding_agreed_at ?? now(),
            'vendor_onboarding_step' => max(1, (int) $user->vendor_onboarding_step),
        ])->save();

        return redirect()->route('vendor.onboarding.location');
    }

    public function location(Request $request): View|RedirectResponse
    {
        $user = $this->vendor($request);

        if ($redirect = $this->redirectIfComplete($user)) {
            return $redirect;
        }

        if ($redirect = $this->redirectIfNotAgreed($user)) {
            return $redirect;
        }

        return view('vendor.onboarding.location', [
            'countries' => self::COUNTRIES,
            'country' => $user->vendor_onboarding_country ?? 'Ethiopia',
        ]);
    }

    public function saveLocation(Request $request): RedirectResponse
    {
        $user = $this->vendor($request);

        if ($redirect = $this->redirectIfComplete($user)) {
            return $redirect;
        }

        if ($redirect = $this->redirectIfNotAgreed($user)) {
            return $redirect;
        }

        $validated = $request->validate([
            'country' => ['required', 'string', Rule::in(self::COUNTRIES)],
        ]);

        $saveAndExit = $request->boolean('save_exit');
        $user->forceFill([
            'vendor_onboarding_country' => $validated['country'],
            'vendor_onboarding_step' => $saveAndExit ? 1 : 2,
        ])->save();

        if ($saveAndExit) {
            return $this->savedAndExit();
        }

        return redirect()->route('vendor.onboarding.business-type');
    }

    public function businessType(Request $request): View|RedirectResponse
    {
        $user = $this->vendor($request);

        if ($redirect = $this->redirectIfComplete($user)) {
            return $redirect;
        }

        if ($redirect = $this->redirectIfNotAgreed($user)) {
            return $redirect;
        }

        if (! $user->vendor_onboarding_country) {
            return redirect()->route('vendor.onboarding.location');
        }

        return view('vendor.onboarding.business-type', [
            'businessTypes' => self::BUSINESS_TYPES,
            'businessType' => $user->vendor_onboarding_business_type,
        ]);
    }

    public function saveBusinessType(Request $request): RedirectResponse
    {
        $user = $this->vendor($request);

        if ($redirect = $this->redirectIfComplete($user)) {
            return $redirect;
        }

        if ($redirect = $this->redirectIfNotAgreed($user)) {
            return $redirect;
        }

        if (! $user->vendor_onboarding_country) {
            return redirect()->route('vendor.onboarding.location');
        }

        $validated = $request->validate([
            'business_type' => ['required', 'string', Rule::in(array_keys(self::BUSINESS_TYPES))],
        ]);

        $saveAndExit = $request->boolean('save_exit');
        $user->forceFill([
            'vendor_onboarding_business_type' => $validated['business_type'],
            'vendor_onboarding_step' => $saveAndExit ? 2 : 3,
        ])->save();

        if ($saveAndExit) {
            return $this->savedAndExit();
        }

        return redirect()->route('vendor.onboarding.product-types');
    }

    public function productTypes(Request $request): View|RedirectResponse
    {
        $user = $this->vendor($request);

        if ($redirect = $this->redirectIfComplete($user)) {
            return $redirect;
        }

        if ($redirect = $this->redirectIfNotAgreed($user)) {
            return $redirect;
        }

        if (! $user->vendor_onboarding_country) {
            return redirect()->route('vendor.onboarding.location');
        }

        if (! $user->vendor_onboarding_business_type) {
            return redirect()->route('vendor.onboarding.business-type');
        }

        return view('vendor.onboarding.product-types', [
            'productTypes' => self::PRODUCT_TYPES,
            'selectedProductTypes' => $user->vendor_onboarding_product_types ?? [],
        ]);
    }

    public function saveProductTypes(Request $request): RedirectResponse
    {
        $user = $this->vendor($request);

        if ($redirect = $this->redirectIfComplete($user)) {
            return $redirect;
        }

        if ($redirect = $this->redirectIfNotAgreed($user)) {
            return $redirect;
        }

        if (! $user->vendor_onboarding_country) {
            return redirect()->route('vendor.onboarding.location');
        }

        if (! $user->vendor_onboarding_business_type) {
            return redirect()->route('vendor.onboarding.business-type');
        }

        $validated = $request->validate([
            'product_types' => ['required', 'array', 'min:1', 'max:4'],
            'product_types.*' => ['required', 'string', 'distinct', Rule::in(array_keys(self::PRODUCT_TYPES))],
        ]);

        if (in_array('none_yet', $validated['product_types'], true) && count($validated['product_types']) > 1) {
            // "No products yet" is an alternative to, not a supplement for, product categories.
            return back()->withErrors([
                'product_types' => 'Choose "I don\'t have any products to sell yet" on its own.',
            ])->withInput();
        }

        $saveAndExit = $request->boolean('save_exit');
        $user->forceFill([
            'vendor_onboarding_product_types' => $validated['product_types'],
            'vendor_onboarding_step' => $saveAndExit ? 3 : 4,
        ])->save();

        if ($saveAndExit) {
            return $this->savedAndExit();
        }

        return redirect()->route('vendor.onboarding.summary');
    }

    public function summary(Request $request): View|RedirectResponse
    {
        $user = $this->vendor($request);

        if ($redirect = $this->redirectIfComplete($user)) {
            return $redirect;
        }

        if ($redirect = $this->redirectIfNotAgreed($user)) {
            return $redirect;
        }

        if (! $user->vendor_onboarding_country) {
            return redirect()->route('vendor.onboarding.location');
        }

        if (! $user->vendor_onboarding_business_type) {
            return redirect()->route('vendor.onboarding.business-type');
        }

        $selectedProductTypes = $user->vendor_onboarding_product_types ?? [];

        if ($selectedProductTypes === []) {
            return redirect()->route('vendor.onboarding.product-types');
        }

        return view('vendor.onboarding.summary', [
            'country' => $user->vendor_onboarding_country,
            'businessType' => self::BUSINESS_TYPES[$user->vendor_onboarding_business_type] ?? '',
            'selectedProductTypes' => array_values(array_intersect_key(
                self::PRODUCT_TYPES,
                array_flip($selectedProductTypes),
            )),
        ]);
    }

    public function complete(Request $request): RedirectResponse
    {
        $user = $this->vendor($request);

        if ($redirect = $this->redirectIfComplete($user)) {
            return $redirect;
        }

        if ($redirect = $this->redirectIfNotAgreed($user)) {
            return $redirect;
        }

        if (! $user->vendor_onboarding_country) {
            return redirect()->route('vendor.onboarding.location');
        }

        if (! $user->vendor_onboarding_business_type) {
            return redirect()->route('vendor.onboarding.business-type');
        }

        if (($user->vendor_onboarding_product_types ?? []) === []) {
            return redirect()->route('vendor.onboarding.product-types');
        }

        $user->forceFill([
            'vendor_onboarding_completed_at' => now(),
            'vendor_onboarding_step' => 5,
        ])->save();

        return redirect()->route('vendor.setup.index', ['step' => 'business-information'])
            ->with('success', 'Seller onboarding is complete. Continue with your account information.');
    }

    public function exit(Request $request): RedirectResponse
    {
        $user = $this->vendor($request);

        if ($redirect = $this->redirectIfComplete($user)) {
            return $redirect;
        }

        return $this->savedAndExit();
    }

    private function vendor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role === 'vendor', 403);

        return $user;
    }

    private function onboardingIsComplete(User $user): bool
    {
        return $user->vendor_onboarding_completed_at !== null
            || Vendor::where('user_id', $user->id)->exists();
    }

    private function redirectIfNotAgreed(User $user): ?RedirectResponse
    {
        if (! $user->vendor_onboarding_agreed_at) {
            return redirect()->route('vendor.onboarding.agreement');
        }

        return null;
    }

    private function redirectIfComplete(User $user): ?RedirectResponse
    {
        if ($this->onboardingIsComplete($user)) {
            if ($user->vendor_onboarding_completed_at && ! $user->vendor_business_information_completed_at) {
                return redirect()->route('vendor.setup.index', ['step' => 'business-information']);
            }

            if ($user->vendor_onboarding_completed_at && ! $user->vendor_primary_contact_completed_at) {
                return redirect()->route('vendor.setup.index', ['step' => 'primary-contact']);
            }

            return redirect()->route('vendor.payment');
        }

        return null;
    }

    private function resumeRoute(User $user): string
    {
        return match ((int) $user->vendor_onboarding_step) {
            1 => 'vendor.onboarding.location',
            2 => 'vendor.onboarding.business-type',
            3 => 'vendor.onboarding.product-types',
            4 => 'vendor.onboarding.summary',
            default => match (true) {
                ! $user->vendor_onboarding_country => 'vendor.onboarding.location',
                ! $user->vendor_onboarding_business_type => 'vendor.onboarding.business-type',
                ($user->vendor_onboarding_product_types ?? []) === [] => 'vendor.onboarding.product-types',
                default => 'vendor.onboarding.summary',
            },
        };
    }

    private function savedAndExit(): RedirectResponse
    {
        return redirect()->route('vendor.onboarding.welcome')
            ->with('success', 'Your onboarding progress has been saved. Resume whenever you are ready.');
    }
}
