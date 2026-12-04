@php
    $steps = [
        ['number' => 1, 'label' => 'Create Account'],
        ['number' => 2, 'label' => 'Verify Security'],
        ['number' => 3, 'label' => 'Pay 500 ETB'],
        ['number' => 4, 'label' => 'Admin Approval'],
    ];
@endphp

<nav class="mb-8" aria-label="Vendor setup progress">
    <p class="mb-3 text-xs font-bold uppercase tracking-[0.16em] text-slate-500">
        Seller setup <span class="px-1 text-slate-300">/</span> Step {{ $currentStep }} of 4
    </p>
    <ol class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ($steps as $step)
            @php
                $isComplete = $isApproved || $step['number'] < $currentStep;
                $isCurrent = ! $isApproved && $step['number'] === $currentStep;
            @endphp
            <li
                @if ($isCurrent) aria-current="step" @endif
                class="flex items-center gap-2 rounded-xl border px-3 py-2.5 text-xs font-semibold
                    {{ $isComplete ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : ($isCurrent ? 'border-amber-300 bg-amber-50 text-amber-950' : 'border-slate-200 bg-white text-slate-500') }}"
            >
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-black
                    {{ $isComplete ? 'bg-emerald-600 text-white' : ($isCurrent ? 'bg-amber-400 text-slate-950' : 'bg-slate-100 text-slate-500') }}">
                    {{ $isComplete ? '✓' : $step['number'] }}
                </span>
                <span>{{ $step['label'] }}</span>
            </li>
        @endforeach
    </ol>
</nav>
