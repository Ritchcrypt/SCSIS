@extends('layouts.admin')

@section('title', 'Distress Signal | TabangNow')

@section('content')
@php
    $residentView = $residentView ?? false;
    $searchName = $searchName ?? '';
    $searchStatus = $searchStatus ?? '';
    $searchField = $searchField ?? 'all';
    $searchFields = $searchFields ?? \App\Models\MobileEmergencyAlert::SEARCH_FIELDS;
    $hasFilters = $searchName !== '' || $searchStatus !== '';
    $indexRoute = $residentView ? 'resident.mobile-sos.index' : (auth()->user()->isAdmin() ? 'admin.mobile-sos.index' : (auth()->user()->isDeru() ? 'deru.mobile-sos.index' : 'official.mobile-sos.index'));
@endphp
<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.18em] text-red-700">Emergency Response</p>
                <h1 class="mt-1 text-2xl font-black text-slate-950">Distress Signal</h1>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('distress-signal.create') }}"
                   data-tn-sos-report
                   class="inline-flex items-center justify-center rounded-xl border border-red-600 bg-red-600 px-4 py-3 text-sm font-bold text-white shadow-sm hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-red-500">
                    Report Distress Signal
                </a>
                <div class="rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">
                    {{ $alerts->total() }} {{ $hasFilters ? 'matching report' : ($residentView ? 'report' : 'total alert') }}{{ $alerts->total() === 1 ? '' : 's' }}
                </div>

                @if (!$residentView && !$hasFilters && $alerts->total() > 0)
                    <form method="POST"
                          action="{{ route('emergency-alerts.destroy-all.post') }}">
                        @csrf
                        <button type="submit"
                                data-confirm="Delete ALL distress signals? This removes active, acknowledged, and resolved reports from the responder module and cannot be undone."
                                data-confirm-title="Delete all distress signals"
                                data-confirm-button="Delete All"
                                data-confirm-tone="danger"
                                class="rounded-xl border border-red-300 bg-white px-4 py-3 text-sm font-black text-red-700 shadow-sm hover:bg-red-50">
                            Delete All
                        </button>
                    </form>
                @endif
            </div>
        </div>
        <form method="GET" action="{{ route($indexRoute) }}" role="search" aria-label="Filter distress signals" class="mt-4 flex flex-wrap items-center gap-2">
            <select name="search_field" aria-label="Search field" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                @foreach ($searchFields as $key => $label)
                    <option value="{{ $key }}" @selected($searchField === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <input type="search" name="q" value="{{ $searchName }}" maxlength="255" placeholder="Search distress signals" aria-label="Search distress signals" class="min-w-0 flex-1 rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
            <select name="status" aria-label="Filter by status" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm" onchange="this.form.requestSubmit()">
                <option value="" @selected($searchStatus === '')>All statuses</option>
                <option value="active" @selected($searchStatus === 'active')>Active</option>
                <option value="acknowledged" @selected($searchStatus === 'acknowledged')>Acknowledged</option>
                <option value="resolved" @selected($searchStatus === 'resolved')>Resolved</option>
            </select>
            <button type="submit" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold">Search</button>
            @if ($hasFilters)
                <a href="{{ route($indexRoute) }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold">Clear</a>
            @endif
        </form>
    </div>

    @unless($residentView)
    <div id="sosLiveStatus" role="status" hidden class="text-sm font-semibold text-red-700"
         data-url="{{ route(auth()->user()->isAdmin() ? 'admin.mobile-sos.index' : (auth()->user()->isDeru() ? 'deru.mobile-sos.index' : 'official.mobile-sos.index'), ['sos_pulse' => 1]) }}"
         data-latest="{{ $pulse['latest'] }}" data-active="{{ $pulse['active'] }}">
        <span id="sosLiveText"></span>
        <a class="ml-2 underline" href="{{ route($indexRoute, array_filter(['q' => $searchName, 'status' => $searchStatus, 'search_field' => $searchField], fn ($value) => $value !== '')) }}">Refresh alerts</a>
    </div>
    @endunless
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr class="text-left text-xs font-bold uppercase tracking-wide text-slate-600">
                        <th class="px-5 py-4">Name</th>
                        <th class="px-5 py-4">Emergency</th>
                        <th class="px-5 py-4">Mobile Number</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4">Triggered</th>
                        <th class="px-5 py-4 text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($alerts as $alert)
                        <tr class="align-top hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-900">{{ $alert->display_name }}</div>
                                <div class="mt-1 text-xs text-slate-500" title="{{ $alert->alert_code }}">SOS-{{ $alert->id }}</div>
                            </td>

                            <td class="max-w-md px-5 py-4 text-slate-800">
                                {{ \Illuminate\Support\Str::limit($alert->emergency_details ?: 'No emergency description available for this earlier alert.', 140) }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-800">
                                {{ $alert->contact_number ?: 'Not provided' }}
                            </td>


                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-black uppercase tracking-wide
                                    {{ $alert->status === 'resolved' ? 'bg-emerald-100 text-emerald-800' : ($alert->status === 'acknowledged' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') }}">
                                    {{ $alert->status }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                                {{ optional($alert->website_reported_at)->format('M d, Y h:i A') ?? 'Unknown' }}
                            </td>

                            <td class="px-5 py-4 text-center">
                                <div class="flex flex-nowrap items-center justify-center gap-2">
                                    <x-action-icon type="view" :href="$residentView ? route('distress-signal.create', ['receipt'=>1, 'receipt_id'=>$alert->id]) : route('emergency-alerts.show', $alert)" label="View distress signal" />

                                    @unless($residentView)
                                    <form method="POST"
                                          action="{{ route('emergency-alerts.destroy.post', $alert) }}">
                                        @csrf
                                        <button type="submit"
                                                data-confirm="Delete SOS-{{ $alert->id }}? This distress signal will be removed from the responder module."
                                                data-confirm-title="Delete distress signal"
                                                data-confirm-button="Delete"
                                                data-confirm-tone="danger"
                                                title="Delete distress signal" aria-label="Delete distress signal"
                                                class="tn-action-icon tn-action-icon-delete inline-flex h-10 w-10 items-center justify-center rounded-xl border shadow-sm">
                                            <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/></svg>
                                        </button>
                                    </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-500">
                                {{ $hasFilters ? 'No matching distress signals.' : ($residentView ? 'No distress signals reported yet.' : 'No distress signals have been received yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($alerts->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $alerts->links() }}
            </div>
        @endif
    </div>
</div>
<script>
(() => {
    const panel = document.getElementById('sosLiveStatus');
    if (!panel || panel.dataset.bound) return;
    panel.dataset.bound = '1';
    const text = document.getElementById('sosLiveText');
    let stopped = false;
    async function poll() {
        if (stopped || !panel.isConnected) return;
        try {
            if (document.visibilityState === 'visible') {
                const response = await fetch(panel.dataset.url, {headers:{Accept:'application/json'}, cache:'no-store', signal:AbortSignal.timeout(7000)});
                if (!response.ok) throw new Error('Unavailable');
                const result = await response.json();
                const changed = result.latest !== Number(panel.dataset.latest) || result.active !== Number(panel.dataset.active);
                text.textContent = changed ? 'Distress signals changed.' : '';
                panel.hidden = !changed;
            }
        } catch (_) { text.textContent = 'Live connection interrupted.'; panel.hidden = false; }
        if (!stopped) setTimeout(poll, 5000);
    }
    poll(); window.addEventListener('pagehide', () => { stopped = true; }, {once:true});
})();
</script>
@endsection
