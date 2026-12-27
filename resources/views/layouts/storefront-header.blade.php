<header class="sticky top-0 z-50 w-full text-white shadow-sm">
    <div class="bg-[#131921]">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-3 gap-y-2 px-3 py-2.5 sm:px-6 lg:flex-nowrap lg:gap-4 lg:px-8">
            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                <a href="{{ route('home') }}" class="shrink-0 rounded px-1 py-1 text-sm font-black tracking-tight hover:outline hover:outline-1 hover:outline-white sm:text-xl lg:text-2xl" aria-label="{{ __('HabeshaCart home') }}">
                    <span class="text-white">HABESHA</span><span class="text-amber-400">CART</span>
                </a>

                <div class="hidden shrink-0 text-[10px] leading-tight sm:block sm:text-xs">
                    <span class="block text-slate-300">{{ __('Delivering across') }}</span>
                    <span class="font-bold">{{ __('Ethiopia') }}</span>
                </div>
            </div>

            <div class="order-3 basis-full px-1 text-[10px] leading-none text-slate-300 sm:hidden">
                {{ __('Delivering across') }} <span class="font-bold text-white">{{ __('Ethiopia') }}</span>
            </div>

            <div class="order-4 relative w-full min-w-0 basis-full flex-1 lg:order-none lg:basis-0"
                 data-store-search
                 data-recent-label="{{ __('Recent searches') }}"
                 data-popular-label="{{ __('Popular searches') }}"
                 data-remove-label="{{ __('Remove search item') }}"
                 data-empty-label="{{ __('No matching searches') }}">
                @php($selectedStorefrontCategory = $storefrontCategories->firstWhere('slug', request('category')))
                <form action="{{ route('home') }}" method="GET" role="search" dir="ltr" class="flex w-full min-w-0 overflow-hidden rounded-lg border-2 border-transparent bg-white focus-within:border-amber-400">
                    <label for="store-category" class="sr-only">{{ __('Shop by category') }}</label>
                    <select id="store-category" name="category" dir="auto" class="w-32 shrink-0 border-0 border-r border-slate-200 bg-slate-100 px-2 text-xs text-slate-700 focus:ring-0 sm:w-48 sm:px-3">
                        <option value="" @selected(! request()->filled('category'))>{{ __('All products') }}</option>
                        @foreach ($storefrontCategories as $category)
                            <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ __($category->name) }}</option>
                        @endforeach
                    </select>
                    @if (request()->filled('subcategory'))
                        <input type="hidden" name="subcategory" value="{{ request('subcategory') }}" data-store-search-subcategory>
                    @endif
                    <button id="store-category-toggle"
                            type="button"
                            data-category-toggle
                            aria-label="{{ __('Shop by category') }}"
                            aria-controls="store-category-options"
                            aria-haspopup="listbox"
                            aria-expanded="false"
                            class="flex h-full w-32 shrink-0 items-center justify-between gap-2 border-r border-slate-200 bg-slate-100 px-2 py-2.5 text-left text-xs text-slate-700 transition hover:bg-slate-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700 sm:w-48 sm:px-3"
                            hidden>
                        <span data-category-current class="min-w-0 flex-1 truncate">{{ $selectedStorefrontCategory ? __($selectedStorefrontCategory->name) : __('All products') }}</span>
                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
                    </button>
                    <label for="store-search" class="sr-only">{{ __('Search products') }}</label>
                    <input id="store-search" type="search" name="search" autocomplete="off" dir="auto" value="{{ request('search') }}" placeholder="{{ __('Search HabeshaCart') }}" aria-controls="store-search-suggestions" aria-autocomplete="list" aria-expanded="false" class="min-w-0 flex-1 border-0 px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:ring-0 sm:px-4">
                    <button type="submit" class="flex shrink-0 items-center justify-center bg-amber-400 px-4 text-slate-950 transition hover:bg-amber-300" aria-label="{{ __('Search') }}">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke-width="2"></circle><path d="m20 20-4-4" stroke-linecap="round" stroke-width="2"></path></svg>
                    </button>
                </form>

                <div id="store-category-options" class="storefront-category-options absolute left-0 top-full z-50 mt-2 max-h-80 w-72 max-w-full overflow-y-scroll overscroll-contain rounded-lg border border-slate-200 bg-white py-1 text-slate-900 shadow-xl" role="listbox" aria-label="{{ __('Shop by category') }}" hidden>
                    <button type="button"
                            role="option"
                            data-category-option
                            data-category-value=""
                            data-category-label="{{ __('All products') }}"
                            aria-selected="{{ $selectedStorefrontCategory ? 'false' : 'true' }}"
                            class="flex min-h-10 w-full items-center justify-between gap-3 px-4 py-2.5 text-left text-sm text-slate-700 transition hover:bg-sky-50 hover:text-sky-800 focus-visible:bg-sky-50 focus-visible:outline-none">
                        <span>{{ __('All products') }}</span>
                        <span data-category-check aria-hidden="true" class="font-bold text-teal-700" hidden>✓</span>
                    </button>
                    @foreach ($storefrontCategories as $category)
                        <button type="button"
                                role="option"
                                data-category-option
                                data-category-value="{{ $category->slug }}"
                                data-category-label="{{ __($category->name) }}"
                                aria-selected="{{ $selectedStorefrontCategory?->slug === $category->slug ? 'true' : 'false' }}"
                                class="flex min-h-10 w-full items-center justify-between gap-3 px-4 py-2.5 text-left text-sm text-slate-700 transition hover:bg-sky-50 hover:text-sky-800 focus-visible:bg-sky-50 focus-visible:outline-none">
                            <span>{{ __($category->name) }}</span>
                            <span data-category-check aria-hidden="true" class="font-bold text-teal-700" hidden>✓</span>
                        </button>
                    @endforeach
                </div>

                <div id="store-search-suggestions" class="absolute left-0 top-full z-50 mt-2 max-h-80 w-full overflow-y-auto rounded-lg border border-slate-200 bg-white text-slate-900 shadow-xl" role="region" aria-label="{{ __('Search suggestions') }}" hidden></div>
            </div>

            <nav class="order-2 ml-auto flex shrink-0 items-center gap-1 text-[10px] sm:gap-3 sm:text-xs lg:order-none lg:ml-0" aria-label="{{ __('Main navigation') }}">
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded py-1 leading-tight hover:text-amber-300 sm:px-1">
                        <span class="hidden text-[10px] text-slate-300 lg:block">{{ __('Your') }}</span>
                        <span class="font-bold">{{ __('Account') }}</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="rounded py-1 leading-tight hover:text-amber-300 sm:px-1">
                        <span class="hidden text-[10px] text-slate-300 lg:block">{{ __('Hello, sign in') }}</span>
                        <span class="font-bold">{{ __('Account') }}</span>
                    </a>
                @endauth
                <a href="{{ route('track-order.index') }}" class="rounded py-1 leading-tight hover:text-amber-300 sm:px-1">
                    <span class="hidden text-[10px] text-slate-300 lg:block">{{ __('Returns &') }}</span>
                    <span class="font-bold">{{ __('Orders') }}</span>
                </a>
                @include('layouts.language-switcher', ['onDark' => true, 'compactOnMobile' => true])
                <button
                    type="button"
                    data-theme-toggle
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-white/25 bg-white/10 px-2.5 py-1.5 text-xs font-bold text-white transition hover:border-amber-300 hover:bg-white/15"
                    aria-label="Toggle theme"
                >
                    <span data-theme-icon aria-hidden="true">🌙</span>
                    <span data-theme-label>Dark</span>
                </button>
                <a href="{{ route('cart.index') }}" class="relative flex items-center gap-1 rounded py-1 font-extrabold hover:text-amber-300 sm:px-1" aria-label="{{ __('Shopping cart') }}">
                    <svg class="h-6 w-6 sm:h-7 sm:w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3h2l2.2 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.4L22 8H6"></path><circle cx="10" cy="20" r="1"></circle><circle cx="18" cy="20" r="1"></circle></svg>
                    <span class="hidden sm:inline">{{ __('Cart') }}</span>
                    @php($cartCount = collect(session('cart', []))->sum('quantity'))
                    @if ($cartCount > 0)
                        <span class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-amber-400 px-1 text-[10px] font-black text-slate-950 sm:-right-2 sm:-top-2">{{ $cartCount }}</span>
                    @endif
                </a>
            </nav>
        </div>
    </div>
    <div class="bg-teal-800">
        <nav class="mx-auto flex max-w-7xl flex-wrap items-start gap-2 px-4 py-2 text-[11px] font-semibold sm:gap-4 sm:px-6 sm:text-sm lg:flex-nowrap lg:items-center lg:px-8" aria-label="{{ __('All products') }}">
            <button type="button"
                    data-storefront-menu-open
                    aria-controls="storefront-menu-dialog"
                    aria-expanded="false"
                    aria-haspopup="dialog"
                    class="flex w-fit shrink-0 items-center gap-2 rounded border border-white/30 px-3 py-1.5 transition hover:border-amber-300 hover:text-amber-300 focus-visible:outline focus-visible:outline-2 focus-visible:outline-amber-300">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                {{ __('Shop by category') }}
            </button>
            <div class="flex w-full flex-none flex-wrap items-center gap-x-4 gap-y-2 py-1 sm:w-auto sm:flex-1 lg:flex-nowrap lg:gap-5">
                <a href="{{ route('products.index') }}" class="shrink-0 transition hover:text-amber-300">{{ __('All products') }}</a>
                <a href="{{ route('products.index', ['sort' => 'popular']) }}" class="shrink-0 transition hover:text-amber-300">{{ __('Popular products') }}</a>
                <a href="{{ route('contact') }}" class="shrink-0 transition hover:text-amber-300">{{ __('Contact us') }}</a>
                <a href="{{ route('help.index') }}" class="shrink-0 transition hover:text-amber-300">{{ __('Help') }}</a>
                <a href="{{ route('vendor.register') }}" class="shrink-0 transition hover:text-amber-300">{{ __('Sell on HabeshaCart') }}</a>
                <a href="{{ route('about') }}" class="shrink-0 transition hover:text-amber-300">{{ __('About us') }}</a>
                @auth
                    <a href="{{ route('wishlist.index') }}" class="shrink-0 transition hover:text-amber-300">{{ __('Wishlist') }}</a>
                @endauth
            </div>
        </nav>
    </div>

    <dialog id="storefront-menu-dialog" class="storefront-menu-dialog" aria-labelledby="storefront-menu-title">
        <div class="flex h-full flex-col bg-white text-slate-900">
            <div class="flex shrink-0 items-center gap-3 bg-[#232f3e] px-4 py-4 text-white sm:px-5">
                <h2 id="storefront-menu-title" class="sr-only">{{ __('Main navigation') }}</h2>
                @auth
                    <a href="{{ route('dashboard') }}" class="flex min-w-0 flex-1 items-center gap-3 rounded-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-amber-300">
                        <svg class="h-7 w-7 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5" stroke-width="1.8"></circle><path d="M5 20a7 7 0 0 1 14 0" stroke-linecap="round" stroke-width="1.8"></path></svg>
                        <span class="min-w-0">
                            <span class="block text-xs text-slate-300">{{ __('Account') }}</span>
                            <span class="block truncate font-bold">{{ auth()->user()->name }}</span>
                        </span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="flex min-w-0 flex-1 items-center gap-3 rounded-lg font-bold focus-visible:outline focus-visible:outline-2 focus-visible:outline-amber-300">
                        <svg class="h-7 w-7 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5" stroke-width="1.8"></circle><path d="M5 20a7 7 0 0 1 14 0" stroke-linecap="round" stroke-width="1.8"></path></svg>
                        <span>{{ __('Hello, sign in') }}</span>
                    </a>
                @endauth
                <button type="button"
                        data-storefront-menu-close
                        aria-label="{{ __('Close menu') }}"
                        autofocus
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-2xl leading-none transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-amber-300">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div data-storefront-menu-scroll class="min-h-0 flex-1 overflow-y-auto overscroll-contain">
                <div data-storefront-menu-view="main">
                    <section aria-labelledby="storefront-menu-categories" class="border-b border-slate-200 py-3">
                        <h3 id="storefront-menu-categories" class="px-5 pb-2 text-base font-extrabold">{{ __('Shop by category') }}</h3>
                        <a href="{{ route('products.index') }}" class="flex items-center justify-between gap-3 px-5 py-3 text-sm font-bold transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700">
                            <span>{{ __('All products') }}</span>
                            <span aria-hidden="true" class="text-xl leading-none">›</span>
                        </a>
                        @foreach ($storefrontCategoryTree as $category)
                            @if ($category->children->isNotEmpty())
                                <button type="button"
                                        data-storefront-menu-category-open
                                        data-category-slug="{{ $category->slug }}"
                                        aria-controls="storefront-category-panel-{{ $category->slug }}"
                                        aria-expanded="false"
                                        class="flex w-full items-center justify-between gap-3 px-5 py-3 text-left text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700">
                                    <span>{{ __($category->name) }}</span>
                                    <span aria-hidden="true" class="text-xl leading-none">›</span>
                                </button>
                            @else
                                <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="flex items-center justify-between gap-3 px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700">
                                    <span>{{ __($category->name) }}</span>
                                    <span aria-hidden="true" class="text-xl leading-none">›</span>
                                </a>
                            @endif
                        @endforeach
                    </section>

                    <section aria-labelledby="storefront-menu-features" class="border-b border-slate-200 py-3">
                        <h3 id="storefront-menu-features" class="px-5 pb-2 text-base font-extrabold">{{ __('HabeshaCart Features & Offers') }}</h3>
                        <a href="{{ route('products.index', ['sort' => 'popular']) }}" class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700">{{ __('Popular products') }}</a>
                        <a href="{{ route('products.index') }}" class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700">{{ __("Today's Deals") }}</a>
                        <a href="{{ route('vendor.register') }}" class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700">{{ __('Sell on HabeshaCart') }}</a>
                        <a href="{{ route('cart.index') }}" class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700">{{ __('Shopping cart') }}</a>
                        <a href="{{ route('track-order.index') }}" class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700">{{ __('Track an order') }}</a>
                        @auth
                            <a href="{{ route('orders.index') }}" class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700">{{ __('Orders') }}</a>
                        @endauth
                    </section>

                    <section aria-labelledby="storefront-menu-help" class="py-3">
                        <h3 id="storefront-menu-help" class="px-5 pb-2 text-base font-extrabold">{{ __('Help & Settings') }}</h3>
                        @auth
                            <a href="{{ route('dashboard') }}" class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700">{{ __('Account') }}</a>
                        @else
                            <a href="{{ route('login') }}" class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700">{{ __('Account') }}</a>
                        @endauth
                        <div class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                            <span>{{ __('Ethiopia') }} · ETB</span>
                            @include('layouts.language-switcher', ['onDark' => false, 'compactOnMobile' => false])
                        </div>
                        <a href="{{ route('contact') }}" class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700">{{ __('Contact us') }}</a>
                        <a href="{{ route('help.index') }}" class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700">{{ __('Help') }}</a>
                        <a href="{{ route('about') }}" class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700">{{ __('About us') }}</a>
                        @auth
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full px-5 py-3 text-left text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700">{{ __('Sign out') }}</button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="block px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700">{{ __('Hello, sign in') }}</a>
                        @endauth
                    </section>
                </div>

                @foreach ($storefrontCategoryTree as $category)
                    @if ($category->children->isNotEmpty())
                        <section id="storefront-category-panel-{{ $category->slug }}"
                                 data-storefront-menu-view="subcategory"
                                 data-category-slug="{{ $category->slug }}"
                                 aria-labelledby="storefront-category-title-{{ $category->slug }}"
                                 class="storefront-menu-subcategory-panel border-b border-slate-200 py-3"
                                 hidden>
                            <button type="button"
                                    data-storefront-menu-back
                                    aria-label="{{ __('Main menu') }}"
                                    class="flex w-full items-center gap-3 border-y border-slate-200 px-5 py-3 text-left text-xs font-extrabold tracking-wide text-slate-600 transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700">
                                <span aria-hidden="true" class="text-lg leading-none">←</span>
                                <span>{{ strtoupper(__('Main menu')) }}</span>
                            </button>
                            <h3 id="storefront-category-title-{{ $category->slug }}" class="px-5 py-3 text-base font-extrabold">
                                {{ __($category->name) }}
                            </h3>
                            <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="flex items-center justify-between gap-3 px-5 py-3 text-sm font-bold transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700">
                                <span>{{ __('Browse all') }}</span>
                                <span aria-hidden="true" class="text-xl leading-none">›</span>
                            </a>
                            @foreach ($category->children as $subcategory)
                                <a href="{{ route('products.index', ['category' => $category->slug, 'subcategory' => $subcategory->slug]) }}" class="flex items-center justify-between gap-3 px-5 py-3 text-sm transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700">
                                    <span>{{ __($subcategory->name) }}</span>
                                    <span aria-hidden="true" class="text-xl leading-none">›</span>
                                </a>
                            @endforeach
                        </section>
                    @endif
                @endforeach
            </div>
        </div>
    </dialog>
</header>