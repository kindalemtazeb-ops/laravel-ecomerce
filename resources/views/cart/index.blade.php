<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Shopping cart') }} - HABESHACART</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans antialiased text-slate-900">
    @include('layouts.storefront-header')

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-10">
        <div class="mb-4">
            <x-back-button :fallback="route('home')" />
        </div>
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-700">{{ __('HabeshaCart') }}</p>
                <h1 class="mt-1 text-2xl font-black tracking-tight text-slate-950 sm:text-3xl">{{ __('Your shopping cart') }}</h1>
            </div>
            <a href="{{ route('home') }}" class="shrink-0 text-sm font-bold text-indigo-700 transition hover:text-indigo-900">
                ← {{ __('Continue shopping') }}
            </a>
        </div>

        <div id="cart-feedback" class="mb-6 hidden rounded-2xl border p-4 text-sm font-bold shadow-sm" role="status"></div>

        @if (session('success'))
            <div class="mb-6 flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-bold text-emerald-800 shadow-sm" role="status">
                <span>✅</span> {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 flex items-center gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-bold text-red-800 shadow-sm" role="alert">
                <span>⚠️</span> {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 shadow-sm" role="alert">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($cart !== [])
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[42rem] border-collapse text-left">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-black uppercase tracking-widest text-slate-500">
                                <th scope="col" class="px-6 py-4">{{ __('Product item') }}</th>
                                <th scope="col" class="px-6 py-4">{{ __('Price') }}</th>
                                <th scope="col" class="px-6 py-4">{{ __('Quantity') }}</th>
                                <th scope="col" class="px-6 py-4">{{ __('Total') }}</th>
                                <th scope="col" class="px-6 py-4 text-center">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @php
                                $grandTotal = 0;
                            @endphp
                            @foreach ($cart as $id => $details)
                                @php
                                    $productModel = $cartProducts->get($id);
                                    $maxQty = $productModel ? (int) $productModel->stock : 0;
                                    $quantity = (int) ($details['quantity'] ?? 1);
                                    $quantity = max(1, $quantity);
                                    $isAvailable = $productModel?->status === 'approved' && $quantity > 0 && $quantity <= $maxQty;
                                    $unitPrice = $productModel ? (float) $productModel->price : 0;
                                    $subtotal = $isAvailable ? $unitPrice * $quantity : 0;
                                    $grandTotal += $subtotal;
                                @endphp
                                <tr class="transition hover:bg-gray-50/50" data-cart-row="{{ $id }}" data-unit-price="{{ $unitPrice }}" data-max-qty="{{ $maxQty }}">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-4">
                                            <img src="{{ $productModel?->imageUrl() ?? asset('images/products/electronics.jpg') }}"
                                                 alt="{{ $productModel?->name ?? $details['name'] ?? __('Item no longer available') }}"
                                                 class="h-14 w-14 rounded-xl border border-gray-100 object-cover shadow-sm">
                                            <div class="min-w-0">
                                                <h2 class="break-words text-sm font-black text-gray-900">{{ $productModel?->name ?? $details['name'] ?? __('Item no longer available') }}</h2>
                                                <span class="text-xs font-medium text-gray-500">
                                                    @if ($isAvailable)
                                                        {{ __('In stock') }}: {{ $maxQty }}
                                                    @else
                                                        {{ __('This product is no longer available.') }}
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm font-bold text-gray-600">
                                        @if ($productModel)
                                            {{ number_format($unitPrice, 2) }} ETB
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        @if ($productModel && $productModel->status === 'approved' && $maxQty > 0)
                                            <form action="{{ route('cart.update', $id) }}" method="POST" class="js-cart-update-form inline-flex items-center gap-2" data-item-id="{{ $id }}">
                                                @csrf
                                                @method('PATCH')

                                                <div class="inline-flex items-center rounded-full border border-slate-300 bg-white px-1.5 py-1 shadow-2xs">
                                                    <button type="button"
                                                            class="js-qty-dec flex h-7 w-7 items-center justify-center rounded-full text-base font-black text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                                                            aria-label="{{ __('Decrease quantity') }}"
                                                            @if($quantity <= 1) disabled @endif>
                                                        &minus;
                                                    </button>

                                                    <input id="quantity-{{ $id }}"
                                                           type="number"
                                                           name="quantity"
                                                           value="{{ $quantity }}"
                                                           min="1"
                                                           max="{{ $maxQty }}"
                                                           step="1"
                                                           required
                                                           class="js-qty-input w-12 border-0 bg-transparent p-0 text-center text-sm font-black text-slate-900 focus:ring-0">

                                                    <button type="button"
                                                            class="js-qty-inc flex h-7 w-7 items-center justify-center rounded-full text-base font-black text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                                                            aria-label="{{ __('Increase quantity') }}"
                                                            @if($quantity >= $maxQty) disabled @endif>
                                                        +
                                                    </button>
                                                </div>

                                                <button type="submit" class="rounded-xl bg-gray-900 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-gray-800">
                                                    {{ __('Update') }}
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-sm text-slate-500">—</span>
                                        @endif
                                    </td>
                                    <td class="js-item-subtotal px-6 py-4 text-base font-black text-indigo-600">
                                        {{ number_format($subtotal, 2) }} ETB
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <form action="{{ route('cart.remove', $id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="mx-auto flex h-9 w-9 items-center justify-center rounded-xl bg-red-50 font-bold text-red-600 shadow-sm transition hover:bg-red-100" aria-label="{{ __('Remove item') }}: {{ $productModel?->name ?? $details['name'] ?? '' }}">
                                                <span aria-hidden="true">🗑️</span>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col items-center justify-between gap-6 border-t border-slate-200 bg-slate-50 p-6 sm:flex-row sm:p-8">
                    <div>
                        <span class="block text-xs font-bold uppercase tracking-wider text-gray-500">{{ __('Total cart amount') }}</span>
                        <span id="cart-grand-total" class="text-3xl font-black text-gray-900">
                            {{ number_format($grandTotal, 2) }}
                        </span>
                        <span class="text-xl font-black text-amber-600">ETB</span>
                    </div>

                    <div class="grid w-full gap-3 sm:w-auto">
                        @if ($cartIsAvailable)
                            <a href="{{ route('checkout.index') }}" class="block rounded-full border border-amber-400 bg-amber-300 px-8 py-4 text-center font-black tracking-wide text-slate-950 shadow-sm transition hover:bg-amber-400">
                                {{ __('Proceed to checkout') }} 🔒
                            </a>
                        @else
                            <p class="max-w-sm text-center text-sm font-semibold text-rose-700" role="status">{{ __('Please update or remove unavailable items before checkout.') }}</p>
                        @endif
                        <p class="text-center text-xs text-slate-500">{{ __('Secure checkout with local payment options') }}</p>
                    </div>
                </div>
            </div>
        @else
            <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center shadow-sm sm:p-16">
                <div class="mb-4 text-6xl" aria-hidden="true">🛒</div>
                <h2 class="mb-2 text-2xl font-black text-slate-900">{{ __('Your cart is empty') }}</h2>
                <p class="mb-6 text-sm font-medium text-slate-500">{{ __("You haven't added any products to your cart yet.") }}</p>
                <a href="{{ route('home') }}" class="inline-block rounded-full bg-amber-300 px-8 py-3.5 font-black text-slate-900 shadow-lg transition hover:bg-amber-400">
                    {{ __('Start shopping') }} ✨
                </a>
            </div>
        @endif
    </main>

    @include('layouts.storefront-footer')

    <script>
        (function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const feedbackEl = document.getElementById('cart-feedback');
            const grandTotalEl = document.getElementById('cart-grand-total');

            function showFeedback(message, isError = false) {
                if (!feedbackEl) return;
                feedbackEl.textContent = message;
                feedbackEl.classList.remove(
                    'hidden',
                    'border-emerald-200', 'bg-emerald-50', 'text-emerald-800',
                    'border-red-200', 'bg-red-50', 'text-red-800'
                );
                if (isError) {
                    feedbackEl.classList.add('border-red-200', 'bg-red-50', 'text-red-800');
                } else {
                    feedbackEl.classList.add('border-emerald-200', 'bg-emerald-50', 'text-emerald-800');
                }
            }

            function recalcTotals() {
                let total = 0;
                let totalQty = 0;

                document.querySelectorAll('tr[data-cart-row]').forEach((row) => {
                    const unitPrice = parseFloat(row.getAttribute('data-unit-price') || '0');
                    const input = row.querySelector('.js-qty-input');
                    const decBtn = row.querySelector('.js-qty-dec');
                    const incBtn = row.querySelector('.js-qty-inc');
                    const subtotalEl = row.querySelector('.js-item-subtotal');
                    const maxQty = parseInt(row.getAttribute('data-max-qty') || '999999', 10);

                    if (!input) return;
                    let qty = parseInt(input.value || '1', 10);
                    if (isNaN(qty) || qty < 1) qty = 1;
                    if (qty > maxQty) qty = maxQty;
                    input.value = qty;

                    if (decBtn) decBtn.disabled = qty <= 1;
                    if (incBtn) incBtn.disabled = qty >= maxQty;

                    const lineTotal = unitPrice * qty;
                    total += lineTotal;
                    totalQty += qty;

                    if (subtotalEl) {
                        subtotalEl.textContent = lineTotal.toFixed(2) + ' ETB';
                    }
                });

                if (grandTotalEl) {
                    grandTotalEl.textContent = total.toFixed(2);
                }

                // Header Cart badge ካለ በቀላሉ ማዘመን
                document.querySelectorAll('[data-cart-count]').forEach((badge) => {
                    badge.textContent = totalQty;
                });
            }

            async function sendCartUpdate(form) {
                const formData = new FormData(form);
                const url = form.getAttribute('action');

                try {
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json, text/html'
                        },
                        body: formData
                    });

                    if (response.ok) {
                        recalcTotals();
                        showFeedback(@json(__('Cart updated.')), false);
                    } else {
                        form.submit();
                    }
                } catch (_) {
                    form.submit();
                }
            }

            document.querySelectorAll('.js-cart-update-form').forEach((form) => {
                const decBtn = form.querySelector('.js-qty-dec');
                const incBtn = form.querySelector('.js-qty-inc');
                const input = form.querySelector('.js-qty-input');
                const row = form.closest('tr[data-cart-row]');
                const maxQty = parseInt(row?.getAttribute('data-max-qty') || '999999', 10);

                decBtn?.addEventListener('click', () => {
                    let val = parseInt(input.value || '1', 10) - 1;
                    if (val < 1) val = 1;
                    input.value = val;
                    recalcTotals();
                    sendCartUpdate(form);
                });

                incBtn?.addEventListener('click', () => {
                    let val = parseInt(input.value || '1', 10) + 1;
                    if (val > maxQty) val = maxQty;
                    input.value = val;
                    recalcTotals();
                    sendCartUpdate(form);
                });

                form.addEventListener('submit', (e) => {
                    e.preventDefault();
                    recalcTotals();
                    sendCartUpdate(form);
                });
            });

            recalcTotals();
        })();
    </script>
</body>
</html>