<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Manage orders') }} - HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900">
    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="mb-6 flex flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-700">{{ __('Vendor dashboard') }}</p>
                <h1 class="mt-1 text-2xl font-black text-slate-950">{{ __('Manage orders') }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ __('Update shipment status and location for orders containing your products.') }}</p>
            </div>
            <a href="{{ route('vendor.dashboard') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-bold text-slate-700 transition hover:bg-slate-50">
                {{ __('Back to dashboard') }}
            </a>
        </header>

        @if (session('success'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <section class="space-y-5">
            @forelse ($orders as $order)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-col justify-between gap-4 border-b border-slate-100 pb-4 sm:flex-row sm:items-start">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Order') }} #{{ $order->id }}</p>
                            <p class="mt-1 font-mono text-lg font-black text-slate-950">{{ $order->tracking_number }}</p>
                            <p class="mt-1 text-sm text-slate-600">{{ $order->created_at->locale(app()->getLocale())->translatedFormat('M d, Y · H:i') }}</p>
                        </div>
                        <div class="sm:text-right">
                            <p class="text-sm font-bold text-indigo-800">{{ __($order->delivery_status) }}</p>
                            <p class="mt-1 text-sm text-slate-600">{{ $order->current_location }}</p>
                        </div>
                    </div>

                    <div class="grid gap-5 pt-4 lg:grid-cols-[1fr_1.2fr]">
                        <div class="space-y-4">
                            <div>
                                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">{{ __('Your items in this order') }}</h2>
                                <ul class="mt-2 flex flex-col gap-2 text-sm">
                                    @foreach ($order->items as $item)
                                        <li class="flex justify-between gap-3">
                                            <span class="font-semibold text-slate-800">{{ $item->product?->name ?? __('Item no longer available') }}</span>
                                            <span class="shrink-0 text-slate-600">{{ __('Qty') }}: {{ $item->quantity }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                            <div class="rounded-xl bg-slate-50 p-4 text-sm">
                                <p><span class="font-bold text-slate-700">{{ __('Delivery address') }}:</span> {{ $order->shipping_address }}</p>
                                <p class="mt-2"><span class="font-bold text-slate-700">{{ __('Phone') }}:</span> {{ $order->phone }}</p>
                            </div>
                            <a href="{{ route('track-order.index', ['tracking_number' => $order->tracking_number]) }}" class="inline-flex text-sm font-bold text-teal-800 underline hover:text-teal-950">
                                {{ __('View public tracking page') }}
                            </a>
                        </div>

                        <form action="{{ route('vendor.orders.tracking.update', $order) }}" method="POST" class="grid gap-3 rounded-xl border border-slate-200 p-4 sm:grid-cols-2">
                            @csrf
                            @method('PUT')
                            <div>
                                <label for="delivery_status_{{ $order->id }}" class="mb-1.5 block text-xs font-bold text-slate-700">{{ __('Delivery status') }}</label>
                                <select id="delivery_status_{{ $order->id }}" name="delivery_status" required class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-700 focus:ring-indigo-700">
                                    @foreach ($deliveryStatuses as $deliveryStatus)
                                        <option value="{{ $deliveryStatus }}" @selected($order->delivery_status === $deliveryStatus)>{{ __($deliveryStatus) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="location_{{ $order->id }}" class="mb-1.5 block text-xs font-bold text-slate-700">{{ __('Current location') }}</label>
                                <input id="location_{{ $order->id }}" name="location" type="text" value="{{ old('location', $order->current_location) }}" maxlength="255" required class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-700 focus:ring-indigo-700">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="description_{{ $order->id }}" class="mb-1.5 block text-xs font-bold text-slate-700">{{ __('Update note') }}</label>
                                <textarea id="description_{{ $order->id }}" name="description" rows="2" maxlength="1000" class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-700 focus:ring-indigo-700">{{ old('description') }}</textarea>
                            </div>
                            <div class="sm:col-span-2 sm:text-right">
                                <button type="submit" class="rounded-lg bg-indigo-700 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-indigo-800">
                                    {{ __('Save tracking update') }}
                                </button>
                            </div>
                        </form>
                    </div>

                    @if ($order->trackingEvents->isNotEmpty())
                        <details class="mt-5 border-t border-slate-100 pt-4">
                            <summary class="cursor-pointer text-sm font-bold text-slate-700">{{ __('Tracking history') }}</summary>
                            <ol class="mt-3 flex flex-col gap-3">
                                @foreach ($order->trackingEvents as $event)
                                    <li class="text-sm">
                                        <span class="font-bold text-slate-800">{{ __($event->status) }}</span>
                                        <span class="text-slate-600"> · {{ $event->location }} · {{ $event->created_at->locale(app()->getLocale())->translatedFormat('M d, Y · H:i') }}</span>
                                        @if ($event->description)
                                            <p class="mt-1 text-slate-600">{{ $event->description }}</p>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        </details>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center shadow-sm">
                    <h2 class="text-lg font-bold text-slate-800">{{ __('No orders for your products yet') }}</h2>
                </div>
            @endforelse
        </section>

        <div class="mt-6">{{ $orders->links() }}</div>
    </main>
</body>
</html>
