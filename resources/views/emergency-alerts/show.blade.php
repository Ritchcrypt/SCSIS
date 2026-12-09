@extends('layouts.admin')

@section('title', 'Distress Signal | TabangNow')

@section('content')
@include('components.incident-controls')
@include('distress-signal.status-history-styles')
<style>
#adminMainContent .tn-sos-detail-grid {display:grid;grid-template-columns:minmax(0,1fr);align-items:stretch;}
#adminMainContent .tn-sos-detail-grid > * {min-width:0;}
#adminMainContent .tn-sos-detail-column > section + section {border-top:1px solid var(--tn-border-strong,#cbd5e1);}
#adminMainContent .tn-sos-detail-section {padding:16px 20px;min-width:0;}
#adminMainContent .tn-sos-detail-fields {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 20px;}
#adminMainContent .tn-sos-detail-fields > div {min-width:0;overflow-wrap:anywhere;}
#adminMainContent .tn-sos-detail-fields > .tn-sos-wide {grid-column:1/-1;}
#adminMainContent .tn-sos-detail .tn-history-list {max-height:300px;}
#adminMainContent .tn-sos-detail [data-sos-frame] {height:clamp(280px,42vh,460px)!important;}
@media(min-width:1100px){#adminMainContent .tn-sos-detail-grid {grid-template-columns:minmax(0,1.15fr) minmax(0,1fr);}#adminMainContent .tn-sos-detail-column + .tn-sos-detail-column {border-left:1px solid var(--tn-border-strong,#cbd5e1);}}
@media(max-width:1099px){#adminMainContent .tn-sos-detail-column + .tn-sos-detail-column {border-top:1px solid var(--tn-border-strong,#cbd5e1);}}
@media(max-width:480px){#adminMainContent .tn-sos-detail-section {padding:14px;}#adminMainContent .tn-sos-detail-fields {grid-template-columns:minmax(0,1fr);}}
</style>
@php
    $mobileSosIndexRoute = auth()->user()?->isAdmin() ? 'admin.mobile-sos.index' : (auth()->user()?->isDeru() ? 'deru.mobile-sos.index' : 'official.mobile-sos.index');
    $hasCoordinates = $alert->latitude !== null && $alert->longitude !== null
        && is_finite((float) $alert->latitude) && is_finite((float) $alert->longitude)
        && abs($alert->latitude) <= 90 && abs($alert->longitude) <= 180;
@endphp
<div class="space-y-4 tn-incident-compact tn-sos-detail">
    @if (session('success'))
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif
    <div class="tn-module-title-row">
        @include('components.module-back-button', ['href' => route($mobileSosIndexRoute), 'label' => 'Back to Distress Signal'])
        <h1 class="text-2xl font-black text-slate-900" title="{{ $alert->alert_code }}">SOS-{{ $alert->id }}</h1>
        <span class="ml-auto rounded-full border border-slate-300 px-3 py-1 text-xs font-bold uppercase">{{ $alert->status }}</span>
    </div>
    <article class="tn-incident-group tn-sos-detail-grid rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="tn-sos-detail-column">
            <section class="tn-sos-detail-section" aria-label="Report summary">
                <h2 class="text-base font-bold text-slate-900">Report Summary</h2>
                <dl class="tn-sos-detail-fields mt-4 text-sm">
                    <div><dt class="text-xs font-semibold text-slate-500">Reporter</dt><dd class="mt-1 flex items-center gap-2 font-bold">
                        @if ($alert->user)
                            <span class="relative inline-flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full border border-slate-300 bg-slate-100" title="Registered account" aria-label="Registered account">
                                <svg viewBox="0 0 24 24" class="h-6 w-6 text-slate-500" fill="currentColor" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2z"/></svg>
                                @if (filled($alert->user->profile_photo_path))
                                    <img src="{{ route('emergency-alerts.reporter-photo', $alert) }}" alt="" class="absolute inset-0 h-full w-full rounded-full object-cover" onerror="this.hidden=true">
                                @endif
                            </span>
                        @endif
                        <span>{{ $alert->display_name }}</span>
                    </dd></div>
                    <div><dt class="text-xs font-semibold text-slate-500">Mobile number</dt><dd class="mt-1 font-bold">{{ $alert->contact_number ?: 'Not provided' }}</dd></div>
                    <div><dt class="text-xs font-semibold text-slate-500">Reported</dt><dd class="mt-1">{{ $alert->website_reported_at?->format('M d, Y h:i A') ?? 'Not recorded' }}</dd></div>
                    @if ($alert->user)<div><dt class="text-xs font-semibold text-slate-500">Role</dt><dd class="mt-1">{{ \App\Support\WebsiteRoleLabel::format((string) $alert->user->role) }}</dd></div>@endif
                    <div class="tn-sos-wide"><dt class="text-xs font-semibold text-slate-500">Emergency details / reported landmark</dt><dd class="mt-1 whitespace-pre-wrap break-words">{{ $alert->emergency_details ?: 'Not provided' }}</dd></div>
                </dl>
            </section>
            <section class="tn-sos-detail-section" aria-label="Location">
                <h2 class="text-base font-bold text-slate-900">Location</h2>
                @if ($hasCoordinates)
                    @include('distress-signal.location-confirmation', ['locationAlert'=>$alert])
                    <dl class="tn-sos-detail-fields mt-4 text-sm">
                        <div class="tn-sos-wide"><p class="font-semibold">{{ $emergencyAddress && !str_starts_with($emergencyAddress, 'Reporter-provided: ') ? $emergencyAddress : 'Use the recorded pin.' }}</p>
                            @if ($emergencyAddress && str_starts_with($emergencyAddress, 'Near '))<p class="mt-1 text-xs"><a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap contributors</a></p>@endif
                        </div>
                        <div><dt class="text-xs font-semibold text-slate-500">Coordinates</dt><dd class="mt-1 font-semibold tabular-nums">{{ number_format($alert->latitude, 6, '.', '') }}, {{ number_format($alert->longitude, 6, '.', '') }}</dd></div>
                    </dl>
                    @include('distress-signal.location-viewer', ['viewerId' => 'responder-distress-location', 'viewerLatitude' => $alert->latitude, 'viewerLongitude' => $alert->longitude, 'viewerAccuracy' => $alert->accuracy_meters, 'viewerLabel' => '', 'viewerInline' => true, 'viewerAutoLoad' => true, 'viewerCompact' => true, 'viewerTrackResponder' => $alert->status !== 'resolved', 'viewerShareResponder' => in_array($alert->status, ['active', 'acknowledged'], true) && $alert->user_id !== null && (($alert->source === 'website' && $alert->installation_id === 'website-user-'.(int) $alert->user_id) || ($alert->source === 'mobile' && $alert->device_id !== null)) && (auth()->user()?->isAdmin() || auth()->user()?->isOfficial() || auth()->user()?->isDeru()), 'viewerWatchReporter' => in_array($alert->status, ['active', 'acknowledged'], true) && $alert->user_id !== null && (($alert->source === 'website' && $alert->installation_id === 'website-user-'.(int) $alert->user_id) || ($alert->source === 'mobile' && $alert->device_id !== null)) && (auth()->user()?->isAdmin() || auth()->user()?->isOfficial() || auth()->user()?->isDeru()), 'viewerLiveAlertId' => $alert->id])
                @else
                    @if ($emergencyAddress)<p class="mt-3 font-semibold">{{ str_replace('Reporter-provided: ', '', $emergencyAddress) }}</p>@endif
                    <p class="mt-3 text-sm text-slate-500">Device location unavailable. Use the reporter’s emergency details or contact number.</p>
                @endif
            </section>
        </div>
        <div class="tn-sos-detail-column">
            <section class="tn-sos-detail-section" aria-label="Response">
                <h2 class="text-base font-bold text-slate-900">Response</h2>
                <dl class="tn-sos-detail-fields mt-3 text-sm">
                    <div><dt class="text-xs font-semibold text-slate-500">Response official</dt><dd class="mt-1 font-semibold">{{ $alert->acknowledgedBy?->name ?? 'Unassigned' }}</dd></div>
                    <div><dt class="text-xs font-semibold text-slate-500">Current status</dt><dd class="mt-1 font-semibold">{{ ucfirst($alert->status) }}</dd></div>
                    @if ($alert->status === 'resolved' && $alert->resolvedBy)<div class="tn-sos-wide"><dt class="text-xs font-semibold text-slate-500">Resolved by</dt><dd class="mt-1">{{ $alert->resolvedBy->name }}</dd></div>@endif
                </dl>
                @if ($alert->status !== 'resolved')
                <div class="mt-4 flex flex-wrap gap-2">
            @if ($alert->status !== 'resolved' && $alert->status !== 'acknowledged')
                <form method="POST" action="{{ route('emergency-alerts.acknowledge', $alert) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="rounded-xl bg-amber-500 px-5 py-3 text-sm font-black text-white shadow-sm hover:bg-amber-600">
                        Acknowledge
                    </button>
                </form>
            @endif

            @if ($alert->status !== 'resolved')
                <form method="POST" action="{{ route('emergency-alerts.resolve', $alert) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-3 text-sm font-black text-white shadow-sm hover:bg-emerald-700">
                        Mark Resolved
                    </button>
                </form>
            @endif
                </div>
                @endif
            </section>
            <section class="tn-sos-detail-section tn-incident-history" aria-label="Status history">
                <h2 class="text-base font-bold text-slate-900">Status History</h2>
                @include('distress-signal.status-history', ['alert' => $alert])
            </section>
        </div>
    </article>
</div>
@endsection
