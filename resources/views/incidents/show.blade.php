@extends('layouts.admin')

@section('title', 'Incident Details | DaoSystem')

@section('content')
@include('components.incident-controls')
<link rel="stylesheet"
      href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<style>
    #incidentDetailMap {
        height: 360px;
        width: 100%;
        border-radius: 1rem;
        z-index: 1;
    }

    .incident-detail-pin {
        width: 26px;
        height: 26px;
        border-radius: 9999px;
        background: #172554;
        border: 4px solid white;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.45);
    }
</style>

@php
    /*
    |--------------------------------------------------------------------------
    | Route Prefix Resolver
    |--------------------------------------------------------------------------
    | Keeps the page compatible with admin, official, and resident routes.
    */

    $rawRole = data_get(auth()->user(), 'role', 'admin');

    if (is_object($rawRole)) {
        $role = strtolower((string) data_get($rawRole, 'value', 'admin'));
    } else {
        $role = strtolower((string) $rawRole);
    }

    if ($role === 'dao') { $role = 'official'; }
    $allowedRoles = ['admin', 'deru', 'official', 'resident'];
    $routePrefix = in_array($role, $allowedRoles, true) ? $role . '.' : 'admin.';

    $indexRouteName = Route::has($routePrefix . 'incidents.index')
        ? $routePrefix . 'incidents.index'
        : (Route::has('incidents.index') ? 'incidents.index' : null);

    $indexUrl = $indexRouteName ? route($indexRouteName) : url()->previous();

    $updateStatusRouteName = Route::has($routePrefix . 'incidents.update-status')
    ? $routePrefix . 'incidents.update-status'
    : (Route::has('incidents.update-status') ? 'incidents.update-status' : null);

$updateStatusUrl = $updateStatusRouteName
    ? route($updateStatusRouteName, $incident)
    : null;

$escalateRouteName = Route::has($routePrefix . 'incidents.escalate')
    ? $routePrefix . 'incidents.escalate'
    : (Route::has('incidents.escalate') ? 'incidents.escalate' : null);

$escalateUrl = $escalateRouteName
    ? route($escalateRouteName, $incident)
    : null;

$messageRouteName = Route::has($routePrefix . 'incidents.messages.store')
    ? $routePrefix . 'incidents.messages.store'
    : (Route::has($routePrefix . 'incidents.store-message')
        ? $routePrefix . 'incidents.store-message'
        : (Route::has('incidents.messages.store')
            ? 'incidents.messages.store'
            : (Route::has('incidents.store-message') ? 'incidents.store-message' : null)));

$messageUrl = $messageRouteName
    ? route($messageRouteName, $incident)
    : null;

$statuses = $statuses ?? collect();
$responders = $responders ?? ($tanods ?? collect());

$currentStatusId = data_get($incident, 'status_id')
    ?? data_get($incident, 'status.id')
    ?? data_get($incident, 'currentStatus.id');

