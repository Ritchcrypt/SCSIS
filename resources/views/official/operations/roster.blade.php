@extends('layouts.admin')
@section('title', (auth()->user()->isDeru() ? 'DERU Roster' : 'Official Roster').' | TabangNow')
@section('content')
@php
    $isDeru = auth()->user()->isDeru();
    $prefix = $isDeru ? 'deru' : (auth()->user()->isAdmin() ? 'admin' : 'official');
    $rosterLabel = $isDeru ? 'DERU' : 'Official';
@endphp
<div class="space-y-6">
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div><h1 class="text-2xl font-bold text-slate-900">{{ $rosterLabel }} Roster</h1></div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route($prefix.'.incidents.index') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-blue-700">Incidents</a>
                <a href="{{ route($prefix.'.mobile-sos.index') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-blue-700">Distress Signal</a>
            </div>
        </div>
        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            @foreach ([[$isDeru ? 'Active DERU' : 'Active officials',$totalOfficials,'text-slate-900'],['On duty',$onDutyCount,'text-green-700'],['Off duty',max(0,$totalOfficials-$onDutyCount),'text-slate-700']] as [$label,$value,$tone])
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4"><p class="text-sm font-semibold text-slate-600">{{ $label }}</p><p class="mt-2 text-3xl font-bold {{ $tone }}">{{ $value }}</p></div>
            @endforeach
        </div>
    </section>
    @if(session('success')) <div role="status" class="rounded-xl border border-green-200 bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</div> @endif
    @if($errors->any()) <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div> @endif
    @if($canSetDuty)
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900">My response availability</h2>
            <form method="POST" action="{{ route($prefix.'.roster.duty') }}" class="mt-5 grid items-end gap-4 md:grid-cols-3">
                @csrf @method('PATCH')
                <label class="block text-sm font-semibold text-slate-700">Operational barangay<select name="barangay_id" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"><option value="">Use employee assignment</option>@foreach($barangays as $barangay)<option value="{{ $barangay->id }}" @selected((string)old('barangay_id', $mine->barangay_id ?? '') === (string)$barangay->id)>{{ $barangay->barangay_name }}</option>@endforeach</select></label>
                <label class="block text-sm font-semibold text-slate-700">My duty status<select name="on_duty" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm" required><option value="0" @selected(!old('on_duty', $mine->on_duty ?? false))>Off duty</option><option value="1" @selected((bool) old('on_duty', $mine->on_duty ?? false))>On duty</option></select></label>
                <button type="submit" class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">Save duty status</button>
            </form>
        </section>
    @endif
    <section class="tn-roster-table-shell overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5"><h2 class="text-lg font-bold text-slate-900">Responder directory</h2><p class="mt-1 text-sm text-slate-600">Assigned active incidents and acknowledged, unresolved distress signals.</p></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-100 text-xs font-semibold uppercase tracking-wide text-slate-700"><tr><th scope="col" class="px-5 py-4">{{ $rosterLabel }}</th><th scope="col" class="px-5 py-4">Operational barangay</th><th scope="col" class="px-5 py-4">Duty</th><th scope="col" class="px-5 py-4">Active incidents</th><th scope="col" class="px-5 py-4">Distress Signal</th></tr></thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($officials as $official)
                        @php
                            $duty = $duties->get($official->id);
                            $incidentActivity = $activity['incidents']->get($official->id);
                            $sosActivity = $activity['sos']->get($official->id);
                            // Use the existing private photo endpoints, not a public storage URL.
                            $rosterPhotoUrl = null;
                            if (! empty($official->profile_photo_path)) {
                                $ownPhoto = (int) $official->id === (int) auth()->id();
                                if (($ownPhoto || auth()->user()->isAdmin()) && Route::has('users.profile-photo')) {
                                    $rosterPhotoUrl = route('users.profile-photo', $official) . '?v=' . optional($official->updated_at)->timestamp;
                                } elseif (! $ownPhoto && auth()->user()->isOfficial() && Route::has('staff-chat.avatar')) {
                                    $rosterPhotoUrl = route('staff-chat.avatar', ['peer' => $official->id]);
                                }
                            }
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4"><div class="flex items-center gap-3"><span class="tn-roster-avatar" aria-hidden="true">
                                    @if ($rosterPhotoUrl)
                                        <img src="{{ $rosterPhotoUrl }}" alt="" loading="lazy" decoding="async" onerror="this.hidden=true; this.nextElementSibling.hidden=false;">
                                        <span hidden>{{ $official->initials() }}</span>
                                    @else
                                        <span>{{ $official->initials() }}</span>
                                    @endif
                                </span><span class="font-semibold text-slate-900">{{ $official->name }} @if($official->id === auth()->id()) <span class="text-xs text-slate-500">(You)</span> @endif</span></div></td>
                            <td class="px-5 py-4 text-slate-700">{{ $duty->barangay_name ?? $official->employee?->barangay?->barangay_name ?? 'Not assigned' }}</td>
                            <td class="px-5 py-4"><span class="inline-flex items-center gap-2 whitespace-nowrap rounded-full border px-3 py-1 text-xs font-semibold {{ ($duty->on_duty ?? false) ? 'border-green-200 bg-green-100 text-green-800' : 'border-slate-200 bg-slate-100 text-slate-700' }}"><span aria-hidden="true" class="h-2 w-2 rounded-full {{ ($duty->on_duty ?? false) ? 'bg-green-500' : 'bg-slate-400' }}"></span>{{ ($duty->on_duty ?? false) ? 'On duty' : 'Off duty' }}</span></td>
                            <td class="px-5 py-4">@if($incidentActivity)<a class="font-semibold text-blue-700 underline" href="{{ route($prefix.'.incidents.show', $incidentActivity->latest_id) }}">{{ $incidentActivity->total }} · View record</a>@else<span class="text-slate-500">0</span>@endif</td>
                            <td class="px-5 py-4">@if($sosActivity)<a class="font-semibold text-blue-700 underline" href="{{ route('emergency-alerts.show', $sosActivity->latest_id) }}">{{ $sosActivity->total }} · View record</a>@else<span class="text-slate-500">0</span>@endif</td>
                        </tr>
                    @empty <tr><td colspan="5" class="p-8 text-center text-slate-500">{{ $isDeru ? "No active DERU responders." : "No active officials." }}</td></tr> @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-5">{{ $officials->links() }}</div>
    </section>
</div>
@endsection
