<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f8fafc">
    <title>{{ __('Vendor payment') }} - HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900">
    <main class="mx-auto flex min-h-screen w-full max-w-3xl flex-col items-center px-4 py-8 sm:px-6 sm:py-12">
        <div class="mb-4 flex w-full items-center justify-between gap-4">
            <x-back-button :fallback="route('vendor.setup.index')" />
            @include('layouts.language-switcher')
        </div>
        <a href="{{ route('home') }}" data-ajax-nav class="mb-6 rounded text-2xl font-black tracking-tight text-slate-950 focus:outline-none focus:ring-2 focus:ring-amber-400" aria-label="{{ __('HabeshaCart home') }}">
            HABESHA<span class="text-amber-500">CART</span>
        </a>

        <section class="w-full rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            @include('vendor.partials.onboarding-progress', ['currentStep' => 3, 'isApproved' => false])

            @php
                $activeMethod = old('payment_method', $selectedMethod ?? 'telebirr');
                if (! in_array($activeMethod, ['telebirr', 'cbe', 'chapa'], true)) {
                    $activeMethod = 'telebirr';
                }
                $activePlanKey = old('subscription_plan', $selectedPlan ?? 'monthly');
                $activePlanObj = collect($plans ?? [])->firstWhere('key', $activePlanKey)
                    ?? collect($plans ?? [])->firstWhere('key', 'monthly')
                    ?? ['key' => 'monthly', 'label' => __('Monthly'), 'days' => 30, 'amount' => 1000, 'formattedAmount' => '1,000 ETB', 'durationLabel' => __('30 days')];
            @endphp

            <div class="mb-6">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-indigo-700">{{ __('Seller subscription') }}</p>
                <h1 class="mt-1 text-2xl font-black text-slate-950">{{ __('Complete your payment') }}</h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    {{ __('Select a seller plan and choose Telebirr, CBE Birr, or Chapa to submit your subscription payment.') }}
                </p>
            </div>

            <div class="mb-6">
                <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('Select subscription plan') }}</p>
                <div class="grid gap-2.5 sm:grid-cols-4" data-plan-cards>
                    @foreach ($plans ?? [] as $planOption)
                        @php($isSelectedPlan = $activePlanObj['key'] === $planOption['key'])
                        <button
                            type="button"
                            data-plan-card="{{ $planOption['key'] }}"
                            data-plan-amount="{{ $planOption['formattedAmount'] }}"
                            data-plan-duration="{{ $planOption['durationLabel'] }}"
                            data-plan-label="{{ $planOption['label'] }}"
                            class="rounded-xl border p-3 text-left transition {{ $isSelectedPlan ? 'border-amber-500 bg-amber-50 ring-2 ring-amber-200' : 'border-slate-200 bg-white hover:border-slate-300' }}"
                        >
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $planOption['label'] }}</p>
                            <p class="mt-1 text-base font-black text-slate-950">{{ $planOption['formattedAmount'] }}</p>
                            <p class="mt-0.5 text-[11px] font-medium text-slate-600">{{ $planOption['durationLabel'] }}</p>
                        </button>
                    @endforeach
                </div>
            </div>

            @if (session('success'))
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mb-5 grid gap-3 sm:grid-cols-3" data-payment-method-tabs>
                <button type="button" data-method-tab="telebirr"
                        class="rounded-xl border p-3.5 text-left text-sm transition {{ $activeMethod === 'telebirr' ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-200' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                    <p class="font-bold text-slate-900">Telebirr</p>
                    <p class="mt-0.5 text-xs text-slate-600">{{ __('Manual proof') }} · <span data-plan-amount-display>{{ $activePlanObj['formattedAmount'] }}</span></p>
                </button>
                <button type="button" data-method-tab="cbe"
                        class="rounded-xl border p-3.5 text-left text-sm transition {{ $activeMethod === 'cbe' ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-200' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                    <p class="font-bold text-slate-900">CBE Birr</p>
                    <p class="mt-0.5 text-xs text-slate-600">{{ __('Bank transfer') }} · <span data-plan-amount-display>{{ $activePlanObj['formattedAmount'] }}</span></p>
                </button>
                <button type="button" data-method-tab="chapa"
                        class="rounded-xl border p-3.5 text-left text-sm transition {{ $activeMethod === 'chapa' ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-200' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                    <p class="font-bold text-slate-900">Chapa</p>
                    <p class="mt-0.5 text-xs text-slate-600">{{ __('Direct checkout') }} · <span data-plan-amount-display>{{ $activePlanObj['formattedAmount'] }}</span></p>
                </button>
            </div>

            <div data-method-panel="telebirr" class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 {{ $activeMethod === 'telebirr' ? '' : 'hidden' }}">
                <div class="mb-2 flex items-center justify-between gap-3">
                    <h2 class="font-bold text-amber-950">{{ __('Telebirr payment details') }}</h2>
                    <span class="rounded-full bg-white px-3 py-1 text-sm font-extrabold text-amber-900" data-plan-amount-display>{{ $activePlanObj['formattedAmount'] }}</span>
                </div>
                <p class="text-sm text-slate-700"><strong>{{ __('Account name:') }}</strong> {{ $telebirr['account_name'] ?? 'Kindalem Tazeb Belete' }}</p>
                <p class="text-sm text-slate-700"><strong>{{ __('Telebirr number:') }}</strong> {{ $telebirr['account_number'] ?? '0919967772' }}</p>
                <p class="mt-2 text-xs leading-5 text-slate-600">
                    {{ __('Send') }} <strong data-plan-amount-display>{{ $activePlanObj['formattedAmount'] }}</strong> {{ __('to the Telebirr number above and upload your payment screenshot.') }}
                </p>
            </div>

            <div data-method-panel="cbe" class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 {{ $activeMethod === 'cbe' ? '' : 'hidden' }}">
                <div class="mb-2 flex items-center justify-between gap-3">
                    <h2 class="font-bold text-amber-950">{{ __('CBE Birr payment details') }}</h2>
                    <span class="rounded-full bg-white px-3 py-1 text-sm font-extrabold text-amber-900" data-plan-amount-display>{{ $activePlanObj['formattedAmount'] }}</span>
                </div>
                <p class="text-sm text-slate-700"><strong>{{ __('Bank:') }}</strong> {{ $cbe['bank_name'] ?? 'Commercial Bank of Ethiopia' }}</p>
                <p class="text-sm text-slate-700"><strong>{{ __('Account name:') }}</strong> {{ $cbe['account_name'] ?? 'Kindalem Tazeb Belete' }}</p>
                <p class="text-sm text-slate-700"><strong>{{ __('Account number:') }}</strong> {{ $cbe['account_number'] ?? '1000774355654' }}</p>
                <p class="mt-2 text-xs leading-5 text-slate-600">
                    {{ __('Transfer') }} <strong data-plan-amount-display>{{ $activePlanObj['formattedAmount'] }}</strong> {{ __('to the CBE account above and upload your payment screenshot.') }}
                </p>
            </div>

            <div data-method-panel="chapa" class="mb-6 rounded-xl border border-indigo-200 bg-indigo-50 p-4 {{ $activeMethod === 'chapa' ? '' : 'hidden' }}">
                <div class="mb-2 flex items-center justify-between gap-3">
                    <h2 class="font-bold text-indigo-950">{{ __('Chapa direct checkout') }}</h2>
                    <span class="rounded-full bg-white px-3 py-1 text-sm font-extrabold text-indigo-900" data-plan-amount-display>{{ $activePlanObj['formattedAmount'] }}</span>
                </div>
                <p class="text-xs leading-5 text-indigo-900">{{ __('No screenshot upload is required for Chapa. Enter an optional payer reference or leave blank to auto-generate one.') }}</p>
            </div>

            <form action="{{ route('vendor.payment.submit') }}" method="POST" enctype="multipart/form-data" class="grid gap-4">
                @csrf
                <input type="hidden" name="subscription_plan" id="subscription_plan_input" value="{{ $activePlanObj['key'] }}">
                <input type="hidden" name="payment_method" id="payment_method_input" value="{{ $activeMethod }}">

                <div data-chapa-reference-wrapper class="{{ $activeMethod === 'chapa' ? '' : 'hidden' }}">
                    <label for="transaction_id" class="block text-sm font-semibold text-slate-800">{{ __('Payer reference (optional)') }}</label>
                    <input id="transaction_id" name="transaction_id" type="text" value="{{ old('transaction_id') }}"
                           autocomplete="off" placeholder="{{ __('e.g. CHAPA-REF-1234') }}"
                           class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-400 focus:ring-amber-400">
                    @error('transaction_id')
                        <p class="mt-1 text-sm font-semibold text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div data-screenshot-wrapper class="{{ $activeMethod === 'chapa' ? 'hidden' : '' }}">
                    <label for="payment_screenshot" class="block text-sm font-semibold text-slate-800">{{ __('Payment screenshot') }}</label>
                    <input id="payment_screenshot" name="payment_screenshot" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                           {{ $activeMethod === 'chapa' ? '' : 'required' }}
                           class="mt-1 block w-full rounded-lg border border-slate-300 bg-white p-2 text-sm text-slate-700 file:mr-3 file:rounded-full file:border-0 file:bg-amber-100 file:px-4 file:py-1.5 file:text-xs file:font-bold file:text-amber-950 hover:file:bg-amber-200">
                    <p class="mt-1 text-xs text-slate-500">{{ __('Accepted formats: JPG, PNG, WEBP (max 10 MB).') }}</p>
                    @error('payment_screenshot')
                        <p class="mt-1 text-sm font-semibold text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" data-submit-payment-btn
                        class="w-full rounded-full border border-amber-400 bg-amber-300 px-4 py-3 font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
                    {{ $activeMethod === 'chapa' ? __('Complete Chapa payment') : __('Submit payment for approval') }}
                </button>
            </form>

            <p class="mt-5 text-center text-xs leading-5 text-slate-500">
                {{ __('Your payment details are used only to verify this seller subscription:') }}
                <strong data-plan-amount-display>{{ $activePlanObj['formattedAmount'] }}</strong>
                (<span data-plan-duration-display>{{ $activePlanObj['durationLabel'] }}</span>).
            </p>
        </section>

        <script>
            (function () {
                var planCards = document.querySelectorAll('[data-plan-card]');
                var planInput = document.getElementById('subscription_plan_input');
                var amountEls = document.querySelectorAll('[data-plan-amount-display]');
                var durationEls = document.querySelectorAll('[data-plan-duration-display]');
                var tabs = document.querySelectorAll('[data-method-tab]');
                var panels = document.querySelectorAll('[data-method-panel]');
                var methodInput = document.getElementById('payment_method_input');
                var txnWrap = document.querySelector('[data-chapa-reference-wrapper]');
                var screenshotWrap = document.querySelector('[data-screenshot-wrapper]');
                var screenshotInput = document.getElementById('payment_screenshot');
                var submitBtn = document.querySelector('[data-submit-payment-btn]');

                var labels = {
                    telebirr: {
                        submit: @json(__('Submit payment for approval')),
                    },
                    cbe: {
                        submit: @json(__('Submit payment for approval')),
                    },
                    chapa: {
                        submit: @json(__('Complete Chapa payment')),
                    },
                };

                function setMethod(method) {
                    if (!labels[method]) method = 'telebirr';
                    if (methodInput) methodInput.value = method;

                    tabs.forEach(function (tab) {
                        var active = tab.getAttribute('data-method-tab') === method;
                        tab.classList.toggle('border-emerald-500', active);
                        tab.classList.toggle('bg-emerald-50', active);
                        tab.classList.toggle('ring-2', active);
                        tab.classList.toggle('ring-emerald-200', active);
                        tab.classList.toggle('border-slate-200', !active);
                        tab.classList.toggle('bg-white', !active);
                    });

                    panels.forEach(function (panel) {
                        panel.classList.toggle('hidden', panel.getAttribute('data-method-panel') !== method);
                    });

                    var isChapa = method === 'chapa';
                    if (txnWrap) txnWrap.classList.toggle('hidden', !isChapa);
                    if (screenshotWrap) screenshotWrap.classList.toggle('hidden', isChapa);
                    if (screenshotInput) screenshotInput.required = !isChapa;
                    if (submitBtn) submitBtn.textContent = labels[method].submit;
                    try { sessionStorage.setItem('vendor_payment_method', method); } catch (e) {}
                }

                function setPlan(planKey) {
                    var selectedCard = null;
                    planCards.forEach(function (card) {
                        var active = card.getAttribute('data-plan-card') === planKey;
                        if (active) selectedCard = card;
                        card.classList.toggle('border-amber-500', active);
                        card.classList.toggle('bg-amber-50', active);
                        card.classList.toggle('ring-2', active);
                        card.classList.toggle('ring-amber-200', active);
                        card.classList.toggle('border-slate-200', !active);
                        card.classList.toggle('bg-white', !active);
                    });

                    if (!selectedCard) return;
                    if (planInput) planInput.value = planKey;
                    var amountText = selectedCard.getAttribute('data-plan-amount') || '';
                    var durationText = selectedCard.getAttribute('data-plan-duration') || '';
                    amountEls.forEach(function (el) { el.textContent = amountText; });
                    durationEls.forEach(function (el) { el.textContent = durationText; });
                }

                planCards.forEach(function (card) {
                    card.addEventListener('click', function () {
                        setPlan(card.getAttribute('data-plan-card'));
                    });
                });

                tabs.forEach(function (tab) {
                    tab.addEventListener('click', function () {
                        setMethod(tab.getAttribute('data-method-tab'));
                    });
                });
            })();
        </script>
    </main>
</body>
</html>