$currentAssigneeId = data_get($incident, 'assigned_to')
    ?? data_get($incident, 'assigned_tanod_id')
    ?? data_get($incident, 'assignedResponder.id')
    ?? data_get($incident, 'assignedTanod.id')
    ?? data_get($incident, 'assignedUser.id')
    ?? data_get($incident, 'assignee.id');

    /*
    |--------------------------------------------------------------------------
    | Local Badge Helpers
    |--------------------------------------------------------------------------
    */

    $severityBadgeClass = function ($severity) {
        $severity = strtolower((string) $severity);

        return match ($severity) {
            'critical', 'emergency' => 'bg-red-100 text-red-700 border-red-200',
            'high' => 'bg-orange-100 text-orange-700 border-orange-200',
            'medium', 'moderate' => 'bg-yellow-100 text-yellow-700 border-yellow-200',
            'low' => 'bg-green-100 text-green-700 border-green-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    };

    $statusBadgeClass = function ($status) {
        $status = strtolower((string) $status);

        return match ($status) {
            'pending', 'reported' => 'bg-yellow-100 text-yellow-700 border-yellow-200',
            'verified', 'validated' => 'bg-blue-100 text-blue-700 border-blue-200',
            'responding', 'in progress', 'in_progress' => 'bg-indigo-100 text-indigo-700 border-indigo-200',
            'resolved', 'completed', 'closed' => 'bg-green-100 text-green-700 border-green-200',
            'rejected', 'invalid', 'cancelled', 'canceled' => 'bg-red-100 text-red-700 border-red-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    };

    /*
    |--------------------------------------------------------------------------
    | Safe Incident Values
    |--------------------------------------------------------------------------
    */

    $incidentTitle = data_get($incident, 'display_title')
        ?? data_get($incident, 'incident_title')
        ?? data_get($incident, 'title')
        ?? 'Untitled Incident';

    $incidentDescription = data_get($incident, 'incident_description')
        ?? data_get($incident, 'description')
        ?? data_get($incident, 'details')
        ?? 'No description provided.';

    $categoryId = data_get($incident, 'category_id');

$categoryRecord = null;

if ($categoryId) {
    $categoryRecord = \App\Models\IncidentCategory::find($categoryId);
}

$categoryName = data_get($incident, 'category.category_name')
    ?? data_get($incident, 'category.name')
    ?? data_get($categoryRecord, 'category_name')
    ?? data_get($categoryRecord, 'name')
    ?? data_get($incident, 'type')
    ?? data_get($incident, 'incident_type')
    ?? 'Uncategorized';

    $severityLabel = data_get($incident, 'severity_label')
        ?? data_get($incident, 'severity')
        ?? data_get($incident, 'priority')
        ?? 'Low';

    $statusName = data_get($incident, 'currentStatus.status_name')
        ?? data_get($incident, 'status.status_name')
        ?? data_get($incident, 'status.name')
        ?? data_get($incident, 'status')
        ?? 'Pending';

    $barangayName = data_get($incident, 'barangay.barangay_name')
        ?? data_get($incident, 'barangay.name')
        ?? (is_string(data_get($incident, 'barangay')) ? data_get($incident, 'barangay') : null)
        ?? '—';

    $locationAddress = data_get($incident, 'location.location_address')
        ?? data_get($incident, 'location.address')
        ?? data_get($incident, 'address')
        ?? (is_string(data_get($incident, 'location')) ? data_get($incident, 'location') : null)
        ?? 'No exact location provided';

    $latitude = data_get($incident, 'location.latitude')
    ?? data_get($incident, 'latitude');

$longitude = data_get($incident, 'location.longitude')
    ?? data_get($incident, 'longitude');

$hasMapCoordinates = is_numeric($latitude) && is_numeric($longitude);

$incidentMapLatitude = $hasMapCoordinates
    ? (float) $latitude
    : 11.3945;

$incidentMapLongitude = $hasMapCoordinates
    ? (float) $longitude
    : 122.6858;

$barangayMapSearch = $locationAddress !== 'No exact location provided'
    ? $locationAddress
    : ($barangayName !== '—' ? $barangayName : $incidentTitle);

$tnMapUser = auth()->user();
$tnMapRoute = $tnMapUser?->isAdmin() ? 'admin.map.index'
    : ($tnMapUser?->isDeru() ? 'deru.map.index' : ($tnMapUser?->isOfficial() ? 'official.map.index' : null));
$barangayMapUrl = $tnMapRoute && \Illuminate\Support\Facades\Gate::allows('viewBarangayMap') && Route::has($tnMapRoute)
    ? route($tnMapRoute, ['incident' => $incident->id])
    : null;

    $reporterName = data_get($incident, 'reporter.name')
        ?? data_get($incident, 'user.name')
        ?? data_get($incident, 'resident.name')
        ?? data_get($incident, 'reported_by')
        ?? 'Unknown Reporter';

    $reporterEmail = data_get($incident, 'reporter.email')
        ?? data_get($incident, 'user.email')
        ?? data_get($incident, 'resident.email')
        ?? null;

    $reporterContact = data_get($incident, 'reporter.contact_number')
        ?? data_get($incident, 'reporter.phone')
        ?? data_get($incident, 'user.contact_number')
        ?? data_get($incident, 'resident.contact_number')
        ?? data_get($incident, 'contact_number')
        ?? '—';

    $assignedName = data_get($incident, 'assignedResponder.name')
        ?? data_get($incident, 'assignedTanod.name')
        ?? data_get($incident, 'assignedUser.name')
        ?? data_get($incident, 'assignee.name')
        ?? data_get($incident, 'assigned_to')
        ?? 'Not assigned';

    $reportedRaw = data_get($incident, 'incident_datetime')
        ?? data_get($incident, 'reported_at')
        ?? data_get($incident, 'created_at');

    try {
        $reportedDate = $reportedRaw
            ? \Carbon\Carbon::parse($reportedRaw)->format('F d, Y')
            : '—';

        $reportedTime = $reportedRaw
            ? \Carbon\Carbon::parse($reportedRaw)->format('h:i A')
            : '—';
    } catch (\Throwable $e) {
        $reportedDate = '—';
        $reportedTime = '—';
    }

    $updatedRaw = data_get($incident, 'updated_at');

    try {
        $lastUpdated = $updatedRaw
            ? \Carbon\Carbon::parse($updatedRaw)->format('F d, Y h:i A')
            : '—';
    } catch (\Throwable $e) {
        $lastUpdated = '—';
    }

    /*
    |--------------------------------------------------------------------------
    | Optional Collections
    |--------------------------------------------------------------------------
    */

    $evidences = data_get($incident, 'evidences')
        ?? data_get($incident, 'evidence')
        ?? data_get($incident, 'attachments')
        ?? collect();

    $histories = data_get($incident, 'statusHistories')
        ?? data_get($incident, 'statusHistory')
        ?? data_get($incident, 'status_histories')
        ?? data_get($incident, 'histories')
        ?? collect();

    $messages = data_get($incident, 'messages')
        ?? data_get($incident, 'incidentMessages')
        ?? collect();
$canUpdateIncident = $updateStatusUrl
    && in_array($role, ['admin', 'official', 'dao', 'deru'], true)
    && (auth()->user()?->can('update', $incident) ?? false);

$canAssignResponder = in_array($role, ['admin', 'official', 'dao', 'deru'], true);
$canAssessSeverity = (auth()->user()?->isAdmin() ?? false);

$canEscalateIncident = $escalateUrl
    && in_array($role, ['admin', 'official', 'dao', 'deru'], true)
    && (auth()->user()?->can('escalate', $incident) ?? false);

$canOpenBarangayMap = (bool) $barangayMapUrl;

$agencyOptions = $agencyOptions ?? [
        'PNP' => 'PNP',
        'BFP' => 'BFP',
        'MDRRMO' => 'MDRRMO',
        'DSWD' => 'DSWD',
        'DOH' => 'DOH',
        'Red Cross' => 'Red Cross',
        'Municipal Government' => 'Municipal Government',
    ];
@endphp

<div class="space-y-6">
    {{-- Compact incident header --}}
    <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
        @include('components.module-back-button', ['href' => $indexUrl, 'label' => 'Back to Incidents'])
        <h1 class="min-w-0 break-words text-xl font-bold text-slate-900">{{ $incidentTitle }}</h1>
    </div>

    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            @foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach
        </div>
    @endif
    {{-- Flash Messages: shared popup hides matching standalone feedback after enhancement. --}}
    @if (session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-5 py-4 text-sm font-medium text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-medium text-red-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- Incident details: one summary and one integrated response/location card. --}}
    <div class="space-y-4 tn-incident-compact">
        <div class="tn-incident-group rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="text-base font-bold text-slate-900">
                        Incident Summary
                    </h2>

                </div>

                <div class="grid gap-5 p-6 sm:grid-cols-2">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                            Incident Type
                        </p>

                        <p class="mt-1 text-sm font-semibold text-slate-900">
                            {{ $categoryName }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                            Current Status
                        </p>

                        <p class="mt-1">
                            <span class="inline-flex rounded-full border px-3 py-1 text-xs font-bold {{ $statusBadgeClass($statusName) }}">
                                {{ ucfirst(str_replace('_', ' ', (string) $statusName)) }}
                            </span>
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                            Severity
                        </p>

                        <p class="mt-1">
                            <span class="inline-flex rounded-full border px-3 py-1 text-xs font-bold {{ $severityBadgeClass($severityLabel) }}">
                                {{ ucfirst((string) $severityLabel) }}
                            </span>
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                            Date Reported
                        </p>

                        <p class="mt-1 text-sm font-semibold text-slate-900">
                            {{ $reportedDate }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                            Time Reported
                        </p>

                        <p class="mt-1 text-sm font-semibold text-slate-900">
                            {{ $reportedTime }}
                        </p>
                    </div>
                </div>
            <section>
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="text-base font-bold text-slate-900">
                        Reporter Information
                    </h2>
                </div>

                <div class="space-y-5 p-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                            Name
                        </p>

                        <p class="mt-1 text-sm font-semibold text-slate-900">
                            {{ $reporterName }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                            Contact Number
                        </p>

                        <p class="mt-1 text-sm font-semibold text-slate-900">
                            {{ $reporterContact }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                            Email
                        </p>

                        <p class="mt-1 text-sm font-semibold text-slate-900">
                            {{ $reporterEmail ?: '—' }}
                        </p>
                    </div>
                </div></section>
            <section>
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="text-base font-bold text-slate-900">
                        Record Info
                    </h2>
                </div>

                <div class="space-y-5 p-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                            Incident ID
                        </p>

                        <p class="mt-1 text-sm font-semibold text-slate-900">
                            INC-{{ data_get($incident, 'id') }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                            Last Updated
                        </p>

                        <p class="mt-1 text-sm font-semibold text-slate-900">
                            {{ $lastUpdated }}
                        </p>
                    </div>
                </div></section>
            <section>
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="text-base font-bold text-slate-900">
                        Description
                    </h2>
                </div>

                <div class="p-6">
                    <p class="whitespace-pre-line text-sm leading-6 text-slate-700">
                        {{ $incidentDescription }}
                    </p>
                </div></section>
            <section>
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="text-base font-bold text-slate-900">
                        Attachments
                    </h2>

                    </div>

                <div class="p-6">
                    @if (count($evidences))
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($evidences as $evidence)
@php
    $evidenceId = data_get($evidence, 'id');

    $filePath = data_get($evidence, 'file_path')
        ?? data_get($evidence, 'path')
        ?? data_get($evidence, 'url')
        ?? data_get($evidence, 'file_url');

    $fileName = data_get($evidence, 'file_name')
        ?? data_get($evidence, 'name')
        ?? basename((string) $filePath);

    $fileType = strtolower((string) (
        data_get($evidence, 'file_type')
        ?? data_get($evidence, 'mime_type')
        ?? pathinfo((string) $filePath, PATHINFO_EXTENSION)
    ));

    $isImage = str_contains($fileType, 'image')
        || in_array($fileType, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);

    $fileUrl = $evidenceId && Route::has('incident-evidence.file')
        ? route('incident-evidence.file', $evidenceId)
        : null;
@endphp

                                <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                                    @if ($fileUrl && $isImage)
                                        <a href="{{ $fileUrl }}" target="_blank" class="block">
                                            <img src="{{ $fileUrl }}"
                                                 alt="{{ $fileName }}"
                                                 class="h-40 w-full object-cover">
                                        </a>
                                    @else
                                        <div class="flex h-40 items-center justify-center bg-slate-100 text-4xl">
                                            📎
                                        </div>
                                    @endif

                                    <div class="p-4">
                                        <p class="truncate text-sm font-semibold text-slate-800">
                                            {{ $fileName ?: 'Attachment' }}
                                        </p>

                                        @if ($fileUrl)
                                            <a href="{{ $fileUrl }}"
                                               target="_blank"
                                               class="mt-2 inline-flex text-sm font-semibold text-blue-700 hover:text-blue-900">
                                                Open File
                                            </a>
                                        @else
                                            <p class="mt-2 text-sm text-slate-500">
                                                File path unavailable
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center">
                            <div class="text-3xl">
                                📎
                            </div>

                            <h3 class="mt-3 text-sm font-bold text-slate-900">
                                No attachments uploaded
                            </h3>

                            <p class="mt-1 text-sm text-slate-500">
                                This incident report has no attached files.
                            </p>
                        </div>
                    @endif
                </div></section>
        </div>
        <div class="tn-incident-group rounded-2xl border border-slate-200 bg-white shadow-sm tn-incident-operations">
            <div class="tn-incident-response-grid {{ $canUpdateIncident || $canEscalateIncident ? 'tn-incident-staff-grid' : '' }}">
                @if ($canUpdateIncident || $canEscalateIncident)
                    <div class="tn-incident-response-actions">
                        @if ($canUpdateIncident)
                            <section>
                    <div class="border-b border-slate-200 px-6 py-4">
                        <h2 class="text-base font-bold text-slate-900">
                            Update Incident
                        </h2>


                    </div>

                    <form method="POST" action="{{ $updateStatusUrl }}" class="space-y-4 p-6" data-tn-once>
                        @csrf
                        <input type="hidden" name="tn_incident_revision" value="{{ \App\Support\WebsiteIncidentActionState::revision($incident) }}">
                        @method('PATCH')

                        <div>
                            <label for="status_id" class="mb-2 block text-sm font-semibold text-slate-700">
                                Status
                            </label>

                            <select
                                id="status_id"
                                name="status_id"
                                required
                                class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-800 shadow-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                            >
                                @if (strcasecmp(trim((string) $statusName), 'Escalated') === 0)
                                    <option value="keep" selected>Keep current status</option>
                                @else
                                    <option value="">Status</option>
                                @endif

                                @foreach ($statuses as $status)
                                    @php
                                        $statusValue = data_get($status, 'id');
                                        $statusLabel = data_get($status, 'status_name')
                                            ?? data_get($status, 'name')
                                            ?? data_get($status, 'label')
                                            ?? 'Status';
                                    @endphp

                                    @continue(strcasecmp(trim((string) $statusLabel), 'Escalated') === 0)
                                    <option value="{{ $statusValue }}" @selected((string) $currentStatusId === (string) $statusValue || (strcasecmp((string) $incident->currentStatus?->getRawOriginal('status_name'), 'Closed') === 0 && strcasecmp((string) $statusLabel, 'Resolved') === 0))>
                                        {{ $statusLabel }}
                                    </option>
                                @endforeach
                            </select>

                            @error('status_id')
                                <p class="mt-2 text-sm font-medium text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>
                        @if ($canAssignResponder)
                            <div>
                                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                    <label for="assigned_to" class="block text-sm font-semibold text-slate-700">{{ $role === 'deru' ? 'DERU responder' : 'Response official' }}</label>
                                    @if(auth()->user()->isOfficial()) <a href="{{ route('official.roster.index') }}" class="text-xs font-semibold text-blue-700 underline">Official Roster</a> @elseif(auth()->user()->isDeru()) <a href="{{ route('deru.roster.index') }}" class="text-xs font-semibold text-blue-700 underline">DERU Roster</a> @endif
                                </div>
                                <select id="assigned_to" name="assigned_to" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                                    <option value="keep" @selected($errors->has('tn_incident_revision') || old('assigned_to', 'keep') === 'keep')>Current: {{ $incident->assignedTanod?->user?->name ?? ($incident->assigned_to ? "Official #".$incident->assigned_to : "Unassigned") }}</option>
                                    <option value="" @selected(!$errors->has('tn_incident_revision') && old('assigned_to') === '')>Unassigned</option>
                                    @foreach ($responders as $responder)
                                        <option value="{{ $responder->id }}" @selected(!$errors->has('tn_incident_revision') && (string)old('assigned_to', 'keep') === (string)$responder->id)>{{ $responder->user?->name ?? 'Official' }} — {{ ($responderDuty ?? collect())->get($responder->user_id, false) ? 'On duty' : 'Off duty' }}</option>
                                    @endforeach
                                </select>
                                @error('assigned_to') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                        @endif
                        @if ($canAssessSeverity)
                            <div>
                                <label for="priority" class="mb-2 block text-sm font-semibold text-slate-700">
                                    Assessed Severity
                                </label>

                                @php
                                    $tnSavedSeverity = $incident->severity_needs_assessment ? '' : strtolower((string) $incident->priority);
                                    $tnSavedSeverity = $tnSavedSeverity === 'medium' ? 'moderate' : $tnSavedSeverity;
                                @endphp
                                <select id="priority" name="priority" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-800 shadow-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                    @if (! array_key_exists($tnSavedSeverity, $severityOptions))
                                        <option value="" selected>{{ $incident->severity_needs_assessment ? 'Pending assessment' : $incident->severity_label }}</option>
                                    @endif
                                    @foreach ($severityOptions as $value => $label)
                                        <option value="{{ $value }}" @selected($tnSavedSeverity === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>



                                @error('priority')
                                    <p class="mt-2 text-sm font-medium text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>
                        @endif

                        <button
                            type="submit"
                            class="inline-flex w-full items-center justify-center rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                        >
                            Save Update
                        </button>
                    </form></section>
                        @endif
                        @if ($canEscalateIncident)
                            <section>
                    <div class="border-b border-slate-200 px-6 py-4">
                        <h2 class="text-base font-bold text-slate-900">
                            Escalate Incident
                        </h2>


                    </div>

                    <form method="POST" action="{{ $escalateUrl }}" class="space-y-4 p-6" data-tn-once>
                        @csrf
                        <input type="hidden" name="tn_incident_revision" value="{{ \App\Support\WebsiteIncidentActionState::revision($incident) }}">

                        @php
                            $tnAgencyReasonValues = \App\Support\WebsiteEscalationAgencies::agencyReasonValues();
                        @endphp
                        <fieldset class="rounded-xl border border-slate-300 p-4">
                            <legend class="px-2 text-sm font-semibold text-slate-700">Response agencies</legend>
                            <div class="grid gap-2 sm:grid-cols-2">
                                @foreach ($agencyOptions as $agencyValue => $agencyLabel)
                                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-3 py-3 text-sm font-semibold">
                                        <input type="checkbox" name="agencies[]" value="{{ $agencyValue }}" data-tn-agency-reason="{{ $tnAgencyReasonValues[$agencyValue] ?? '' }}" @checked(in_array((string)$agencyValue, (array)old('agencies', []), true)) class="h-4 w-4 rounded border-slate-300 text-blue-600">
                                        <span>{{ $agencyLabel }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('agencies') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                            @error('agencies.*') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                            @error('agency') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                        </fieldset>

                        <div>
                            <label for="reason" class="mb-2 block text-sm font-semibold text-slate-700">
                                Escalation Reason
                            </label>

                            <select id="reason" name="reason" required aria-label="Escalation reason" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                                <option value="">Escalation reason</option>
                                @foreach(\App\Support\WebsiteEscalationAgencies::reasonOptions() as $title => $description)
                                    <option value="{{ $title }}: {{ $description }}" @selected(old('reason') === $title.': '.$description)>{{ $title }}</option>
                                @endforeach
                                @if(old('reason') && !collect(\App\Support\WebsiteEscalationAgencies::reasonOptions())->map(fn($description,$title) => $title.': '.$description)->contains(old('reason')))
                                    <option value="{{ old('reason') }}" selected>Previously entered reason</option>
                                @endif
                            </select>
                            <p id="tnEscalationReasonPreview" class="mt-2 text-sm text-slate-600" aria-live="polite"></p>
                            @include('components.incident-agency-reason-sync')

                            @error('reason')
                                <p class="mt-2 text-sm font-medium text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <button
                            type="submit"
                            class="inline-flex w-full items-center justify-center rounded-xl bg-red-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-red-800 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2"
                        >
                            Escalate Incident
                        </button>
                    </form>
                    @include('components.incident-agency-directory')</section>
                        @endif
                    </div>
                @endif
                <div class="tn-incident-context">
                    <section class="tn-incident-history" aria-label="Status history">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="text-base font-bold text-slate-900">
                        Status History
                    </h2>


                </div>

                <div class="p-6">
                    <div class="tn-current-response rounded-xl border border-slate-200 p-3 mb-3">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div><p class="text-xs font-semibold text-slate-500">Response official</p><p class="mt-1 text-sm font-semibold text-slate-900">{{ $incident->assignedTanod?->user?->name ?? ($incident->assigned_to ? 'Official #'.$incident->assigned_to : 'Unassigned') }}</p></div>
                            <div><p class="text-xs font-semibold text-slate-500">Assessed severity</p><p class="mt-1 text-sm font-semibold text-slate-900">{{ $incident->severity_label }}</p></div>
                        </div>
                    </div>
                    @if (count($histories))
                        <div class="tn-history-scroll-shell">
                        <div id="tnIncidentHistoryList" class="space-y-4 tn-history-list" tabindex="0" aria-label="Incident status history">
                            @foreach (collect($histories)->sortByDesc('id')->values() as $history)
                                @php
                                    $historyStatus = data_get($history, 'status.status_name')
                                        ?? data_get($history, 'status.name')
                                        ?? data_get($history, 'status')
                                        ?? data_get($history, 'new_status')
                                        ?? 'Updated';

                                    $historyRemarks = data_get($history, 'remarks')
                                        ?? data_get($history, 'note')
                                        ?? data_get($history, 'description')
                                        ?? null;

                                    $historyUser = data_get($history, 'user.name')
                                        ?? data_get($history, 'updatedBy.name')
                                        ?? data_get($history, 'createdBy.name')
                                        ?? 'System';

                                    $historyRawDate = data_get($history, 'created_at')
                                        ?? data_get($history, 'updated_at');

                                    try {
                                        $historyDate = $historyRawDate
                                            ? \Carbon\Carbon::parse($historyRawDate)->format('M d, Y h:i A')
                                            : '—';
                                    } catch (\Throwable $e) {
                                        $historyDate = '—';
                                    }
                                @endphp

                                <div class="tn-history-entry relative border-l-2 border-slate-200 pl-4">
                                    <div class="absolute -left-[7px] top-1 h-3 w-3 rounded-full bg-blue-700"></div>

                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex rounded-full border px-3 py-1 text-xs font-bold tn-history-status">
                                            {{ ucfirst(str_replace('_', ' ', (string) $historyStatus)) }}
                                        </span>

                                        <span class="text-xs font-medium text-slate-500">
                                            {{ $historyDate }}
                                        </span>
                                    </div>

                                    <p class="mt-2 text-sm font-semibold text-slate-900">
                                        Updated by {{ $historyUser }}
                                    </p>

                                    @if ($historyRemarks)
                                        <p class="mt-1 whitespace-pre-line break-words text-sm leading-6 text-slate-600">
                                            {{ \App\Support\WebsiteIncidentActionState::displayRemarks($historyRemarks) }}
                                        </p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        @include('components.history-scroll-rail', ['historyScrollId' => 'tnIncidentHistoryList'])
                        </div>
                    @else
                        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center">
                            <div class="text-3xl">
                                🕒
                            </div>

                            <h3 class="mt-3 text-sm font-bold text-slate-900">
                                No status history yet
                            </h3>

                            <p class="mt-1 text-sm text-slate-500">
                                Updates will appear here once this incident is processed.
                            </p>
                        </div>
                    @endif
                </div></section>
                    <section class="tn-incident-location">
    <div class="border-b border-slate-200 px-6 py-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-900">
                    Location Details
                </h2>

                </div>

            @if ($canOpenBarangayMap)
                <a href="{{ $barangayMapUrl }}"
                   class="inline-flex items-center justify-center rounded-xl border border-blue-700 px-4 py-2 text-sm font-bold text-blue-700 hover:bg-blue-50">
                    Open in Barangay Map
                </a>
            @endif
        </div>
    </div>

    <div class="space-y-5 p-6">
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                    Barangay
                </p>

                <p class="mt-1 text-sm font-semibold text-slate-900">
                    {{ $barangayName }}
                </p>
            </div>

            <div class="sm:col-span-2">


                <p class="mt-1 text-sm leading-6 text-slate-700">
                    {{ \App\Support\WebsiteLocationLabel::display($locationAddress) }}
                </p>
            </div>
        </div>

        <div>
            <p class="mb-3 text-sm font-semibold text-slate-700">
                Incident Location Preview
            </p>

            <div id="incidentDetailMap"></div>

            @unless ($hasMapCoordinates)
                <p class="mt-3 rounded-xl border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm font-medium text-yellow-700">
                    No coordinates saved for this incident yet. Set its location from the Barangay Map module.
                </p>
            @endunless
        </div>
    </div></section>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="incidentDetailMapData"
     class="hidden"
     data-latitude="{{ $incidentMapLatitude }}"
     data-longitude="{{ $incidentMapLongitude }}"
     data-has-coordinates="{{ $hasMapCoordinates ? '1' : '0' }}"></div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
    const incidentDetailMapData = document.getElementById('incidentDetailMapData');

    const incidentDetailLatitude = parseFloat(
        incidentDetailMapData.getAttribute('data-latitude') || '11.3945'
    );

    const incidentDetailLongitude = parseFloat(
        incidentDetailMapData.getAttribute('data-longitude') || '122.6858'
    );

    const incidentHasCoordinates =
        incidentDetailMapData.getAttribute('data-has-coordinates') === '1';

    const incidentDetailMap = L.map('incidentDetailMap', {
        zoomControl: true,
        scrollWheelZoom: true,
    }).setView(
        [incidentDetailLatitude, incidentDetailLongitude],
        incidentHasCoordinates ? 16 : 13
    );

    const tnStreetLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(incidentDetailMap);
    const tnSatelliteLayer = L.tileLayer('https://services.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        maxNativeZoom: 18,
        attribution: 'Imagery &copy; Esri, Vantor, Earthstar Geographics and the GIS User Community'
    });
    L.control.layers({'Street map': tnStreetLayer, 'Satellite': tnSatelliteLayer}, {}, {position: 'topright', collapsed: false}).addTo(incidentDetailMap);
    @include('components.dao-boundary-overlay', ['tnBoundaryMap' => 'incidentDetailMap'])

    function createIncidentDetailIcon() {
        return L.divIcon({
            className: '',
            html: '<div class="incident-detail-pin"></div>',
            iconSize: [26, 26],
            iconAnchor: [13, 13],
            popupAnchor: [0, -12],
        });
    }

    if (incidentHasCoordinates) {
        L.marker([incidentDetailLatitude, incidentDetailLongitude], {
            icon: createIncidentDetailIcon(),
        })
            .addTo(incidentDetailMap)
            .bindPopup('Incident location')
            .openPopup();
    } else {
        L.popup()
            .setLatLng([incidentDetailLatitude, incidentDetailLongitude])
            .setContent('No saved coordinates for this incident.')
            .openOn(incidentDetailMap);
    }
</script>
@endsection
