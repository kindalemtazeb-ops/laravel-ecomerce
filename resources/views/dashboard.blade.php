<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-black leading-tight text-slate-950">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-8 sm:py-12">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="rounded-2xl bg-slate-950 p-6 text-white shadow-sm sm:p-8">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-amber-300">{{ __('Your marketplace account') }}</p>
                <h1 class="mt-2 text-2xl font-black sm:text-3xl">{{ __('Welcome back to HabeshaCart.') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-300">{{ __('Manage your purchases and account settings in one place.') }}</p>
                <a href="{{ route('products.index') }}" class="mt-5 inline-flex rounded-full border border-amber-400 bg-amber-300 px-5 py-2.5 text-sm font-bold text-slate-950 transition hover:bg-amber-400">
                    {{ __('Shop products') }}
                </a>
            </section>

            <section class="grid gap-4 sm:grid-cols-2">
                <a href="{{ route('orders.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-300 hover:shadow-md">
                    <p class="text-xs font-bold uppercase tracking-widest text-indigo-700">{{ __('Orders') }}</p>
                    <h2 class="mt-2 text-lg font-extrabold text-slate-950">{{ __('My order history') }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ __('Track the status and details of your orders in real time.') }}</p>
                </a>
                <a href="{{ route('wishlist.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-300 hover:shadow-md">
                    <p class="text-xs font-bold uppercase tracking-widest text-indigo-700">{{ __('Wishlist') }}</p>
                    <h2 class="mt-2 text-lg font-extrabold text-slate-950">{{ __('My wishlist') }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ __('Review products you have saved for later.') }}</p>
                </a>
            </section>
        </div>
    </div>
</x-app-layout>
