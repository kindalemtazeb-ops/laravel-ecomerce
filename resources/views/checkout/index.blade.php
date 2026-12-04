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
        
        <!-- Page Title -->
        <div class="mb-6 text-center">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-700">{{ __('HabeshaCart') }}</p>
            <h2 class="mt-1 text-2xl font-black text-slate-950">{{ __('Checkout') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('Complete your order by entering your delivery details.') }}</p>
        </div>

        @if(session('error'))
            <div class="bg-red-50 border border-red-200 text-red-700 p-3 rounded-xl mb-4 text-sm">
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

            <!-- LEFT SIDE: Address & Payment (7 Cols) -->
            <div class="space-y-4 lg:col-span-7">
                
                <!-- Shipping Address Box -->
                <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="text-sm font-bold text-gray-800 border-b pb-2 flex items-center gap-2">
                        📦 {{ __('Delivery address and phone') }}
                    </h3>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">{{ __('Shipping address') }}</label>
                        <input type="text" name="shipping_address" required placeholder="{{ __('e.g. Debark, University Road') }}"
                               class="w-full px-3 py-2 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">{{ __('Phone number') }}</label>
                        <input type="text" name="phone" required placeholder="{{ __('e.g. 0912345678') }}"
                               class="w-full px-3 py-2 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <!-- Payment Method Box -->
                <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="text-sm font-bold text-gray-800 border-b pb-2 flex items-center gap-2">
                        💳 {{ __('Payment method') }}
                    </h3>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">{{ __('Choose a payment method') }}</label>
                        <select id="payment_method" name="payment_method" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500" required>
                            <option value="telebirr" @selected(old('payment_method', 'telebirr') === 'telebirr')>Telebirr</option>
                            <option value="chapa" @selected(old('payment_method') === 'chapa')>Chapa</option>
                            @foreach ($manualPaymentMethods as $method => $details)
                                <option value="{{ $method }}" @selected(old('payment_method') === $method)>
                                    {{ $method === 'cbe_birr' ? __('CBE Birr') : __('Bank transfer') }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Telebirr Instruction Box -->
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

            <!-- RIGHT SIDE: Order Summary (5 Cols) -->
            <div class="lg:col-span-5">
                <div class="sticky top-36 space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="text-sm font-bold text-gray-900 border-b pb-3">📋 {{ __('Order summary') }}</h3>
                    
                    @php $total = 0; @endphp
                    <ul class="divide-y divide-gray-100 max-h-48 overflow-y-auto pr-1 space-y-2">
                        @foreach(session('cart', []) as $details)
                            @php 
                                $subtotal = $details['price'] * $details['quantity'];
                                $total += $subtotal; 
                            @endphp
                            <li class="py-2 flex justify-between items-center text-xs text-gray-700">
                                <div>
                                    <span class="font-bold text-gray-900 block">{{ $details['name'] }}</span>
                                    <!-- 💡 እዚህ ጋር የዕቃው ትክክለኛ ብዛት እና Subtotal በሰንጠረዡ ውስጥ በትክክል ይስተካከላል -->
                                    <span class="text-gray-400">{{ __('Quantity') }}: x{{ $details['quantity'] }}</span>
                                </div>
                                <span class="font-bold text-gray-800">{{ number_format($subtotal, 2) }} ETB</span>
                            </li>
                        @endforeach
                    </ul>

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
                    <button type="submit" class="w-full rounded-full border border-amber-400 bg-amber-300 px-4 py-3 text-center text-sm font-extrabold text-slate-950 transition hover:bg-amber-400">
                        {{ __('Place order now') }} 🚀
                    </button>
                </div>
            </div>

        </form>
    </main>

    @include('layouts.storefront-footer')
    <!-- JavaScript - Toggle Telebirr Info -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const paymentSelect = document.getElementById('payment_method');
            const telebirrInfo = document.getElementById('telebirr-info');

            function togglePaymentInstructions() {
                document.querySelectorAll('[data-payment-details]').forEach(function (instructions) {
                    instructions.classList.toggle('hidden', instructions.dataset.paymentDetails !== paymentSelect.value);
                });
            }

            togglePaymentInstructions();
            paymentSelect.addEventListener('change', togglePaymentInstructions);
        });
    </script>

</body>
</html>