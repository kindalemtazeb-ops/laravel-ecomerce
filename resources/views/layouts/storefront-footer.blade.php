<footer class="mt-10 bg-[#131A22] text-slate-300">
    <button
        type="button"
        onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
        class="block w-full bg-[#37475A] px-4 py-3 text-center text-xs font-semibold text-white transition hover:bg-[#485769] focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-300"
    >
        {{ __('Back to top') }}
    </button>

    <div class="mx-auto flex max-w-7xl flex-col items-center justify-center gap-3 px-4 py-6 text-center text-xs sm:px-6 lg:px-8">
        <nav aria-label="{{ __('Footer navigation') }}" class="flex flex-wrap items-center justify-center gap-x-5 gap-y-2">
            <a href="{{ route('vendor.register') }}" class="transition-colors hover:text-amber-300 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300">{{ __('Become a seller') }}</a>
            <a href="{{ route('about') }}" class="transition-colors hover:text-amber-300 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300">{{ __('About HabeshaCart') }}</a>
            <a href="{{ route('contact') }}" class="transition-colors hover:text-amber-300 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300">{{ __('Contact support') }}</a>
            <a href="{{ route('help.index') }}" class="transition-colors hover:text-amber-300 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300">{{ __('Help & support') }}</a>
            <a href="{{ route('privacy') }}" class="transition-colors hover:text-amber-300 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300">{{ __('Privacy policy') }}</a>
            <a href="{{ route('terms') }}" class="transition-colors hover:text-amber-300 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300">{{ __('Terms and conditions') }}</a>
        </nav>

        <p class="text-xs text-slate-400">
            &copy; {{ date('Y') }} HabeshaCart. {{ __('All rights reserved.') }}
        </p>
    </div>
</footer>
