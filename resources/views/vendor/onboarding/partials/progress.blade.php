<div class="border-b border-slate-200 px-5 py-4 sm:px-8">
    <div class="mb-3 flex items-center justify-between gap-3">
        <p class="text-sm font-bold text-slate-800">Seller account setup</p>
        @if ($showExit)
            <button type="submit"
                @if ($stepForm)
                    form="{{ $stepForm }}" name="save_exit" value="1"
                @else
                    form="wizard-exit-form"
                @endif
                class="shrink-0 rounded-lg px-3 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                Save and exit
            </button>
        @endif
    </div>
    <div class="h-2 overflow-hidden rounded-full bg-slate-200" role="progressbar"
        aria-label="Seller setup progress: {{ $progress }}%" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}">
        <div class="h-full rounded-full bg-indigo-600 transition-all duration-300" style="width: {{ $progress }}%"></div>
    </div>
    <p class="mt-2 text-right text-xs font-semibold text-slate-600">{{ $progress }}% complete</p>
</div>
