<footer class="mt-10 bg-slate-950 text-slate-300">
    <div class="border-b border-slate-800 bg-slate-900 px-4 py-3 text-center text-xs font-semibold text-slate-200">
        {{ __('Shop local. Delivered with care.') }}
    </div>
    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
        <div>
            <a href="{{ route('home') }}" class="text-lg font-black tracking-tight text-white">HABESHA<span class="text-amber-400">CART</span></a>
            <p class="mt-3 max-w-xs text-sm leading-6 text-slate-400">{{ __('A marketplace for discovering trusted local stores and products across Ethiopia.') }}</p>
        </div>
        <div>
            <h2 class="text-sm font-extrabold text-white">{{ __('Shop') }}</h2>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a href="{{ route('products.index') }}" class="hover:text-amber-300">{{ __('All products') }}</a></li>
                <li><a href="{{ route('cart.index') }}" class="hover:text-amber-300">{{ __('Shopping cart') }}</a></li>
                @auth
                    <li><a href="{{ route('orders.index') }}" class="hover:text-amber-300">{{ __('My orders') }}</a></li>
                @else
                    <li><a href="{{ route('login') }}" class="hover:text-amber-300">{{ __('Sign in') }}</a></li>
                @endauth
            </ul>
        </div>
        <div>
            <h2 class="text-sm font-extrabold text-white">{{ __('Sell with us') }}</h2>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a href="{{ route('vendor.register') }}" class="hover:text-amber-300">{{ __('Become a seller') }}</a></li>
                <li><a href="{{ route('about') }}" class="hover:text-amber-300">{{ __('About HabeshaCart') }}</a></li>
                <li><a href="{{ route('contact') }}" class="hover:text-amber-300">{{ __('Contact support') }}</a></li>
            </ul>
        </div>
        <div>
            <h2 class="text-sm font-extrabold text-white">{{ __('Information') }}</h2>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a href="{{ route('privacy') }}" class="hover:text-amber-300">{{ __('Privacy policy') }}</a></li>
                <li><a href="{{ route('terms') }}" class="hover:text-amber-300">{{ __('Terms and conditions') }}</a></li>
            </ul>
        </div>
    </div>
    <div class="border-t border-slate-800 px-4 py-4 text-center text-xs text-slate-500">
        &copy; {{ date('Y') }} HabeshaCart. {{ __('All rights reserved.') }}
    </div>
</footer>
