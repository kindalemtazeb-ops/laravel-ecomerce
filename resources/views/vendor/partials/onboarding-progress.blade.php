@php
    $totalSteps = count($steps ?? []);
    $currentStep = (int) ($currentStep ?? 1);
    $isApproved = (bool) ($isApproved ?? false);
    $progress = $isApproved
        ? 100
        : ($totalSteps > 0 ? (int) round((max($currentStep - 1, 0) / $totalSteps) * 100) : 0);

    $authVendor = auth()->user()?->vendor;
    $step3Label = __('Select plan & pay');
    if ($authVendor) {
        $summary = $authVendor->subscriptionSummary();
        $amountText = $summary['formattedAmount'] ?? (number_format((int) ($summary['amountEtb'] ?? 1000)).' ETB');
        $isPaidActive = $authVendor->status === 'approved' && ($authVendor->subscription_status === 'active' || $authVendor->hasActiveSubscription());
        $step3Label = $isPaidActive
            ? __('Paid · :amount', ['amount' => $amountText])
            : __('Pay :amount', ['amount' => $amountText]);
    }

    $steps = [
        ['number' => 1, 'label' => __('Create account')],
        ['number' => 2, 'label' => __('Verify security')],
        ['number' => 3, 'label' => $step3Label],
        ['number' => 4, 'label' => __('Admin approval')],
    ];
@endphp

<nav class="mb-8" aria-label="{{ __('Vendor setup progress') }}">
    <p class="mb-3 text-xs font-bold uppercase tracking-[0.16em] text-slate-500">
        {{ __('Seller setup') }}
        <span class="px-1 text-slate-300">/</span>
        {{ __('Step :current of :total', ['current' => $currentStep, 'total' => count($steps)]) }}
    </p>
    <ol class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
        @foreach ($steps as $step)
            @php
                $isComplete = $isApproved || $step['number'] < $currentStep;
                $isCurrent = ! $isApproved && $step['number'] === $currentStep;
            @endphp
            <li
                @if ($isCurrent) aria-current="step" @endif
                class="flex min-h-[52px] min-w-0 items-center gap-1.5 rounded-xl border px-2.5 py-2 text-[11px] font-semibold leading-tight
                    {{ $isComplete ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : ($isCurrent ? 'border-amber-300 bg-amber-50 text-amber-950' : 'border-slate-200 bg-white text-slate-500') }}"
            >
                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-black
                    {{ $isComplete ? 'bg-emerald-600 text-white' : ($isCurrent ? 'bg-amber-400 text-slate-950' : 'bg-slate-100 text-slate-500') }}">
                    {{ $isComplete ? '✓' : $step['number'] }}
                </span>
                <span class="min-w-0 flex-1 break-words leading-tight">{{ $step['label'] }}</span>
            </li>
        @endforeach
    </ol>
    <p class="mt-2 text-right text-xs font-semibold text-slate-600">
        {{ __(':progress% complete', ['progress' => $progress]) }}
    </p>
</nav>