@props(['status'])

@if ($status)
    <div role="status" {{ $attributes->merge(['class' => 'rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-800']) }}>
        {{ $status }}
    </div>
@endif
