<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Track an order') }} - HabeshaCart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900">
    @include('layouts.storefront-header')

    <main class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="mb-5">
            <x-back-button :fallback="route('home')" />
        </div>
        <div class="mb-8">
            <p class="text-sm font-bold uppercase tracking-[0.18em] text-teal-700">{{ __('HabeshaCart delivery updates') }}</p>
            <h1 class="mt-2 text-3xl font-black tracking-tight text-slate-950">{{ __('Track your order') }}</h1>
            <p class="mt-2 text-slate-600">{{ __('Enter the tracking number from your order confirmation to see its latest delivery status.') }}</p>
        </div>

        <form action="{{ route('track-order.index') }}" method="GET" class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="tracking_number" class="mb-2 block text-sm font-bold text-slate-800">{{ __('Tracking number') }}</label>
                <input id="tracking_number"
                       name="tracking_number"
                       type="text"
                       value="{{ old('tracking_number', $trackingNumber) }}"
                       placeholder="HC-2026-ABC123"
                       maxlength="14"
                       autocomplete="off"
                       required
                       class="w-full rounded-xl border border-slate-300 px-4 py-3 font-mono uppercase tracking-wide text-slate-900 focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20">
                @error('tracking_number')
                    <p class="mt-2 text-sm font-semibold text-rose-700">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="rounded-xl bg-teal-800 px-6 py-3 font-bold text-white transition hover:bg-teal-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-800">
                {{ __('Track order') }}
            </button>
        </form>

        @if ($trackingNumber && ! $order)
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-900" role="status">
                {{ __('No order was found for tracking number :number.', ['number' => $trackingNumber]) }}
            </div>
        @endif

        @if ($order)
            @php($statusStyles = [
                'Order Placed' => 'bg-slate-100 text-slate-800 ring-slate-200',
                'Packed' => 'bg-indigo-100 text-indigo-800 ring-indigo-200',
                'In Transit' => 'bg-blue-100 text-blue-800 ring-blue-200',
                'Out for Delivery' => 'bg-amber-100 text-amber-900 ring-amber-200',
                'Delivered' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
            ])
            <section class="mt-8 grid gap-6 lg:grid-cols-[1.15fr_0.85fr]">
                <div class="space-y-6">
                    <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Tracking number') }}</p>
                                <p class="mt-1 font-mono text-xl font-black text-slate-950">{{ $order->tracking_number }}</p>
                            </div>
                            <span class="inline-flex w-fit rounded-full px-3 py-1 text-sm font-bold ring-1 ring-inset {{ $statusStyles[$order->delivery_status] ?? 'bg-slate-100 text-slate-800 ring-slate-200' }}">
                                {{ __($order->delivery_status) }}
                            </span>
                        </div>
                        <div class="mt-6 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Current location') }}</p>
                                <p class="mt-1 font-semibold text-slate-900">{{ $order->current_location }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Last updated') }}</p>
                                <p class="mt-1 font-semibold text-slate-900">{{ $order->updated_at->locale(app()->getLocale())->translatedFormat('M d, Y · H:i') }}</p>
                            </div>
                        </div>
                    </article>

                    <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h2 class="text-lg font-extrabold text-slate-950">{{ __('Tracking history') }}</h2>
                        <ol class="mt-5">
                            @forelse ($order->trackingEvents as $event)
                                <li class="relative flex gap-4 pb-7 last:pb-0">
                                    @unless ($loop->last)
                                        <span class="absolute left-[11px] top-6 h-full w-px bg-slate-200" aria-hidden="true"></span>
                                    @endunless
                                    <span class="relative mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full {{ $loop->last ? 'bg-teal-700 text-white' : 'bg-teal-100 text-teal-800' }}" aria-hidden="true">
                                        <span class="h-2 w-2 rounded-full bg-current"></span>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-col justify-between gap-1 sm:flex-row sm:items-start">
                                            <h3 class="font-bold text-slate-900">{{ __($event->status) }}</h3>
                                            <time class="text-xs text-slate-500">{{ $event->created_at->locale(app()->getLocale())->translatedFormat('M d, Y · H:i') }}</time>
                                        </div>
                                        <p class="mt-1 text-sm font-medium text-slate-700">{{ $event->location }}</p>
                                        @if ($event->description)
                                            <p class="mt-1 text-sm leading-6 text-slate-600">{{ $event->description }}</p>
                                        @endif
                                    </div>
                                </li>
                            @empty
                                <li class="text-sm text-slate-500">{{ __('Tracking updates will appear here.') }}</li>
                            @endforelse
                        </ol>
                    </article>
                </div>

                <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-extrabold text-slate-950">{{ __('Items in this order') }}</h2>
                    <ul class="mt-4 divide-y divide-slate-100">
                        @foreach ($order->items as $item)
                            <li class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                <span class="font-semibold text-slate-800">{{ $item->product?->name ?? __('Item no longer available') }}</span>
                                <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">{{ __('Qty') }}: {{ $item->quantity }}</span>
                            </li>
                        @endforeach
                    </ul>
                </aside>
            </section>
        @endif

        @auth
            <p class="mt-8 text-center text-sm text-slate-600">
                {{ __('Looking for all your purchases?') }}
                <a href="{{ route('orders.index') }}" class="font-bold text-teal-800 underline hover:text-teal-950">{{ __('View your orders') }}</a>
            </p>
        @endauth
    </main>

    @include('layouts.storefront-footer')
</body>
</html>
