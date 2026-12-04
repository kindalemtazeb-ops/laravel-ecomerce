<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class VendorSetupController extends Controller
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

    private const STEPS = [
        'business-information' => 'Business Information',
        'primary-contact' => 'Primary Contact',
        'payment-information' => 'Payment Information',
        'store-information' => 'Store Information',
        'review-submit' => 'Review and Submit',
        'bank-information' => 'Bank Information',
        'identity-verification' => 'Identity Verification',
        'track-progress' => 'Track Progress',
    ];

    public function index(Request $request): View|RedirectResponse
    {
        $user = $this->vendor($request);

        if (! $user->vendor_onboarding_completed_at) {
            return redirect()->route('vendor.onboarding.welcome');
        }

        $requestedStep = $request->query('step', 'business-information');
        $activeStep = is_string($requestedStep)
            && ($requestedStep === 'what-youll-need' || array_key_exists($requestedStep, self::STEPS))
            ? $requestedStep
            : 'business-information';
        $vendor = Vendor::where('user_id', $user->id)->first();

        return view('vendor.setup.index', [
            'user' => $user,
            'vendor' => $vendor,
            'activeStep' => $activeStep,
            'activeLabel' => $activeStep === 'what-youll-need' ? "What you'll need" : self::STEPS[$activeStep],
            'steps' => self::STEPS,
            'countries' => self::COUNTRIES,
            'businessInformationComplete' => $user->vendor_business_information_completed_at !== null,
            'licenseShowsAddress' => $user->vendor_license_shows_registered_address,
            'registeredCountry' => $user->vendor_registered_address_country
                ?? 'Ethiopia',
            'licenseName' => $user->vendor_business_license_name,
            'addressDocumentName' => $user->vendor_address_document_name,
        ]);
    }

    public function saveBusinessInformation(Request $request): RedirectResponse
    {
        $user = $this->vendor($request);
        abort_unless($user->vendor_onboarding_completed_at, 403);

        $validated = $request->validate([
            'company_registration_number' => ['nullable', 'string', 'max:100'],
            'business_name' => ['required', 'string', 'max:255'],
            'business_license' => [
                Rule::requiredIf(! $user->vendor_business_license_path),
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:10240',
            ],
            'license_shows_registered_address' => ['required', Rule::in(['yes', 'no'])],
            'address_document' => [
                Rule::requiredIf(
                    $request->input('license_shows_registered_address') === 'no'
                    && ! $user->vendor_address_document_path,
                ),
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:10240',
            ],
            'registered_address_country' => ['required', 'string', Rule::in(self::COUNTRIES)],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'region' => ['required', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:40'],
        ]);

        $oldLicensePath = $user->vendor_business_license_path;
        $oldAddressDocumentPath = $user->vendor_address_document_path;
        $license = $request->file('business_license');
        $addressDocument = $request->file('address_document');
        $licensePath = $license
            ? $license->store('vendor-business-documents/'.$user->id, 'local')
            : $oldLicensePath;

        if (! is_string($licensePath)) {
            throw new RuntimeException('Unable to securely store the business license document.');
        }

        $addressDocumentPath = $validated['license_shows_registered_address'] === 'no'
            ? ($addressDocument
                ? $addressDocument->store('vendor-business-documents/'.$user->id, 'local')
                : $oldAddressDocumentPath)
            : null;

        if (! is_string($addressDocumentPath) && $validated['license_shows_registered_address'] === 'no') {
            if ($license && $licensePath !== $oldLicensePath) {
                Storage::disk('local')->delete($licensePath);
            }

            throw new RuntimeException('Unable to securely store the registered address document.');
        }

        $user->forceFill([
            'vendor_company_registration_number' => $validated['company_registration_number'] ?? null,
            'vendor_business_name' => $validated['business_name'],
            'vendor_business_license_path' => $licensePath,
            'vendor_business_license_name' => $license?->getClientOriginalName()
                ?? $user->vendor_business_license_name,
            'vendor_address_document_path' => $addressDocumentPath,
            'vendor_address_document_name' => $validated['license_shows_registered_address'] === 'no'
                ? ($addressDocument?->getClientOriginalName() ?? $user->vendor_address_document_name)
                : null,
            'vendor_license_shows_registered_address' => $validated['license_shows_registered_address'] === 'yes',
            'vendor_registered_address_country' => $validated['registered_address_country'],
            'vendor_registered_address_line_1' => $validated['address_line_1'],
            'vendor_registered_address_line_2' => $validated['address_line_2'] ?? null,
            'vendor_registered_address_city' => $validated['city'],
            'vendor_registered_address_region' => $validated['region'],
            'vendor_registered_address_postal_code' => $validated['postal_code'] ?? null,
            'vendor_business_information_completed_at' => now(),
        ])->save();

        $pathsToDelete = array_filter([
            $oldLicensePath !== $licensePath ? $oldLicensePath : null,
            $oldAddressDocumentPath !== $addressDocumentPath ? $oldAddressDocumentPath : null,
        ]);

        if ($pathsToDelete !== []) {
            Storage::disk('local')->delete($pathsToDelete);
        }

        return redirect()->route('vendor.payment')
            ->with('success', 'Business information saved. Continue with your seller subscription payment.');
    }

    private function vendor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role === 'vendor', 403);

        return $user;
    }
}
