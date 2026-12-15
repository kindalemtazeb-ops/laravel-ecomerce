<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('My orders') }} - HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gradient-to-br from-gray-50 via-gray-100 to-indigo-50 min-h-screen font-sans">

    @include('layouts.storefront-header')

    <!-- Main Content -->
    <main class="max-w-5xl mx-auto px-4 py-10">
        <div class="mb-5">
            <x-back-button :fallback="route('dashboard')" />
        </div>

        @if (session('success'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800" role="status">
                {{ session('success') }}
            </div>
        @endif
        
        <!-- Page Title Header -->
        <div class="mb-8">
            <h2 class="text-3xl font-extrabold text-gray-900">📦 {{ __('My order history') }}</h2>
            <p class="text-sm text-gray-500 mt-1">{{ __('Track the status and details of your orders in real time.') }}</p>
        </div>

        @forelse($orders as $order)
            @php($orderStatus = ucfirst(strtolower($order->status)))
            <div class="bg-white shadow-xl rounded-2xl p-6 md:p-8 mb-6 border border-gray-100 transition duration-300 hover:shadow-2xl">
                
                <!-- Order Top Bar -->
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center border-b pb-4 mb-5 gap-3">
                    <div>
                        <span class="text-xs uppercase tracking-wider text-gray-400 font-semibold block">{{ __('Order ID') }}</span>
                        <span class="text-lg font-extrabold text-gray-900">#{{ $order->id }}</span>
                        <span class="text-xs text-gray-500 ml-0 sm:ml-4 block sm:inline mt-1 sm:mt-0">📅 {{ $order->created_at->locale(app()->getLocale())->translatedFormat('M d, Y - H:i') }}</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <a href="{{ route('track-order.index', ['tracking_number' => $order->tracking_number]) }}" class="rounded-lg bg-indigo-700 px-4 py-2 text-xs font-bold text-white transition hover:bg-indigo-800">
                            {{ __('Track order') }} · {{ $order->tracking_number }}
                        </a>
                        <span class="px-4 py-1.5 text-xs font-bold rounded-full uppercase tracking-wider border shadow-sm
                            {{ $orderStatus === 'Pending' ? 'bg-yellow-50 text-yellow-800 border-yellow-200' : ($orderStatus === 'Cancelled' ? 'bg-red-50 text-red-800 border-red-200' : 'bg-green-50 text-green-800 border-green-200') }}">
                            {{ __($orderStatus) }}
                        </span>
                    </div>
                </div>

                <!-- Shipping Details Box -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-gray-50 p-4 rounded-xl mb-6 text-sm border border-gray-100">
                    <div>
                        <span class="text-gray-400 block text-xs font-bold uppercase tracking-wider">{{ __('Shipping address:') }}</span>
                        <span class="font-bold text-gray-800 text-base">{{ $order->shipping_address }}</span>
                    </div>
                    <div>
                        <span class="text-gray-400 block text-xs font-bold uppercase tracking-wider">{{ __('Phone number:') }}</span>
                        <span class="font-bold text-gray-800 text-base">{{ $order->phone }}</span>
                    </div>
                </div>

                @if ($order->payment_method)
                    <div class="mb-6 rounded-xl border border-slate-200 bg-white p-4 text-sm">
                        <p class="font-bold text-slate-800">
                            {{ __('Payment method') }}:
                            @if ($order->payment_method === 'cbe_birr')
                                {{ __('CBE Birr') }}
                            @elseif ($order->payment_method === 'bank_transfer')
                                {{ __('Bank transfer') }}
                            @elseif ($order->payment_method === 'telebirr')
                                Telebirr
                            @elseif ($order->payment_method === 'chapa')
                                Chapa
                            @endif
                        </p>

                        @if ($orderStatus === 'Pending' && isset($manualPaymentMethods[$order->payment_method]))
                            @php($paymentDetails = $manualPaymentMethods[$order->payment_method])
                            <div class="mt-3 rounded-lg bg-amber-50 p-3 text-slate-700">
                                <p class="font-bold text-amber-900">{{ __('Payment awaiting confirmation') }}</p>
                                <p class="mt-1 text-xs">{{ __('Send the payment to the account below:') }}</p>
                                @if (isset($paymentDetails['bank_name']))
                                    <p class="mt-2 text-xs"><span class="text-slate-500">{{ __('Bank:') }}</span> <strong>{{ $paymentDetails['bank_name'] }}</strong></p>
                                @endif
                                <p class="mt-2 text-xs"><span class="text-slate-500">{{ __('Account name:') }}</span> <strong>{{ $paymentDetails['account_name'] }}</strong></p>
                                <p class="mt-1 text-xs"><span class="text-slate-500">{{ __('Account number:') }}</span> <strong>{{ $paymentDetails['account_number'] }}</strong></p>
                                <p class="mt-2 text-xs font-semibold">{{ __('Use order #:id as the payment reference.', ['id' => $order->id]) }}</p>
                                <p class="mt-1 text-xs">{{ __('An administrator will confirm the payment after checking the transfer.') }}</p>
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Order Items -->
                <div class="mb-6">
                    <h4 class="text-xs font-extrabold text-gray-400 uppercase tracking-wider mb-3">{{ __('Order items:') }}</h4>
                    <ul class="divide-y divide-gray-100 bg-white rounded-xl border border-gray-100 px-4">
                        @foreach($order->items as $item)
                            <li class="py-3.5 flex justify-between items-center text-sm">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                                    <span class="font-semibold text-gray-800">{{ $item->product?->name ?? __('Item no longer available') }}</span>
                                    <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-md font-medium">{{ __('Quantity') }}: {{ $item->quantity }}</span>
                                </div>
                                <span class="font-extrabold text-gray-900">{{ number_format($item->price * $item->quantity, 2) }} ETB</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <!-- Total Amount Footer -->
                <div class="border-t pt-4 flex justify-between items-center">
                    <span class="font-bold text-gray-700 text-base">{{ __('Total amount:') }}</span>
                    <span class="text-2xl font-extrabold text-indigo-600">{{ number_format($order->total_price, 2) }} ETB</span>
                </div>

            </div>
        @empty
            <!-- Empty State -->
            <div class="bg-white shadow-xl rounded-3xl p-12 text-center border border-gray-100 max-w-lg mx-auto">
                <div class="w-20 h-20 bg-indigo-50 text-indigo-600 rounded-full flex items-center justify-center text-3xl mx-auto mb-4 shadow-inner">
                    🛒
                </div>
                <h3 class="text-xl font-bold text-gray-800 mb-2">{{ __('No orders yet') }}</h3>
                <p class="text-sm text-gray-500 mb-6">{{ __("You haven't placed any orders yet.") }}</p>
                <a href="{{ route('products.index') }}" class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3.5 px-8 rounded-xl shadow-lg hover:shadow-indigo-500/30 transition duration-300">
                    {{ __('Start shopping') }} 🚀
                </a>
            </div>
        @endforelse

    </main>

    @include('layouts.storefront-footer')
</body>
</html>