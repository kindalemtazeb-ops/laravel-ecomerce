@php($onDark = $onDark ?? false)

<details class="relative">
    <summary class="cursor-pointer list-none rounded-lg border px-3 py-2 text-xs font-bold {{ $onDark ? 'border-white/20 text-white hover:bg-white/10' : 'border-slate-300 text-slate-700 hover:bg-slate-100' }}">
        <span aria-hidden="true">🌐</span>
        {{ __('Language') }}: {{ config('app.supported_locales')[app()->getLocale()] ?? app()->getLocale() }}
    </summary>
    <div class="absolute right-0 z-50 mt-2 grid min-w-44 gap-1 rounded-xl border border-slate-200 bg-white p-2 text-sm text-slate-900 shadow-xl">
        @foreach (config('app.supported_locales') as $locale => $language)
            <a href="{{ route('change.lang', $locale) }}" hreflang="{{ $locale }}" lang="{{ $locale }}"
                @if (app()->getLocale() === $locale) aria-current="true" @endif
                class="rounded-lg px-3 py-2 hover:bg-slate-100 {{ app()->getLocale() === $locale ? 'font-bold text-indigo-700' : '' }}">
                {{ $language }}
            </a>
        @endforeach
    </div>
</details>
