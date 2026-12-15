<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Checkout') }} - HABESHACART</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans antialiased text-slate-900">

    @include('layouts.storefront-header')

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-10">
        <div class="mb-4">
            <x-back-button :fallback="route('cart.index')" />
        </div>

        <!-- Page Title -->
        <div class="mb-6 text-center">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-700">{{ __('HabeshaCart') }}</p>
            <h1 class="mt-1 text-2xl font-black text-slate-950">{{ __('Checkout') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('Complete your order by entering your delivery details.') }}</p>
        </div>

        @if (session('error'))
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700" role="alert">
                {{ session('error') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700" role="alert">
                <p class="font-bold">{{ __('Please review the checkout details.') }}</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Form Layout -->
        <form action="{{ route('checkout.store') }}" method="POST" class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            @csrf

            <div class="space-y-4 lg:col-span-7">
                <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-start justify-between gap-4 border-b pb-3">
                        <div>
                            <h2 class="flex items-center gap-2 text-sm font-bold text-gray-800">
                                <span aria-hidden="true">📦</span> {{ __('Delivery details') }}
                            </h2>
                            <p class="mt-1 text-xs text-slate-500">{{ __('Your delivery details are used for this order only.') }}</p>
                        </div>
                        <a href="#shipping_address" class="shrink-0 rounded-lg px-2 py-1 text-sm font-bold text-indigo-700 hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            {{ __('Change') }}
                        </a>
                    </div>

                    <dl class="grid gap-3 rounded-xl bg-slate-50 p-3 text-sm sm:grid-cols-2" aria-live="polite">
                        <div class="min-w-0">
                            <dt class="text-xs font-semibold text-slate-500">{{ __('Shipping address') }}</dt>
                            <dd id="delivery-address-preview" class="mt-1 break-words font-semibold text-slate-800">
                                {{ old('shipping_address') ?: __('Not entered yet') }}
                            </dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-xs font-semibold text-slate-500">{{ __('Phone number') }}</dt>
                            <dd id="delivery-phone-preview" class="mt-1 break-words font-semibold text-slate-800">
                                {{ old('phone') ?: __('Not entered yet') }}
                            </dd>
                        </div>
                    </dl>

                    <div>
                        <label for="shipping_address" class="mb-1 block text-xs font-semibold text-gray-600">{{ __('Shipping address') }}</label>
                        <input id="shipping_address" type="text" name="shipping_address" value="{{ old('shipping_address') }}" required maxlength="255" autocomplete="street-address" placeholder="{{ __('e.g. Debark, University Road') }}"
                               @class(['w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500', 'border-red-300' => $errors->has('shipping_address'), 'border-gray-200' => ! $errors->has('shipping_address')])
                               aria-invalid="{{ $errors->has('shipping_address') ? 'true' : 'false' }}">
                        @error('shipping_address')
                            <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="mb-1 block text-xs font-semibold text-gray-600">{{ __('Phone number') }}</label>
                        <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required maxlength="20" autocomplete="tel" placeholder="{{ __('e.g. 0912345678') }}"
                               @class(['w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500', 'border-red-300' => $errors->has('phone'), 'border-gray-200' => ! $errors->has('phone')])
                               aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}">
                        @error('phone')
                            <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="flex items-center gap-2 border-b pb-2 text-sm font-bold text-gray-800">
                        <span aria-hidden="true">💳</span> {{ __('Payment method') }}
                    </h2>

                    <div>
                        <label for="payment_method" class="mb-1 block text-xs font-semibold text-gray-600">{{ __('Choose a payment method') }}</label>
                        <select id="payment_method" name="payment_method" class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" required aria-invalid="{{ $errors->has('payment_method') ? 'true' : 'false' }}">
                            <option value="telebirr" @selected(old('payment_method', 'telebirr') === 'telebirr')>Telebirr</option>
                            <option value="chapa" @selected(old('payment_method') === 'chapa')>Chapa</option>
                            @foreach ($manualPaymentMethods as $method => $details)
                                <option value="{{ $method }}" @selected(old('payment_method') === $method)>
                                    {{ $method === 'cbe_birr' ? __('CBE Birr') : __('Bank transfer') }}
                                </option>
                            @endforeach
                        </select>
                        @error('payment_method')
                            <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div data-payment-details="telebirr" class="bg-yellow-50/70 border border-yellow-200 rounded-xl p-4 space-y-2">
                        <div class="flex items-center space-x-2">
                            <span>📱</span>
                            <h4 class="text-xs font-bold text-yellow-900">{{ __('Telebirr payment instructions') }}</h4>
                        </div>
                        <p class="text-xs text-yellow-800">{{ __('Send the payment to the account below:') }}</p>
                        <div class="bg-white p-3 rounded-lg border border-yellow-200 text-xs font-medium space-y-1">
                            <p>👤 <span class="text-gray-500">{{ __('Name:') }}</span> <strong class="text-indigo-600">Kindalem Tazeb Belete</strong></p>
                            <p>📞 <span class="text-gray-500">{{ __('Number:') }}</span> <strong class="text-indigo-600">0919967772</strong></p>
                        </div>
                    </div>

                    @if (isset($manualPaymentMethods['cbe_birr']))
                        <div data-payment-details="cbe_birr" class="hidden rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <h4 class="text-xs font-bold text-slate-900">{{ __('Payment instructions') }} · {{ __('CBE Birr') }}</h4>
                            <p class="mt-2 text-xs text-slate-600">{{ __('Send the payment to the account below:') }}</p>
                            <div class="mt-3 space-y-2 rounded-lg border border-slate-200 bg-white p-3 text-xs">
                                <p><span class="text-slate-500">{{ __('Account name:') }}</span> <strong>{{ $manualPaymentMethods['cbe_birr']['account_name'] }}</strong></p>
                                <p><span class="text-slate-500">{{ __('Account number:') }}</span> <strong>{{ $manualPaymentMethods['cbe_birr']['account_number'] }}</strong></p>
                                <p class="font-semibold text-teal-800">{{ __('After placing your order, use your order number as the payment reference.') }}</p>
                            </div>
                        </div>
                    @endif

                    @if (isset($manualPaymentMethods['bank_transfer']))
                        <div data-payment-details="bank_transfer" class="hidden rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <h4 class="text-xs font-bold text-slate-900">{{ __('Payment instructions') }} · {{ __('Bank transfer') }}</h4>
                            <p class="mt-2 text-xs text-slate-600">{{ __('Send the payment to the account below:') }}</p>
                            <div class="mt-3 space-y-2 rounded-lg border border-slate-200 bg-white p-3 text-xs">
                                <p><span class="text-slate-500">{{ __('Bank:') }}</span> <strong>{{ $manualPaymentMethods['bank_transfer']['bank_name'] }}</strong></p>
                                <p><span class="text-slate-500">{{ __('Account name:') }}</span> <strong>{{ $manualPaymentMethods['bank_transfer']['account_name'] }}</strong></p>
                                <p><span class="text-slate-500">{{ __('Account number:') }}</span> <strong>{{ $manualPaymentMethods['bank_transfer']['account_number'] }}</strong></p>
                                <p class="font-semibold text-teal-800">{{ __('After placing your order, use your order number as the payment reference.') }}</p>
                            </div>
                        </div>
                    @endif
                </div>

            </div>

            <div class="lg:col-span-5">
                <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 lg:sticky lg:top-36">
                    <h2 class="border-b pb-3 text-sm font-bold text-gray-900"><span aria-hidden="true">📋</span> {{ __('Order summary') }}</h2>

                    <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ __('Items in your order') }}</h3>
                    <ul class="max-h-64 space-y-2 divide-y divide-gray-100 overflow-y-auto pr-1">
                        @foreach ($cart as $id => $details)
                            @php
                                $product = $cartProducts->get($id);
                                $quantity = (int) ($details['quantity'] ?? 0);
                                $subtotal = $product && $quantity > 0 ? (float) $product->price * $quantity : 0;
                            @endphp
                            <li class="flex items-center justify-between gap-3 py-2 text-xs text-gray-700">
                                <div class="min-w-0">
                                    <span class="block break-words font-bold text-gray-900">{{ $product?->name ?? $details['name'] ?? __('Item no longer available') }}</span>
                                    <span class="text-gray-500">{{ __('Quantity') }}: {{ $quantity }} · {{ number_format((float) ($product?->price ?? 0), 2) }} ETB {{ __('each') }}</span>
                                </div>
                                <span class="shrink-0 font-bold text-gray-800">{{ number_format($subtotal, 2) }} ETB</span>
                            </li>
                        @endforeach
                    </ul>

                    @if (! $cartIsAvailable)
                        <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900" role="alert">
                            {{ __('Please update or remove unavailable items before checkout.') }}
                            <a href="{{ route('cart.index') }}" class="ml-1 font-bold underline">{{ __('Return to cart') }}</a>
                        </div>
                    @endif

                    <div class="border-t pt-3 space-y-1.5 text-xs">
                        <div class="flex justify-between text-gray-500">
                            <span>{{ __('Subtotal') }}</span>
                            <span>{{ number_format($total, 2) }} ETB</span>
                        </div>
                        <div class="flex justify-between text-gray-500">
                            <span>{{ __('Shipping') }}</span>
                            <span class="text-green-600 font-bold">{{ __('Free') }}</span>
                        </div>
                        <div class="flex justify-between font-extrabold text-base text-gray-900 border-t pt-2">
                            <span>{{ __('Total') }}:</span>
                            <span class="text-indigo-600">{{ number_format($total, 2) }} ETB</span>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" @disabled(! $cartIsAvailable) class="w-full rounded-full border border-amber-400 bg-amber-300 px-4 py-3 text-center text-sm font-extrabold text-slate-950 transition hover:bg-amber-400 disabled:cursor-not-allowed disabled:border-slate-200 disabled:bg-slate-200 disabled:text-slate-500">
                        {{ __('Place order now') }} 🚀
                    </button>
                </div>
            </div>

        </form>
    </main>

    @include('layouts.storefront-footer')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const paymentSelect = document.getElementById('payment_method');
            const shippingAddressInput = document.getElementById('shipping_address');
            const phoneInput = document.getElementById('phone');
            const addressPreview = document.getElementById('delivery-address-preview');
            const phonePreview = document.getElementById('delivery-phone-preview');
            const emptyValue = @js(__('Not entered yet'));

            function updateDeliveryPreview(input, preview) {
                if (input instanceof HTMLInputElement && preview instanceof HTMLElement) {
                    preview.textContent = input.value.trim() || emptyValue;
                }
            }

            function togglePaymentInstructions() {
                document.querySelectorAll('[data-payment-details]').forEach(function (instructions) {
                    instructions.classList.toggle('hidden', instructions.dataset.paymentDetails !== paymentSelect.value);
                });
            }

            if (paymentSelect instanceof HTMLSelectElement) {
                togglePaymentInstructions();
                paymentSelect.addEventListener('change', togglePaymentInstructions);
            }

            if (shippingAddressInput instanceof HTMLInputElement && phoneInput instanceof HTMLInputElement) {
                const updateDeliveryDetails = function () {
                    updateDeliveryPreview(shippingAddressInput, addressPreview);
                    updateDeliveryPreview(phoneInput, phonePreview);
                };

                updateDeliveryDetails();
                shippingAddressInput.addEventListener('input', updateDeliveryDetails);
                phoneInput.addEventListener('input', updateDeliveryDetails);
            }
        });
    </script>

</body>
</html>