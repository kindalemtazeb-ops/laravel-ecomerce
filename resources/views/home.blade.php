{{-- Full-Bleed E-Commerce Hero (Tedbabe-inspired layout adapted for HabeshaCart) --}}
<section class="relative overflow-hidden bg-slate-950 text-white">
    {{-- Background Image --}}
    <div class="absolute inset-0">
        <img src="{{ asset('images/hero-marketplace.png') }}"
             alt="{{ __('HabeshaCart online marketplace and local shopping') }}"
             onerror="this.style.display='none';"
             class="h-full w-full object-cover object-center opacity-55">
        <div class="absolute inset-0 bg-gradient-to-b from-slate-950/75 via-slate-950/70 to-slate-950/90"></div>
    </div>

    <div class="relative z-10 mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
        {{-- Centered Feature Card over Background Image --}}
        <div class="mx-auto max-w-4xl rounded-3xl border border-white/15 bg-slate-950/80 px-6 py-9 text-center shadow-2xl backdrop-blur-md sm:px-12 sm:py-12">
            <div class="inline-flex flex-wrap items-center justify-center gap-2 rounded-full border border-amber-400/30 bg-amber-400/10 px-4 py-1.5 text-xs font-bold text-amber-300">
                <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                <span>{{ __('HabeshaCart Marketplace') }}</span>
                <span class="rounded-full bg-amber-400 px-2 py-0.5 text-[10px] font-black uppercase text-slate-950">{{ __('Shop Local') }}</span>
            </div>

            <h1 class="mt-5 text-3xl font-black leading-tight tracking-tight text-white sm:text-5xl">
                {{ __('Discover something great today.') }}
            </h1>

            <p class="mx-auto mt-4 max-w-2xl text-sm leading-relaxed text-slate-200 sm:text-base">
                {{ __('Shop trusted local stores, find everyday essentials, and support independent Ethiopian sellers all in one place.') }}
            </p>

            <div class="mt-7 flex flex-wrap items-center justify-center gap-3.5">
                <a href="#products-section"
                   class="inline-flex items-center gap-2 rounded-xl bg-amber-400 px-6 py-3.5 text-sm font-extrabold text-slate-950 shadow-lg shadow-amber-400/20 transition hover:-translate-y-0.5 hover:bg-amber-300">
                    <span>{{ __('Shop products') }}</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>

                <a href="{{ route('products.index') }}"
                   class="inline-flex items-center rounded-xl border border-white/25 bg-white/10 px-6 py-3.5 text-sm font-bold text-white transition hover:bg-white/15">
                    {{ __('Browse all products') }}
                </a>
            </div>
        </div>

        {{-- 4 Highlight Tabs Strip (like 01 / 02 / 03 / 04 strip) --}}
        <div class="mt-8 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <a href="#products-section" class="rounded-2xl border border-amber-400/50 bg-slate-900/90 p-4 text-left backdrop-blur-sm transition hover:border-amber-400">
                <p class="text-[11px] font-black tracking-wider text-amber-400">01 {{ __('VERIFIED SELLERS') }}</p>
                <p class="mt-1 text-sm font-extrabold text-white">{{ __('Trusted Local Shops') }}</p>
                <p class="mt-0.5 text-xs text-slate-300">{{ __('Quality goods from Ethiopian merchants') }}</p>
            </a>

            <a href="#categories-heading" class="rounded-2xl border border-white/15 bg-slate-900/75 p-4 text-left backdrop-blur-sm transition hover:border-white/35">
                <p class="text-[11px] font-black tracking-wider text-sky-300">02 {{ __('CATEGORIES') }}</p>
                <p class="mt-1 text-sm font-extrabold text-white">{{ __('Everyday Essentials') }}</p>
                <p class="mt-0.5 text-xs text-slate-300">{{ __('Filter quickly by category or search') }}</p>
            </a>

            <a href="{{ route('cart.index') }}" class="rounded-2xl border border-white/15 bg-slate-900/75 p-4 text-left backdrop-blur-sm transition hover:border-white/35">
                <p class="text-[11px] font-black tracking-wider text-emerald-300">03 {{ __('ETB CHECKOUT') }}</p>
                <p class="mt-1 text-sm font-extrabold text-white">{{ __('Simple Shopping Cart') }}</p>
                <p class="mt-0.5 text-xs text-slate-300">{{ __('Clear pricing in Ethiopian Birr') }}</p>
            </a>

            <a href="{{ route('vendor.register') }}" class="rounded-2xl border border-white/15 bg-slate-900/75 p-4 text-left backdrop-blur-sm transition hover:border-white/35">
                <p class="text-[11px] font-black tracking-wider text-indigo-300">04 {{ __('MARKETPLACE') }}</p>
                <p class="mt-1 text-sm font-extrabold text-white">{{ __('Open Your Storefront') }}</p>
                <p class="mt-0.5 text-xs text-slate-300">{{ __('Reach customers across Ethiopia') }}</p>
            </a>
        </div>
    </div>
</section>