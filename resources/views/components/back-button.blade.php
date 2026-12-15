@props([
    'fallback' => route('home'),
    'label' => null,
    'variant' => 'storefront',
])

@php
    $previousUrl = url()->previous();
    $currentUrl = url()->current();
    $appHost = parse_url(config('app.url', url('/')), PHP_URL_HOST);
    $previousHost = parse_url($previousUrl, PHP_URL_HOST);
    $isSafePrevious = is_string($previousUrl)
        && $previousUrl !== ''
        && $previousUrl !== $currentUrl
        && ($previousHost === null || $previousHost === $appHost || $previousHost === request()->getHost());

    $targetUrl = $isSafePrevious ? $previousUrl : $fallback;
    $buttonText = $label ?? __('Back');
    $isRtl = app()->getLocale() === 'ar';
@endphp

<a href="{{ $targetUrl }}"
   onclick="if (window.history.length > 1 && document.referrer && new URL(document.referrer).host === window.location.host && document.referrer !== window.location.href) { event.preventDefault(); window.history.back(); }"
   {{ $attributes->merge([
       'class' => $variant === 'minimal'
           ? 'inline-flex items-center gap-1.5 rounded text-xs font-semibold text-indigo-700 transition hover:underline focus:outline-none focus:ring-2 focus:ring-amber-400'
           : 'inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-700 shadow-sm transition hover:border-slate-400 hover:bg-slate-50 hover:text-slate-950 focus:outline-none focus:ring-2 focus:ring-amber-400',
   ]) }}>
    <svg class="h-3.5 w-3.5 shrink-0 {{ $isRtl ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7" />
    </svg>
    <span>{{ $buttonText }}</span>
</a>
