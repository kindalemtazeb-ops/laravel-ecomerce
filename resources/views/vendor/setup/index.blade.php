<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#f8fafc">
        <title>Account setup - HabeshaCart Seller Center</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased">
        <div class="min-h-screen lg:grid lg:grid-cols-[17rem_minmax(0,1fr)]">
            <aside class="border-b border-slate-200 bg-white lg:min-h-screen lg:border-b-0 lg:border-r">
                <div class="flex items-center justify-between gap-3 px-5 py-5 lg:block lg:px-6 lg:py-7">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 hover:text-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <span aria-hidden="true">←</span> Home
                    </a>
                    <a href="{{ route('home') }}" class="rounded text-lg font-black tracking-tight text-slate-950 lg:mt-6 lg:inline-flex" aria-label="HabeshaCart home">
                        HABESHA<span class="text-amber-500">CART</span>
                    </a>
                    <div class="mt-3">
                        @include('layouts.language-switcher')
                    </div>
                </div>

                <div class="px-5 pb-5 lg:px-6">
                    <h1 class="text-xl font-extrabold text-slate-950">Account setup</h1>
                    <a href="{{ route('vendor.setup.index', ['step' => 'what-youll-need']) }}"
                        @if ($activeStep === 'what-youll-need') aria-current="step" @endif
                        class="mt-4 flex items-center justify-between gap-2 rounded-lg border px-3 py-3 text-sm font-semibold {{ $activeStep === 'what-youll-need' ? 'border-indigo-300 bg-indigo-50 text-indigo-800' : 'border-slate-200 text-slate-700 hover:border-indigo-300 hover:bg-indigo-50' }}">
                        <span class="flex items-center gap-2">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full border-2 {{ $activeStep === 'what-youll-need' ? 'border-indigo-600 bg-white text-indigo-700' : 'border-emerald-600 bg-emerald-600 text-white' }}" aria-hidden="true">✓</span>
                            What you'll need
                        </span>
                        @if ($user->vendor_onboarding_completed_at)
                            <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800">Reviewed</span>
                        @endif
                    </a>

                    <div class="mt-6">
                        <h2 class="mb-3 text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Account information</h2>
                        <nav aria-label="Account information steps" class="grid gap-1">
                            @foreach ($steps as $stepKey => $stepLabel)
                                @php($isActive = $activeStep === $stepKey)
                                @php($isBusinessComplete = $stepKey === 'business-information' && $businessInformationComplete)
                                @php($isPrimaryContactComplete = $stepKey === 'primary-contact' && $primaryContactComplete)
                                @php($isStepComplete = $isBusinessComplete || $isPrimaryContactComplete)
                                <a href="{{ route('vendor.setup.index', ['step' => $stepKey]) }}"
                                    @if ($isActive) aria-current="step" @endif
                                    class="group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition {{ $isActive ? 'bg-indigo-50 font-bold text-indigo-800' : 'text-slate-700 hover:bg-slate-100' }}">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 text-xs font-bold {{ $isActive ? 'border-indigo-600 bg-white text-indigo-700 ring-2 ring-indigo-100' : ($isStepComplete ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-slate-500') }}">
                                        @if ($isStepComplete)
                                            <span aria-label="Completed">✓</span>
                                        @else
                                            {{ $loop->iteration }}
                                        @endif
                                    </span>
                                    <span>{{ $stepLabel }}</span>
                                </a>
                            @endforeach
                        </nav>
                    </div>

                    <section class="mt-7 border-t border-slate-200 pt-5" aria-labelledby="seller-resources-heading">
                        <h2 id="seller-resources-heading" class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Resources</h2>
                        <div class="mt-3 grid gap-2">
                            <a href="{{ route('vendor.setup.index', ['step' => 'what-youll-need']) }}" class="rounded-lg border border-slate-200 bg-slate-50 p-3 transition hover:border-indigo-300 hover:bg-indigo-50">
                                <span class="block text-sm font-bold text-slate-800">Learn to sell</span>
                                <span class="mt-1 block text-xs leading-5 text-slate-600">Review the HabeshaCart seller setup checklist.</span>
                            </a>
                            <a href="{{ route('vendor.setup.index', ['step' => 'primary-contact']) }}#habeshacart-seller-tips" class="rounded-lg border border-slate-200 bg-slate-50 p-3 transition hover:border-indigo-300 hover:bg-indigo-50">
                                <span class="block text-sm font-bold text-slate-800">Hand picked for you!</span>
                                <span class="mt-1 block text-xs leading-5 text-slate-600">Tips for clear identity and address documents.</span>
                            </a>
                        </div>
                    </section>
                </div>
            </aside>

            <main class="min-w-0 px-4 py-6 sm:px-7 sm:py-9 lg:px-10 lg:py-10">
                <div class="mx-auto grid w-full max-w-5xl gap-5">
                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                            <p class="text-xs font-bold uppercase tracking-[0.14em] text-indigo-700">Seller account setup</p>
                            <h2 class="mt-1 text-2xl font-extrabold text-slate-950 sm:text-3xl">{{ $activeLabel }}</h2>
                            </div>
                            <div class="shrink-0">
                                @include('layouts.language-switcher')
                            </div>
                        </div>
                        <div class="flex items-center gap-2 text-sm text-slate-600">
                            <span class="h-2.5 w-2.5 rounded-full {{ $activeStepComplete ? 'bg-emerald-500' : 'bg-indigo-600' }}"></span>
                            {{ $activeStep === 'what-youll-need'
                                ? 'Reviewed'
                                : ($activeStepComplete
                                    ? ($activeStep === 'business-information' ? 'Business information saved' : 'Primary contact saved')
                                    : 'Step '.$activeStepNumber.' of '.count($steps)) }}
                        </div>
                    </div>

                    @if (session('success'))
                        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                            {{ session('success') }}
                        </div>
                    @endif
                    @if (session('error'))
                        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                            {{ session('error') }}
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                            Please review the highlighted information and try again.
                        </div>
                    @endif

                    @if ($activeStep === 'what-youll-need')
                        <section class="grid gap-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-[0.14em] text-indigo-700">Account setup</p>
                                <h3 class="mt-1 text-xl font-extrabold text-slate-950">What you'll need</h3>
                                <p class="mt-2 text-sm leading-6 text-slate-600">Have these details ready as you complete your HabeshaCart seller account setup.</p>
                            </div>
                            <ul class="grid gap-3 text-sm leading-6 text-slate-700">
                                <li class="rounded-lg border border-slate-200 p-4"><strong>Valid identification:</strong> Kebele ID, Fayda ID, or passport.</li>
                                <li class="rounded-lg border border-slate-200 p-4"><strong>Business documents:</strong> company registration number and a clear license or address document.</li>
                                <li class="rounded-lg border border-slate-200 p-4"><strong>Payment readiness:</strong> Telebirr, Chapa, or CBE Birr for the 500 ETB seller subscription.</li>
                                <li class="rounded-lg border border-slate-200 p-4"><strong>Bank or mobile money details:</strong> keep your payout account information available for the next setup steps.</li>
                                <li class="rounded-lg border border-slate-200 p-4"><strong>Active mobile phone:</strong> keep your verified number available for account updates.</li>
                            </ul>
                            <a href="{{ route('vendor.setup.index', ['step' => 'business-information']) }}" class="inline-flex min-h-11 w-fit items-center justify-center rounded-full border border-amber-400 bg-amber-300 px-7 py-2.5 font-extrabold text-slate-950 hover:bg-amber-400">Continue to Business Information</a>
                        </section>
                    @elseif ($activeStep === 'business-information')
                        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                            <div class="border-b border-slate-200 px-5 py-5 sm:px-7">
                                <h3 class="text-lg font-extrabold text-slate-950">Upload documents for business information</h3>
                                <p class="mt-1 text-sm leading-6 text-slate-600">Add your business license and confirm the address shown on your document.</p>
                            </div>

                            <form id="business-information-form" method="POST" action="{{ route('vendor.setup.business-information.save') }}" enctype="multipart/form-data" class="grid gap-6 px-5 py-6 sm:px-7">
                                @csrf

                                <div class="grid gap-2">
                                    <label for="business_license" class="text-sm font-bold text-slate-800">Business License</label>
                                    <div data-document-upload class="rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 p-5 text-center transition hover:border-indigo-400 hover:bg-indigo-50/40">
                                        <input id="business_license" name="business_license" type="file" accept=".pdf,.jpg,.jpeg,.png" class="sr-only" @if (! $licenseName) required @endif>
                                        <p class="text-sm font-semibold text-slate-800">Drag and drop your business license here</p>
                                        <p class="mt-1 text-xs text-slate-500">PDF, JPG, JPEG, or PNG · Maximum 10 MB</p>
                                        <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
                                            <button type="button" data-document-change="business_license" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-700 shadow-sm hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">Select files</button>
                                            <span data-document-filename="business_license" class="max-w-full break-all text-sm font-semibold text-slate-700">
                                                {{ old('business_license') ? '' : ($licenseName ?? 'No file selected') }}
                                            </span>
                                        </div>
                                        <img data-document-preview="business_license" alt="Selected business license preview" class="hidden max-h-56 max-w-full rounded-lg border border-slate-200 object-contain">
                                    </div>
                                    @error('business_license')
                                        <p class="text-sm font-semibold text-rose-700">{{ $message }}</p>
                                    @enderror
                                </div>

                                <fieldset class="grid gap-3">
                                    <legend class="text-sm font-bold text-slate-800">Does this document show your registered business address?</legend>
                                    @foreach (['yes' => 'Yes, it shows my registered business address', 'no' => 'No, I will provide a separate address document'] as $value => $label)
                                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-4 transition hover:border-indigo-300 has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50">
                                            <input type="radio" name="license_shows_registered_address" value="{{ $value }}" required
                                                @checked(old('license_shows_registered_address', $licenseShowsAddress === null ? null : ($licenseShowsAddress ? 'yes' : 'no')) === $value)
                                                class="mt-1 border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                            <span class="text-sm font-semibold leading-6 text-slate-800">{{ $label }}</span>
                                        </label>
                                    @endforeach
                                    @error('license_shows_registered_address')
                                        <p class="text-sm font-semibold text-rose-700">{{ $message }}</p>
                                    @enderror
                                </fieldset>

                                <div data-address-document-panel data-has-existing-document="{{ $addressDocumentName ? 'true' : 'false' }}" class="grid gap-2 {{ old('license_shows_registered_address', $licenseShowsAddress === false ? 'no' : '') === 'no' ? '' : 'hidden' }}">
                                    <label for="address_document" class="text-sm font-bold text-slate-800">Registered address document</label>
                                    <div data-document-upload class="rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 p-5 text-center transition hover:border-indigo-400 hover:bg-indigo-50/40">
                                        <input id="address_document" name="address_document" type="file" accept=".pdf,.jpg,.jpeg,.png" class="sr-only" @if ($addressDocumentName === null && old('license_shows_registered_address') === 'no') required @endif>
                                        <p class="text-sm font-semibold text-slate-800">Drag and drop your address document here</p>
                                        <p class="mt-1 text-xs text-slate-500">PDF, JPG, JPEG, or PNG · Maximum 10 MB</p>
                                        <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
                                            <button type="button" data-document-change="address_document" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-700 shadow-sm hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">Select files</button>
                                            <span data-document-filename="address_document" class="max-w-full break-all text-sm font-semibold text-slate-700">{{ $addressDocumentName ?? 'No file selected' }}</span>
                                        </div>
                                    </div>
                                    <img data-document-preview="address_document" alt="Selected address document preview" class="hidden max-h-56 max-w-full rounded-lg border border-slate-200 object-contain">
                                    @error('address_document')
                                        <p class="text-sm font-semibold text-rose-700">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="grid gap-4 border-t border-slate-200 pt-6 sm:grid-cols-2">
                                    <div>
                                        <label for="company_registration_number" class="block text-sm font-bold text-slate-800">Company Registration Number</label>
                                        <input id="company_registration_number" name="company_registration_number" type="text" maxlength="100" value="{{ old('company_registration_number', $user->vendor_company_registration_number) }}" autocomplete="off"
                                            class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        @error('company_registration_number')
                                            <p class="mt-1 text-sm font-semibold text-rose-700">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label for="business_name" class="block text-sm font-bold text-slate-800">Business name</label>
                                        <input id="business_name" name="business_name" type="text" maxlength="255" required value="{{ old('business_name', $user->vendor_business_name) }}" autocomplete="organization"
                                            class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        @error('business_name')
                                            <p class="mt-1 text-sm font-semibold text-rose-700">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                <fieldset class="grid gap-4 border-t border-slate-200 pt-6">
                                    <legend class="text-base font-extrabold text-slate-950">Registered business address</legend>
                                    <div>
                                        <label for="registered_address_country" class="block text-sm font-bold text-slate-800">Country</label>
                                        <select id="registered_address_country" name="registered_address_country" required class="mt-1 block w-full rounded-lg border-slate-300 bg-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                            @foreach ($countries as $country)
                                                <option value="{{ $country }}" @selected(old('registered_address_country', $registeredCountry) === $country)>{{ $country }}</option>
                                            @endforeach
                                        </select>
                                        @error('registered_address_country')
                                            <p class="mt-1 text-sm font-semibold text-rose-700">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label for="address_line_1" class="block text-sm font-bold text-slate-800">Address line 1</label>
                                        <input id="address_line_1" name="address_line_1" type="text" maxlength="255" required value="{{ old('address_line_1', $user->vendor_registered_address_line_1) }}" autocomplete="address-line1"
                                            class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        @error('address_line_1')
                                            <p class="mt-1 text-sm font-semibold text-rose-700">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label for="address_line_2" class="block text-sm font-bold text-slate-800">Address line 2 <span class="font-normal text-slate-500">(optional)</span></label>
                                        <input id="address_line_2" name="address_line_2" type="text" maxlength="255" value="{{ old('address_line_2', $user->vendor_registered_address_line_2) }}" autocomplete="address-line2"
                                            class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        @error('address_line_2')
                                            <p class="mt-1 text-sm font-semibold text-rose-700">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="grid gap-4 sm:grid-cols-3">
                                        <div>
                                            <label for="city" class="block text-sm font-bold text-slate-800">City/Town</label>
                                            <input id="city" name="city" type="text" maxlength="120" required value="{{ old('city', $user->vendor_registered_address_city) }}" autocomplete="address-level2"
                                                class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                            @error('city')
                                                <p class="mt-1 text-sm font-semibold text-rose-700">{{ $message }}</p>
                                            @enderror
                                        </div>
                                        <div>
                                            <label for="region" class="block text-sm font-bold text-slate-800">State/Region</label>
                                            <input id="region" name="region" type="text" maxlength="120" required value="{{ old('region', $user->vendor_registered_address_region) }}" autocomplete="address-level1"
                                                class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                            @error('region')
                                                <p class="mt-1 text-sm font-semibold text-rose-700">{{ $message }}</p>
                                            @enderror
                                        </div>
                                        <div>
                                            <label for="postal_code" class="block text-sm font-bold text-slate-800">Zip/Postal code <span class="font-normal text-slate-500">(optional)</span></label>
                                            <input id="postal_code" name="postal_code" type="text" maxlength="40" value="{{ old('postal_code', $user->vendor_registered_address_postal_code) }}" autocomplete="postal-code"
                                                class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                            @error('postal_code')
                                                <p class="mt-1 text-sm font-semibold text-rose-700">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>
                                </fieldset>

                                <div class="grid gap-2 border-t border-slate-200 pt-6">
                                    <h3 class="text-base font-extrabold text-slate-950">Phone number for verification</h3>
                                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                                        <p class="text-sm font-semibold text-slate-800">
                                            {{ $user->vendor_phone_country_code }} {{ $user->vendor_phone_number }}
                                            <span class="ml-1 rounded-full bg-emerald-100 px-2 py-1 text-xs font-bold text-emerald-800">Verified</span>
                                        </p>
                                        <a href="{{ route('vendor.verification.phone') }}" class="text-sm font-bold text-indigo-700 underline hover:text-indigo-900">+ Add a new mobile number</a>
                                    </div>
                                </div>

                                <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
                                    <p class="text-xs leading-5 text-slate-500">Documents are stored privately and are only used to review your seller account.</p>
                                    <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-full border border-amber-400 bg-amber-300 px-8 py-3 font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
                                        {{ $businessInformationComplete ? 'Save and continue' : 'Continue' }}
                                    </button>
                                </div>
                            </form>
                        </section>
                    @elseif ($activeStep === 'primary-contact')
                        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                            <div class="border-b border-slate-200 px-5 py-5 sm:px-7">
                                <h3 class="text-lg font-extrabold text-slate-950">Verify your primary contact</h3>
                                <p class="mt-1 text-sm leading-6 text-slate-600">Upload clear documents so HabeshaCart can verify your identity and residential address.</p>
                                <p class="mt-3 text-sm font-semibold text-slate-700">
                                    Verified mobile: {{ $user->vendor_phone_country_code }} {{ $user->vendor_phone_number }}
                                </p>
                            </div>

                            <form method="POST" action="{{ route('vendor.setup.primary-contact.save') }}" enctype="multipart/form-data" class="grid gap-5 px-5 py-6 sm:px-7">
                                @csrf

                                @foreach ([
                                    'proof_of_identity' => [
                                        'label' => 'Proof of Identity',
                                        'description' => 'A government-issued photo identity document such as a Kebele ID, Fayda/National ID, driver\'s license, or passport.',
                                        'filename' => $identityDocumentName,
                                    ],
                                    'proof_of_residential_address' => [
                                        'label' => 'Proof of Residential Address',
                                        'description' => 'A document showing your name and residential/business address, clearly legible on the same document (such as a utility bill, lease agreement, or kebele/address letter).',
                                        'filename' => $residentialAddressDocumentName,
                                    ],
                                ] as $inputName => $document)
                                    <div class="grid gap-4 rounded-xl border border-slate-200 p-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center">
                                        <div class="flex items-start gap-3">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700" aria-hidden="true">
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 3.75h7l5 5v11.5A1.75 1.75 0 0 1 17.25 22h-10.5A1.75 1.75 0 0 1 5 20.25V5.5A1.75 1.75 0 0 1 6.75 3.75Z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 4v5h5M8 14h8M8 17.5h8" />
                                                </svg>
                                            </span>
                                            <div>
                                                <label for="{{ $inputName }}" class="text-sm font-extrabold text-slate-900">{{ $document['label'] }}</label>
                                                <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-600">{{ $document['description'] }}</p>
                                                <p data-document-filename="{{ $inputName }}" class="mt-2 break-all text-xs font-semibold text-slate-700">
                                                    {{ $document['filename'] ?? 'No file selected' }}
                                                </p>
                                                <img data-document-preview="{{ $inputName }}" alt="Selected {{ strtolower($document['label']) }} preview" class="mt-3 hidden max-h-40 max-w-full rounded-lg border border-slate-200 object-contain">
                                                @error($inputName)
                                                    <p class="mt-2 text-sm font-semibold text-rose-700">{{ $message }}</p>
                                                @enderror
                                            </div>
                                        </div>
                                        <div data-document-upload class="flex items-center justify-start sm:justify-end">
                                            <input id="{{ $inputName }}" name="{{ $inputName }}" type="file" accept=".pdf,.jpg,.jpeg,.png" aria-label="{{ $document['label'] }}" class="sr-only" @if (! $document['filename']) required @endif>
                                            <button type="button" data-document-change="{{ $inputName }}" aria-controls="{{ $inputName }}" aria-label="{{ $document['filename'] ? 'Change' : 'Upload' }} {{ $document['label'] }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2 text-sm font-bold text-slate-700 transition hover:border-indigo-400 hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                {{ $document['filename'] ? 'Change' : 'Upload' }}
                                            </button>
                                        </div>
                                    </div>
                                @endforeach

                                <section id="habeshacart-seller-tips" class="grid gap-3 border-t border-slate-200 pt-5" aria-labelledby="seller-document-tips-heading">
                                    <div>
                                        <h4 id="seller-document-tips-heading" class="text-base font-extrabold text-slate-950">Document tips for Ethiopian sellers</h4>
                                        <p class="mt-1 text-sm leading-6 text-slate-600">A few checks can help your documents pass review the first time.</p>
                                    </div>
                                    <ul class="grid gap-2 text-sm leading-6 text-slate-700 sm:grid-cols-2">
                                        <li class="rounded-lg bg-slate-50 p-3">Use a current, government-issued ID where your full name and photo are easy to read.</li>
                                        <li class="rounded-lg bg-slate-50 p-3">Make sure one address document shows both your name and full address on the same page.</li>
                                    </ul>
                                </section>

                                <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
                                    <p class="text-xs leading-5 text-slate-500">PDF, JPG, JPEG, or PNG · Maximum 10 MB per document. Files are stored privately.</p>
                                    <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-full border border-amber-400 bg-amber-300 px-8 py-3 font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
                                        Continue to Payment Information
                                    </button>
                                </div>
                            </form>
                        </section>
                    @else
                        <section class="grid gap-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                            @if ($activeStep === 'payment-information')
                                <?php
                                    $selectedChannel = session('vendor_selected_payment_method', 'telebirr');
                                    if (! in_array($selectedChannel, ['telebirr', 'chapa', 'cbe'], true)) {
                                        $selectedChannel = 'telebirr';
                                    }
                                ?>
                                <div>
                                    <h3 class="text-lg font-extrabold text-slate-950">{{ __('Payment information') }}</h3>
                                    <p class="mt-1 text-sm leading-6 text-slate-600">{{ __('Select your preferred payment method for the 500 ETB monthly seller subscription.') }}</p>
                                </div>
                                <div class="grid gap-3 sm:grid-cols-3" data-setup-payment-channels>
                                    <button type="button" data-channel="telebirr"
                                            class="rounded-xl border p-4 text-left text-sm transition focus:outline-none focus:ring-2 focus:ring-amber-400 {{ $selectedChannel === 'telebirr' ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-200' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                                        <p class="font-bold text-slate-900">Telebirr</p>
                                        <p class="mt-1 text-xs font-semibold text-emerald-800">{{ __('Manual proof · 500 ETB') }}</p>
                                    </button>
                                    <button type="button" data-channel="chapa"
                                            class="rounded-xl border p-4 text-left text-sm transition focus:outline-none focus:ring-2 focus:ring-amber-400 {{ $selectedChannel === 'chapa' ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-200' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                                        <p class="font-bold text-slate-900">Chapa</p>
                                        <p class="mt-1 text-xs font-semibold text-indigo-700">{{ __('Direct checkout · 500 ETB') }}</p>
                                    </button>
                                    <button type="button" data-channel="cbe"
                                            class="rounded-xl border p-4 text-left text-sm transition focus:outline-none focus:ring-2 focus:ring-amber-400 {{ $selectedChannel === 'cbe' ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-200' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                                        <p class="font-bold text-slate-900">CBE Birr</p>
                                        <p class="mt-1 text-xs font-semibold text-amber-800">{{ __('Bank transfer · 500 ETB') }}</p>
                                    </button>
                                </div>
                                <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                                    <p class="font-extrabold text-amber-950">{{ __('Seller subscription: 500 ETB') }}</p>
                                    <p class="mt-1 text-sm text-slate-700">{{ __('Subscription status:') }}
                                        <strong>
                                            @if ($vendor?->status === 'approved')
                                                {{ __('Approved') }}
                                            @elseif ($vendor?->status === 'pending')
                                                {{ __('Payment submitted — Pending approval') }}
                                            @else
                                                {{ __('Payment not submitted') }}
                                            @endif
                                        </strong>
                                    </p>
                                    @if ($vendor?->transaction_id)
                                        <p class="mt-1 text-sm text-slate-700">{{ __('Transaction reference:') }} <strong>{{ $vendor->transaction_id }}</strong></p>
                                    @endif
                                </div>
                                @if (! $businessInformationComplete)
                                    <p class="text-sm font-semibold text-slate-600">{{ __('Complete Business Information before continuing to payment.') }}</p>
                                    <a href="{{ route('vendor.setup.index', ['step' => 'business-information']) }}" class="w-fit text-sm font-bold text-indigo-700 underline">{{ __('Go to Business Information') }}</a>
                                @elseif (! $primaryContactComplete)
                                    <p class="text-sm font-semibold text-slate-600">{{ __('Complete Primary Contact before continuing to payment.') }}</p>
                                    <a href="{{ route('vendor.setup.index', ['step' => 'primary-contact']) }}" class="w-fit text-sm font-bold text-indigo-700 underline">{{ __('Go to Primary Contact') }}</a>
                                @else
                                    <a href="{{ route('vendor.payment', ['method' => $selectedChannel]) }}" data-continue-payment-link
                                       class="inline-flex min-h-11 w-fit items-center justify-center rounded-full border border-amber-400 bg-amber-300 px-7 py-2.5 font-extrabold text-slate-950 hover:bg-amber-400">
                                        {{ __('Continue to subscription payment') }}
                                    </a>
                                @endif
                                <script>
                                    (function () {
                                        var container = document.querySelector('[data-setup-payment-channels]');
                                        var continueLink = document.querySelector('[data-continue-payment-link]');
                                        if (!container) return;
                                        var buttons = container.querySelectorAll('[data-channel]');
                                        var baseUrl = @json(route('vendor.payment'));
                                        function selectChannel(channel) {
                                            buttons.forEach(function (btn) {
                                                var active = btn.getAttribute('data-channel') === channel;
                                                btn.classList.toggle('border-emerald-500', active);
                                                btn.classList.toggle('bg-emerald-50', active);
                                                btn.classList.toggle('ring-2', active);
                                                btn.classList.toggle('ring-emerald-200', active);
                                                btn.classList.toggle('border-slate-200', !active);
                                                btn.classList.toggle('bg-white', !active);
                                            });
                                            if (continueLink) {
                                                continueLink.setAttribute('href', baseUrl + '?method=' + encodeURIComponent(channel));
                                            }
                                            try { sessionStorage.setItem('vendor_payment_method', channel); } catch (e) {}
                                        }
                                        buttons.forEach(function (btn) {
                                            btn.addEventListener('click', function () {
                                                selectChannel(btn.getAttribute('data-channel'));
                                            });
                                        });
                                        try {
                                            var saved = sessionStorage.getItem('vendor_payment_method');
                                            if (saved && ['telebirr', 'chapa', 'cbe'].indexOf(saved) !== -1) {
                                                selectChannel(saved);
                                            }
                                        } catch (e) {}
                                    })();
                                </script>
                            @else
                                <div>
                                    <h3 class="text-lg font-extrabold text-slate-950">{{ $steps[$activeStep] }}</h3>
                                    <p class="mt-1 text-sm leading-6 text-slate-600">This account setup section is ready for you. Your completed business information is saved while you review the remaining steps.</p>
                                </div>
                                @if ($activeStep === 'store-information')
                                    <p class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">Business name: <strong>{{ $user->vendor_business_name ?: 'Complete Business Information first' }}</strong></p>
                                @elseif ($activeStep === 'review-submit')
                                    <p class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">Business information: <strong>{{ $businessInformationComplete ? 'Saved for review' : 'Not completed' }}</strong></p>
                                @elseif ($activeStep === 'bank-information')
                                    <p class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">Have your Ethiopian bank or mobile money payout details ready for the next account setup stage.</p>
                                @elseif ($activeStep === 'identity-verification')
                                    <p class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">Keep your Kebele ID, Fayda ID, or passport ready for seller identity review.</p>
                                @elseif ($activeStep === 'track-progress')
                                    <p class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">Business Information is {{ $businessInformationComplete ? 'complete' : 'waiting for your details' }}. Continue through the remaining steps to submit your seller account.</p>
                                @endif
                                <a href="{{ route('vendor.setup.index', ['step' => 'business-information']) }}" class="w-fit text-sm font-bold text-indigo-700 underline">Return to Business Information</a>
                            @endif
                        </section>
                    @endif
                </div>
            </main>
        </div>
    </body>
</html>
