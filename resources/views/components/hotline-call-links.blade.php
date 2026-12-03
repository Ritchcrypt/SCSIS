@php
    $numbers = preg_split('/\s*\/\s*/', (string) $number, -1, PREG_SPLIT_NO_EMPTY);
@endphp
<div class="mt-5 space-y-2 min-w-0">
    @foreach ($numbers as $displayNumber)
        @php
            $dialNumber = preg_replace('/[\s().-]+/', '', trim($displayNumber));
            $canDial = preg_match('/^\+?[0-9]{2,20}$/D', $dialNumber) === 1;
        @endphp
        @if ($canDial)
            <div class="flex flex-wrap items-center gap-2">
                <a href="tel:{{ $dialNumber }}" aria-label="Call {{ $agency }} at {{ $displayNumber }}"
                   class="tn-hotline-number inline-flex min-w-0 items-center gap-2 rounded-xl border border-slate-300 px-3 py-2 text-xl font-black tracking-wide transition hover:bg-slate-100 focus-visible:ring-2 focus-visible:ring-blue-500">
                    <svg aria-hidden="true" viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 18 18 0 0 1-7.9-2.8 18 18 0 0 1-5.5-5.5 18 18 0 0 1-2.8-7.9A2 2 0 0 1 5.6 3h3a2 2 0 0 1 2 1.7l.5 3a2 2 0 0 1-.6 2.1l-1.2 1.2a14 14 0 0 0 5.5 5.5l1.2-1.2a2 2 0 0 1 2.1-.6l3 .5a2 2 0 0 1 1.9 1.7Z"/></svg>
                    <span class="break-all">{{ $displayNumber }}</span>
                </a>
                <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold" data-copy-number="{{ $dialNumber }}" onclick="(async (button) => { try { await navigator.clipboard.writeText(button.dataset.copyNumber); button.textContent = 'Copied'; } catch (_) { button.textContent = 'Select and copy number'; } })(this)">Copy</button>
            </div>
        @else
            <p class="tn-hotline-number break-all text-lg font-bold">{{ $displayNumber }}</p>
        @endif
    @endforeach
    <p class="text-xs text-slate-500">Opens your device's calling app if available. On a computer without a calling app, copy the number and dial on your phone.</p>
</div>
