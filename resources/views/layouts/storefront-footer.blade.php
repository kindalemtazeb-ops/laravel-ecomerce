<footer class="mt-10 bg-slate-950 text-slate-300">
    <div class="border-b border-slate-800 bg-slate-900 px-4 py-3 text-center text-xs font-semibold text-slate-200">
        {{ __('Shop local. Delivered with care.') }}
    </div>
    <div class="mx-auto grid max-w-7xl grid-cols-1 gap-8 px-4 py-10 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
        <div class="min-w-0">
            <a href="{{ route('home') }}" aria-label="{{ __('HabeshaCart home') }}" class="inline-flex rounded-sm text-lg font-black tracking-tight text-white transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950">HABESHA<span class="text-amber-400">CART</span></a>
            <p class="mt-3 max-w-xs text-sm leading-6 text-slate-400">{{ __('A marketplace for discovering trusted local stores and products across Ethiopia.') }}</p>
        </div>
        <nav aria-labelledby="footer-shop-heading">
            <h2 id="footer-shop-heading" class="text-sm font-extrabold text-white">{{ __('Shop') }}</h2>
            <ul class="mt-3 flex flex-col gap-2 text-sm">
                <li><a href="{{ route('products.index') }}" class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950">{{ __('All products') }}</a></li>
                <li><a href="{{ route('cart.index') }}" class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950">{{ __('Shopping cart') }}</a></li>
                <li><a href="{{ route('track-order.index') }}" class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950">{{ __('Track an order') }}</a></li>
                @auth
                    <li><a href="{{ route('orders.index') }}" class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950">{{ __('My orders') }}</a></li>
                @else
                    <li><a href="{{ route('login') }}" class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950">{{ __('Sign in') }}</a></li>
                @endauth
            </ul>
        </nav>
        <nav aria-labelledby="footer-sell-heading">
            <h2 id="footer-sell-heading" class="text-sm font-extrabold text-white">{{ __('Sell with us') }}</h2>
            <ul class="mt-3 flex flex-col gap-2 text-sm">
                <li><a href="{{ route('vendor.register') }}" class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950">{{ __('Become a seller') }}</a></li>
                <li><a href="{{ route('about') }}" class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950">{{ __('About HabeshaCart') }}</a></li>
                <li><a href="{{ route('contact') }}" class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950">{{ __('Contact support') }}</a></li>
                <li><a href="{{ route('help.index') }}" class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950">{{ __('Help & support') }}</a></li>
            </ul>
        </nav>
        <nav aria-labelledby="footer-information-heading">
            <h2 id="footer-information-heading" class="text-sm font-extrabold text-white">{{ __('Information') }}</h2>
            <ul class="mt-3 flex flex-col gap-2 text-sm">
                <li><a href="{{ route('privacy') }}" class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950">{{ __('Privacy policy') }}</a></li>
                <li><a href="{{ route('terms') }}" class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950">{{ __('Terms and conditions') }}</a></li>
            </ul>
        </nav>
    </div>
    <div class="border-t border-slate-800 px-4 py-4 text-center text-xs text-slate-500">
        &copy; {{ date('Y') }} HabeshaCart. {{ __('All rights reserved.') }}
    </div>
</footer>
