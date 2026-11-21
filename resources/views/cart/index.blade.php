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
    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-10">
        
        <div class="flex items-center justify-between mb-8">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-700">{{ __('HabeshaCart') }}</p>
                <h2 class="mt-1 text-2xl font-black tracking-tight text-slate-950 sm:text-3xl">{{ __('Your shopping cart') }}</h2>
            </div>
            <a href="{{ route('home') }}" class="text-indigo-700 hover:text-indigo-900 font-bold text-sm transition">
                ← {{ __('Continue shopping') }}
            </a>
        </div>

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-2xl mb-6 font-bold text-sm shadow-sm flex items-center gap-3">
                <span>✅</span> {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-50 border border-red-200 text-red-800 p-4 rounded-2xl mb-6 font-bold text-sm shadow-sm flex items-center gap-3">
                <span>⚠️</span> {{ session('error') }}
            </div>
        @endif

        @if(session('cart') && count(session('cart')) > 0)
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                <table class="w-full min-w-[42rem] text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-black uppercase tracking-widest text-slate-500">
                            <th class="py-4 px-6">{{ __('Product item') }}</th>
                            <th class="py-4 px-6">{{ __('Price') }}</th>
                            <th class="py-4 px-6">{{ __('Quantity') }}</th>
                            <th class="py-4 px-6">{{ __('Total') }}</th>
                            <th class="py-4 px-6 text-center">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @php
                            $grandTotal = 0;
                            $cartProducts = \App\Models\Product::whereIn('id', array_keys(session('cart')))->get()->keyBy('id');
                        @endphp
                        @foreach(session('cart') as $id => $details)
                            @php
                                $productModel = $cartProducts->get($id);
                                $maxQty = $productModel ? (int) ($productModel->stock ?? $productModel->quantity ?? 0) : null;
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
                                            <span class="text-xs text-gray-400 font-medium">
                                                {{ __('Verified item') }}
                                                @if(!is_null($maxQty))
                                                    · {{ __('In stock') }}: {{ $maxQty }}
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Price -->
                                <td class="py-4 px-6 text-gray-600 font-bold text-sm">
                                    {{ number_format($details['price'], 2) }} ETB
                                </td>

                                <!-- Quantity Update Form -->
                                <td class="py-4 px-6">
                                    <form id="cart-update-form-{{ $id }}" action="{{ route('cart.update', $id) }}" method="POST" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input
                                            type="number"
                                            name="quantity"
                                            value="{{ $details['quantity'] }}"
                                            min="1"
                                            @if(!is_null($maxQty)) max="{{ $maxQty }}" @endif
                                            step="1"
                                            class="w-16 px-2 py-1.5 border border-gray-300 rounded-xl text-sm text-center font-bold"
                                        >
                                        <button
                                            type="submit"
                                            onclick="event.stopPropagation(); const f = this.closest('form'); if (f) { f.submit(); }"
                                            class="text-xs bg-gray-900 text-white px-3 py-1.5 rounded-xl hover:bg-gray-800 font-bold transition"
                                        >
                                            {{ __('Update') }}
                                        </button>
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
                <div class="flex flex-col items-center justify-between gap-6 border-t border-slate-200 bg-slate-50 p-6 sm:flex-row sm:p-8">
                    <div>
                        <span class="text-xs font-bold text-gray-400 block uppercase tracking-wider">{{ __('Total cart amount') }}</span>
                        <span class="text-3xl font-black text-gray-900">
                            {{ number_format($grandTotal, 2) }} <span class="text-amber-600 text-xl">ETB</span>
                        </span>
                    </div>

                    <div class="grid w-full gap-3 sm:w-auto">
                        <a href="{{ route('checkout.index') }}" class="block rounded-full border border-amber-400 bg-amber-300 px-8 py-4 text-center font-black tracking-wide text-slate-950 shadow-sm transition hover:bg-amber-400">
                            {{ __('Proceed to checkout') }} 🔒
                        </a>
                        <p class="text-center text-xs text-slate-500">{{ __('Secure checkout with local payment options') }}</p>
                    </div>
                </div>
            </div>

        @else
            <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center shadow-sm sm:p-16">
                <div class="mb-4 text-6xl">🛒</div>
                <h3 class="mb-2 text-2xl font-black text-slate-900">{{ __('Your cart is empty') }}</h3>
                <p class="mb-6 text-sm font-medium text-slate-500">{{ __("You haven't added any products to your cart yet.") }}</p>
                <a href="{{ route('home') }}" class="inline-block rounded-full bg-amber-300 px-8 py-3.5 font-black text-slate-900 shadow-lg transition hover:bg-amber-400">
                    {{ __('Start shopping') }} ✨
                </a>
            </div>
        @endif
    </main>

    @include('layouts.storefront-footer')
</body>
</html>