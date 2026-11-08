<header class="sticky top-0 z-40 text-white shadow-md">
    <div class="bg-slate-950">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-3 px-4 py-3 sm:gap-5 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="shrink-0 rounded px-1 py-1 text-lg font-black tracking-tight hover:outline hover:outline-1 hover:outline-white sm:text-2xl" aria-label="{{ __('HabeshaCart home') }}">
                <span class="text-white">HABESHA</span><span class="text-amber-400">CART</span>
            </a>

            <div class="hidden shrink-0 text-xs leading-tight sm:block">
                <span class="block text-slate-300">{{ __('Delivering across') }}</span>
                <span class="font-bold">{{ __('Ethiopia') }}</span>
            </div>

            <form action="{{ route('home') }}" method="GET" role="search" class="order-3 flex w-full flex-none overflow-hidden rounded-lg border-2 border-transparent bg-white focus-within:border-amber-400 md:order-none md:flex-1">
                @if (request('category'))
                    <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                <label for="store-search" class="sr-only">{{ __('Search products') }}</label>
                <input id="store-search" type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('Search HabeshaCart') }}" class="min-w-0 flex-1 border-0 px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:ring-0 sm:px-4">
                <button type="submit" class="flex shrink-0 items-center justify-center bg-amber-400 px-4 text-slate-950 transition hover:bg-amber-300" aria-label="{{ __('Search') }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke-width="2"></circle><path d="m20 20-4-4" stroke-linecap="round" stroke-width="2"></path></svg>
                </button>
            </form>

            <nav class="ml-auto flex shrink-0 items-center gap-3 text-xs sm:gap-5 sm:text-sm" aria-label="{{ __('Main navigation') }}">
                @auth
                    <a href="{{ route('orders.index') }}" class="hidden leading-tight hover:text-amber-300 sm:block">
                        <span class="block text-[11px] text-slate-300">{{ __('Your') }}</span>
                        <span class="font-bold">{{ __('Orders') }}</span>
                    </a>
                    <a href="{{ route('wishlist.index') }}" class="hidden font-bold hover:text-amber-300 sm:block">{{ __('Wishlist') }}</a>
                    <a href="{{ route('dashboard') }}" class="hidden font-bold hover:text-amber-300 sm:block">{{ __('Account') }}</a>
                @else
                    <a href="{{ route('login') }}" class="hidden leading-tight hover:text-amber-300 sm:block">
                        <span class="block text-[11px] text-slate-300">{{ __('Hello, sign in') }}</span>
                        <span class="font-bold">{{ __('Account') }}</span>
                    </a>
                    <a href="{{ route('login') }}" class="font-bold hover:text-amber-300 sm:hidden">{{ __('Sign in') }}</a>
                @endauth
                <a href="{{ route('cart.index') }}" class="relative flex items-center gap-1 font-extrabold hover:text-amber-300" aria-label="{{ __('Shopping cart') }}">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3h2l2.2 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.4L22 8H6"></path><circle cx="10" cy="20" r="1"></circle><circle cx="18" cy="20" r="1"></circle></svg>
                    <span class="hidden sm:inline">{{ __('Cart') }}</span>
                    @php($cartCount = collect(session('cart', []))->sum('quantity'))
                    @if ($cartCount > 0)
                        <span class="absolute -right-2 -top-2 flex h-5 min-w-5 items-center justify-center rounded-full bg-amber-400 px-1 text-[10px] font-black text-slate-950">{{ $cartCount }}</span>
                    @endif
                </a>
            </nav>
        </div>
    </div>
    <div class="bg-slate-800">
        <div class="mx-auto flex max-w-7xl items-center gap-5 overflow-x-auto px-4 py-2 text-xs font-semibold sm:px-6 sm:text-sm lg:px-8">
            <a href="{{ route('products.index') }}" class="shrink-0 rounded border border-white/30 px-3 py-1.5 hover:border-amber-300 hover:text-amber-300">{{ __('All products') }}</a>
            <a href="{{ route('cart.index') }}" class="shrink-0 hover:text-amber-300">{{ __('Shopping cart') }}</a>
            @auth
                <a href="{{ route('wishlist.index') }}" class="shrink-0 hover:text-amber-300">{{ __('Wishlist') }}</a>
            @endauth
            <a href="{{ route('vendor.register') }}" class="shrink-0 hover:text-amber-300">{{ __('Sell on HabeshaCart') }}</a>
            <a href="{{ route('about') }}" class="shrink-0 hover:text-amber-300">{{ __('About us') }}</a>
            <span class="ml-auto hidden shrink-0 text-slate-300 sm:block">{{ __('Shop local. Delivered with care.') }}</span>
            @include('layouts.language-switcher', ['onDark' => true])
        </div>
    </div>
</header>
