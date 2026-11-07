<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Shopping cart') }} - HABESHACART</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans antialiased text-slate-900">
    @include('layouts.storefront-header')

    <!-- Main Content -->
    <main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        
        <div class="flex items-center justify-between mb-8">
            <h2 class="text-3xl font-black text-gray-900 tracking-tight">{{ __('Your shopping cart') }}</h2>
            <a href="{{ route('home') }}" class="text-indigo-700 hover:text-indigo-900 font-bold text-sm transition">
                ← {{ __('Continue shopping') }}
            </a>
        </div>

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-2xl mb-6 font-bold text-sm shadow-sm flex items-center gap-3">
                <span>✅</span> {{ session('success') }}
            </div>
        @endif

        @if(session('cart') && count(session('cart')) > 0)
            <div class="bg-white shadow-sm border border-gray-100 rounded-3xl overflow-hidden mb-8">
                <div class="overflow-x-auto">
                <table class="w-full min-w-[42rem] text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/75 text-gray-400 uppercase text-[11px] font-black tracking-widest border-b border-gray-100">
                            <th class="py-4 px-6">{{ __('Product item') }}</th>
                            <th class="py-4 px-6">{{ __('Price') }}</th>
                            <th class="py-4 px-6">{{ __('Quantity') }}</th>
                            <th class="py-4 px-6">{{ __('Total') }}</th>
                            <th class="py-4 px-6 text-center">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @php $grandTotal = 0; @endphp
                        @foreach(session('cart') as $id => $details)
                            @php 
                                $subtotal = $details['price'] * $details['quantity'];
                                $grandTotal += $subtotal; 
                            @endphp
                            <tr class="hover:bg-gray-50/50 transition">
                                <!-- Product Info -->
                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-4">
                                        @if(isset($details['image']) && $details['image'])
                                            <img src="{{ asset('storage/' . $details['image']) }}" alt="{{ $details['name'] }}" class="w-14 h-14 object-cover rounded-xl border border-gray-100 shadow-sm">
                                        @else
                                            <div class="w-14 h-14 bg-gray-100 rounded-xl flex items-center justify-center text-xs font-bold text-gray-400">IMG</div>
                                        @endif
                                        <div>
                                            <h4 class="font-black text-gray-900 text-base uppercase">{{ $details['name'] }}</h4>
                                            <span class="text-xs text-gray-400 font-medium">{{ __('Verified item') }}</span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Price -->
                                <td class="py-4 px-6 text-gray-600 font-bold text-sm">
                                    {{ number_format($details['price'], 2) }} ETB
                                </td>

                                <!-- Quantity Update Form -->
                                <td class="py-4 px-6">
                                    <form action="{{ route('cart.update', $id) }}" method="POST" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number" name="quantity" value="{{ $details['quantity'] }}" min="1" class="w-16 px-2 py-1.5 border border-gray-300 rounded-xl text-sm text-center font-bold">
                                        <button type="submit" class="text-xs bg-gray-900 text-white px-3 py-1.5 rounded-xl hover:bg-gray-800 font-bold transition">{{ __('Update') }}</button>
                                    </form>
                                </td>

                                <!-- Total -->
                                <td class="py-4 px-6 font-black text-indigo-600 text-base">
                                    {{ number_format($subtotal, 2) }} ETB
                                </td>

                                <!-- Remove Action -->
                                <td class="py-4 px-6 text-center">
                                    <form action="{{ route('cart.remove', $id) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-9 h-9 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 flex items-center justify-center transition mx-auto shadow-sm font-bold" title="{{ __('Remove item') }}">
                                            🗑️
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>

                <!-- Cart Footer Summary -->
                <div class="p-8 bg-gray-50/75 flex flex-col sm:flex-row justify-between items-center gap-6 border-t border-gray-100">
                    <div>
                        <span class="text-xs font-bold text-gray-400 block uppercase tracking-wider">{{ __('Total cart amount') }}</span>
                        <span class="text-3xl font-black text-gray-900">
                            {{ number_format($grandTotal, 2) }} <span class="text-amber-600 text-xl">ETB</span>
                        </span>
                    </div>

                    <a href="{{ route('checkout.index') }}" class="w-full sm:w-auto bg-gradient-to-r from-emerald-600 to-green-600 hover:from-emerald-700 hover:to-green-700 text-white font-black px-8 py-4 rounded-2xl shadow-xl shadow-green-500/20 transition transform active:scale-95 text-center tracking-wide block">
    {{ __('Proceed to checkout') }} 🔒
</a>
                </div>
            </div>

        @else
            <div class="text-center bg-white p-16 rounded-3xl border border-gray-100 shadow-sm">
                <div class="text-6xl mb-4">🛒</div>
                <h3 class="text-2xl font-black text-gray-800 mb-2">{{ __('Your cart is empty') }}</h3>
                <p class="text-gray-500 text-sm mb-6 font-medium">{{ __("You haven't added any products to your cart yet.") }}</p>
                <a href="{{ route('home') }}" class="inline-block rounded-full bg-amber-300 px-8 py-3.5 font-black text-slate-900 shadow-lg transition hover:bg-amber-400">
                    {{ __('Start shopping') }} ✨
                </a>
            </div>
        @endif
    </main>

    @include('layouts.storefront-footer')
</body>
</html>