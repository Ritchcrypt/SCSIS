@extends('layouts.admin')

@section('title', 'Report Incident | DaoSystem')

@section('content')
@php
    $rawRole = data_get(auth()->user(), 'role', 'resident');

    if (is_object($rawRole)) {
        $role = strtolower((string) data_get($rawRole, 'value', 'resident'));
    } else {
        $role = strtolower((string) $rawRole);
    }

    $allowedRoles = ['admin', 'official', 'resident'];
    $routePrefix = in_array($role, $allowedRoles, true) ? $role . '.' : 'resident.';

    $storeRouteName = Route::has($routePrefix . 'incidents.store')
        ? $routePrefix . 'incidents.store'
        : (Route::has('incidents.store') ? 'incidents.store' : null);

    $indexRouteName = Route::has($routePrefix . 'incidents.index')
        ? $routePrefix . 'incidents.index'
        : (Route::has('incidents.index') ? 'incidents.index' : null);

    $storeUrl = $storeRouteName ? route($storeRouteName) : '#';
    $indexUrl = $indexRouteName ? route($indexRouteName) : url()->previous();

    $categoryStoreRouteName =
        $routePrefix . 'incident-categories.quick-store';

    $categoryDeleteRouteName =
        $routePrefix . 'incident-categories.quick-delete';

    $canManageIncidentCategories =
        in_array($role, ['admin', 'official'], true)
        && Route::has($categoryStoreRouteName)
        && Route::has($categoryDeleteRouteName);

    $categories = $categories ?? collect();
    $barangays = $barangays ?? collect();
    $severityOptions = $severityOptions ?? [
        'low' => 'Low',
        'moderate' => 'Moderate',
        'high' => 'High',
        'critical' => 'Critical',
    ];

    $canAssessSeverity = in_array(
        $role,
        ['admin', 'official', 'dao'],
        true
    );
@endphp

<div class="space-y-6">
    {{-- Page Header --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <a href="{{ $indexUrl }}"
                   class="inline-flex items-center text-sm font-semibold text-blue-700 transition hover:text-blue-900">
                    ← Back to Incidents
                </a>

                <div class="mt-4">
                    <p class="text-sm font-bold uppercase tracking-wide text-blue-700">
                        Incident Reporting
                    </p>

                    <h1 class="mt-1 text-2xl font-bold text-slate-900">
                        Report New Incident
                    </h1>

                    <p class="mt-2 max-w-3xl text-sm text-slate-600">
                        Submit a real community safety incident report for review and response by authorized personnel.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Flash Messages --}}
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

    {{-- Validation Summary --}}
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700">
            <p class="font-bold">Please fix the following:</p>

            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form --}}
    <form method="POST" action="{{ $storeUrl }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <div class="grid w-full min-w-0 gap-6">
    {{-- Main Form --}}
    <div class="w-full min-w-0 space-y-6">
                {{-- Incident Details --}}
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-4">
                        <h2 class="text-base font-bold text-slate-900">
                            Incident Details
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Describe what happened clearly and accurately.
                        </p>
                    </div>

                    <div class="space-y-5 p-6">
<div class="grid gap-5 md:grid-cols-2">
                            <div>
                                <label for="category_id" class="mb-2 block text-sm font-semibold text-slate-700">
                                    Incident Category
                                </label>

                                <select
                                    id="category_id"
                                    name="category_id"
                                    required
                                    class="h-11 w-full rounded-xl border border-slate-300 px-4 text-sm text-slate-800 shadow-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                                >
                                    <option value="">Select category</option>

                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>
                                            {{ $category->category_name ?? $category->name ?? 'Category' }}
                                        </option>
                                    @endforeach
                                </select>

                                @error('category_id')
                                    <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
                                @enderror

                                @if ($canManageIncidentCategories)
                                    <div class="mt-2 flex flex-wrap items-center justify-end gap-2">
                                        <button
                                            type="button"
                                            onclick="document.getElementById('addIncidentCategoryPanel').classList.toggle('hidden')"
                                            class="inline-flex h-9 min-w-[116px] items-center justify-center rounded-xl border border-blue-200 bg-blue-50 px-3 text-xs font-bold text-blue-700 hover:bg-blue-100"
                                        >
                                            + Add Category
                                        </button>

                                        <button
                                            type="button"
                                            onclick="document.getElementById('removeIncidentCategoryPanel').classList.toggle('hidden')"
                                            class="inline-flex h-9 min-w-[116px] items-center justify-center rounded-xl border border-red-200 bg-red-50 px-3 text-xs font-bold text-red-700 hover:bg-red-100"
                                        >
                                            Remove Category
                                        </button>
                                    </div>
                                @endif
                                @if ($canManageIncidentCategories)
                                    <div id="addIncidentCategoryPanel" class="mt-3 hidden w-full rounded-xl border border-blue-200 bg-blue-50 p-4">
                                        <div class="flex min-w-0 flex-col gap-3 md:flex-row md:items-center">
                                            <label for="quick_incident_category_name" class="text-sm font-semibold">Category name</label>
            <input
                                                id="quick_incident_category_name"
                                                type="text"
                                                maxlength="100"

                                                class="h-11 min-w-0 flex-1 rounded-xl border border-blue-200 px-4 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                                            >

                                            <button
                                                type="button"
                                                data-store-url="{{ route($categoryStoreRouteName) }}"
                                                onclick="submitQuickIncidentCategoryForm(this)"
                                                class="inline-flex h-11 min-w-[118px] shrink-0 items-center justify-center rounded-xl bg-blue-700 px-4 text-sm font-bold text-white hover:bg-blue-800"
                                            >
                                                Save Category
                                            </button>
                                        </div>
                                    </div>

                                    <div id="removeIncidentCategoryPanel" class="mt-3 hidden w-full rounded-xl border border-red-200 bg-red-50 p-4">
                                        <div class="flex min-w-0 flex-col gap-3 md:flex-row md:items-center">
                                            <select
                                                id="delete_incident_category_id"
                                                class="h-11 min-w-0 flex-1 rounded-xl border border-red-200 px-4 text-sm outline-none focus:border-red-500 focus:ring-2 focus:ring-red-100"
                                            >
                                                <option value="">Select category to remove</option>

                                                @foreach ($categories as $category)
                                                    <option
                                                        value="{{ $category->id }}"
                                                        data-delete-url="{{ route($categoryDeleteRouteName, $category->id) }}"
                                                    >
                                                        {{ $category->category_name ?? $category->name ?? 'Category' }}
                                                    </option>
                                                @endforeach
                                            </select>

                                            <button
                                                type="button"
                                                onclick="submitQuickDeleteIncidentCategoryForm()"
                                                class="inline-flex h-11 min-w-[118px] shrink-0 items-center justify-center rounded-xl bg-red-600 px-4 text-sm font-bold text-white hover:bg-red-700"
                                            >
                                                Remove
                                            </button>
                                        </div>


                                    </div>
                                @endif
                            </div>

                            @if ($canAssessSeverity)
<div>
                                <label for="priority" class="mb-2 block text-sm font-semibold text-slate-700">
                                    Severity
                                </label>

                                <select
                                    id="priority"
                                    name="priority"

                                    class="h-11 w-full rounded-xl border border-slate-300 px-4 text-sm text-slate-800 shadow-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                                >
                                    <option value="">Pending assessment / select after verification</option>

                                    @foreach ($severityOptions as $value => $label)
                                        <option value="{{ $value }}" @selected(old('priority') === $value)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>

                                @error('priority')
                                    <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
@else
<div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
    <p class="text-sm font-bold text-slate-800">
        Severity assessment
    </p>

    <p class="mt-1 text-sm leading-6 text-slate-600">
        Severity will be assigned by DERU or a barangay official after the situation is assessed.
        You can still pinpoint the exact incident location on the map below.
    </p>
</div>
@endif
                        </div>

                        <div>
                            <label for="incident_description" class="mb-2 block text-sm font-semibold text-slate-700">
                                Description
                            </label>

                            <textarea
                                id="incident_description"
                                name="incident_description"
                                rows="6"
                                required

                                class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-800 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                            >{{ old('incident_description') }}</textarea>

                            @error('incident_description')
                                <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Location --}}
<div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-200 px-6 py-4">
        <h2 class="text-base font-bold text-slate-900">
            Location
        </h2>

        <p class="mt-1 text-sm text-slate-500">
            Select the barangay to move the map there automatically, then click the map to pin the exact incident location.
        </p>
    </div>

    <div class="space-y-5 p-6">
        <div>
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                <label for="barangay_id" class="block text-sm font-semibold text-slate-700">
                    Barangay
                </label>

                @if (in_array($role, ['admin', 'official'], true))
                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <button
                            type="button"
                            onclick="document.getElementById('addBarangayPanel').classList.toggle('hidden')"
                            class="inline-flex h-10 min-w-[118px] items-center justify-center rounded-xl border border-blue-200 bg-blue-50 px-3 text-xs font-bold text-blue-700 hover:bg-blue-100"
                        >
                            + Add Barangay
                        </button>

                        <button
                            type="button"
                            onclick="document.getElementById('removeBarangayPanel').classList.toggle('hidden')"
                            class="inline-flex h-10 min-w-[118px] items-center justify-center rounded-xl border border-red-200 bg-red-50 px-3 text-xs font-bold text-red-700 hover:bg-red-100"
                        >
                            Remove Barangay
                        </button>
                    </div>
                @endif
            </div>

            <select
                id="barangay_id"
                name="barangay_id"
                required
                class="h-11 w-full rounded-xl border border-slate-300 px-4 text-sm text-slate-800 shadow-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
            >
                <option value="">Select barangay</option>

                @foreach ($barangays as $barangay)
                    <option value="{{ $barangay->id }}" @selected((string) old('barangay_id') === (string) $barangay->id)>
                        {{ $barangay->barangay_name ?? $barangay->name ?? 'Barangay' }}
                    </option>
                @endforeach
            </select>

            @error('barangay_id')
                <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        @if (in_array($role, ['admin', 'official'], true))
            <div id="addBarangayPanel" class="hidden w-full rounded-xl border border-blue-200 bg-blue-50 p-4">
    <div class="flex min-w-0 flex-col gap-3 md:flex-row md:items-center">
        <label for="quick_barangay_name" class="text-sm font-semibold">Barangay name</label>
            <input
            id="quick_barangay_name"
            type="text"

            class="h-11 min-w-0 flex-1 rounded-xl border border-blue-200 px-4 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
        >

        <button
            type="button"
            onclick="submitQuickBarangayForm()"
            class="inline-flex h-11 min-w-[118px] shrink-0 items-center justify-center rounded-xl bg-blue-700 px-4 text-sm font-bold text-white hover:bg-blue-800"
        >
            Save Barangay
        </button>
    </div>
</div>

            <div id="removeBarangayPanel" class="hidden w-full rounded-xl border border-red-200 bg-red-50 p-4">
    <div class="flex min-w-0 flex-col gap-3 md:flex-row md:items-center">
        <select
            id="delete_barangay_id"
            class="h-11 min-w-0 flex-1 rounded-xl border border-red-200 px-4 text-sm outline-none focus:border-red-500 focus:ring-2 focus:ring-red-100"
        >
            <option value="">Select barangay to remove</option>

            @foreach ($barangays as $barangay)
                <option value="{{ $barangay->id }}">
                    {{ $barangay->barangay_name ?? $barangay->name ?? 'Barangay' }}
                </option>
            @endforeach
        </select>

        <button
            type="button"
            onclick="submitQuickDeleteBarangayForm()"
            class="inline-flex h-11 min-w-[118px] shrink-0 items-center justify-center rounded-xl bg-red-600 px-4 text-sm font-bold text-white hover:bg-red-700"
        >
            Remove
        </button>
    </div>


</div>
        @endif

        <div>
            <label for="location_address" class="mb-2 block text-sm font-semibold text-slate-700">
                Exact Location / Landmark
            </label>

            <textarea
                id="location_address"
                name="location_address"
                rows="4"
                required

                class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-800 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
            >{{ old('location_address') }}</textarea>

            @error('location_address')
                <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <input id="mapSearchInput" type="hidden">

            <p id="mapSearchStatus" class="text-xs text-slate-500">
                Select a barangay above to center the map automatically.
            </p>
        </div>

        <div>
            <div class="mb-3 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                <div>
                    <p class="text-sm font-semibold text-slate-700">
                        Pin Incident Location
                    </p>

                    <p class="mt-1 text-xs text-slate-500">
                        Select a barangay to center the map, then click the map to pin the exact incident location.
                    </p>
                </div>

                <button
                    type="button"
                    onclick="clearIncidentMapPin()"
                    class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50"
                >
                    Clear Pin
                </button>
            </div>

            <div
    id="incidentCreateMap"
    class="relative isolate h-[360px] w-full overflow-hidden rounded-2xl border border-slate-200"
    style="z-index: 0 !important; contain: paint;"
></div>
        </div>

        <input id="latitude" type="hidden" name="latitude" value="{{ old('latitude') }}">
        <input id="longitude" type="hidden" name="longitude" value="{{ old('longitude') }}">

        @error('latitude')
            <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
        @enderror

        @error('longitude')
            <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>

                {{-- Evidence --}}
                <div>
    <label for="evidence" class="block text-sm font-bold text-slate-700">
        Upload Evidence <span class="font-normal text-slate-500">(optional)</span>
    </label>

    <input id="evidence"
           type="file"
           name="evidence[]"
           accept="image/jpeg,image/png,image/webp,application/pdf"
           multiple
           data-image-preview="true"
           class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 shadow-sm file:mr-4 file:rounded-lg file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:text-sm file:font-bold file:text-blue-700 hover:file:bg-blue-100">

    <p class="mt-2 text-xs text-slate-500">
        Maximum 5 files. JPG, PNG, WEBP, or PDF only. Max 50MB each.
    </p>

    @error('evidence')
        <p class="mt-2 text-sm font-semibold text-red-600">{{ $message }}</p>
    @enderror

    @error('evidence.*')
        <p class="mt-2 text-sm font-semibold text-red-600">{{ $message }}</p>
    @enderror
</div>

            {{-- Right Panel --}}
<div class="w-full min-w-0 space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-4">
                        <h2 class="text-base font-bold text-slate-900">
                            Submission Info
                        </h2>
                    </div>

                    <div class="space-y-5 p-6">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                                Reporter
                            </p>

                            <p class="mt-1 text-sm font-semibold text-slate-900">
                                {{ auth()->user()->name }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                                Initial Status
                            </p>

                            <p class="mt-1">
                                <span class="inline-flex rounded-full border border-yellow-200 bg-yellow-100 px-3 py-1 text-xs font-bold text-yellow-700">
                                    Reported
                                </span>
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                                Date
                            </p>

                            <p class="mt-1 text-sm font-semibold text-slate-900">
                                {{ now()->format('F d, Y') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-blue-200 bg-blue-50 p-5">
                    <h3 class="text-sm font-bold text-blue-900">
                        Reminder
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-blue-800">
                        Submit only real and accurate incident information. False or misleading reports may delay emergency response.
                    </p>
                </div>

                <div class="flex flex-col gap-3">
                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center rounded-xl bg-blue-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                    >
                        Submit Incident Report
                    </button>

                    <a href="{{ $indexUrl }}"
                       class="inline-flex w-full items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                        Cancel
                    </a>
                </div>
            </div>
        </div>
    </form>
    @if (in_array($role, ['admin', 'official'], true))
    <form
        id="quickAddBarangayForm"
        method="POST"
        action="{{ route($routePrefix . 'barangays.quick-store') }}"
        class="hidden"
    >
        @csrf
        <input type="hidden" id="quick_barangay_name_hidden" name="barangay_name">
    </form>

    <form
        id="quickRemoveBarangayForm"
        method="POST"
        action="#"
        class="hidden"
    >
        @csrf
        @method('DELETE')
    </form>
@endif
</div>

<link rel="stylesheet"
      href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

      <style>
    #incidentCreateMap,
    #incidentCreateMap.leaflet-container {
        position: relative !important;
        z-index: 0 !important;
        isolation: isolate !important;
        overflow: hidden !important;
        contain: paint;
    }
</style>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
    const incidentCreateMapCenter = [11.3945, 122.6858];

    const incidentCreateMap = L.map('incidentCreateMap', {
        zoomControl: true,
        scrollWheelZoom: true,
    }).setView(incidentCreateMapCenter, 14);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(incidentCreateMap);

    let incidentCreateMarker = null;

    const latitudeInput = document.getElementById('latitude');
    const longitudeInput = document.getElementById('longitude');
    const mapSearchInput = document.getElementById('mapSearchInput');
    const mapSearchStatus = document.getElementById('mapSearchStatus');

    const oldLatitude = latitudeInput.value;
    const oldLongitude = longitudeInput.value;

    function createIncidentPickerIcon() {
        return L.divIcon({
            className: '',
            html: '<div style="height:26px;width:26px;border-radius:9999px;background:#172554;border:4px solid white;box-shadow:0 8px 20px rgba(15,23,42,.45);"></div>',
            iconSize: [26, 26],
            iconAnchor: [13, 13],
            popupAnchor: [0, -12],
        });
    }

    function placeIncidentMapPin(latitude, longitude, label = 'Selected incident location') {
        if (incidentCreateMarker) {
            incidentCreateMap.removeLayer(incidentCreateMarker);
        }

        latitudeInput.value = Number(latitude).toFixed(7);
        longitudeInput.value = Number(longitude).toFixed(7);

        incidentCreateMarker = L.marker([latitude, longitude], {
            icon: createIncidentPickerIcon(),
        }).addTo(incidentCreateMap);

        incidentCreateMarker.bindPopup(label).openPopup();
        latitudeInput.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function clearIncidentMapPin() {
        latitudeInput.value = '';
        longitudeInput.value = '';

        if (incidentCreateMarker) {
            incidentCreateMap.removeLayer(incidentCreateMarker);
            incidentCreateMarker = null;
        }

        latitudeInput.dispatchEvent(new Event('input', { bubbles: true }));
        mapSearchStatus.textContent = 'Map pin cleared.';
        mapSearchStatus.className = 'mt-2 text-xs text-slate-500';
    }

    async function searchIncidentMapLocation() {
        const query = mapSearchInput.value.trim();

        if (! query) {
            mapSearchStatus.textContent = 'Type a place, road, landmark, or barangay first.';
            mapSearchStatus.className = 'mt-2 text-xs text-red-600';
            return;
        }

        mapSearchStatus.textContent = 'Searching map location...';
        mapSearchStatus.className = 'mt-2 text-xs text-slate-500';

        try {
            const searchQuery = encodeURIComponent(query + ', Dao, Capiz, Philippines');
            const response = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${searchQuery}`, {
                headers: {
                    'Accept': 'application/json'
                }
            });

            const results = await response.json();

            if (! results.length) {
                mapSearchStatus.textContent = 'No map result found. Try a nearby landmark or barangay name.';
                mapSearchStatus.className = 'mt-2 text-xs text-red-600';
                return;
            }

            const result = results[0];
            const latitude = parseFloat(result.lat);
            const longitude = parseFloat(result.lon);

            incidentCreateMap.setView([latitude, longitude], 17);
            placeIncidentMapPin(latitude, longitude, result.display_name || 'Searched location');

            mapSearchStatus.textContent = 'Location found and pin was placed.';
            mapSearchStatus.className = 'mt-2 text-xs text-green-600';
        } catch (error) {
            mapSearchStatus.textContent = 'Map search failed. Check your internet connection and try again.';
            mapSearchStatus.className = 'mt-2 text-xs text-red-600';
        }
    }

    if (mapSearchInput) {
        mapSearchInput.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                searchIncidentMapLocation();
            }
        });
    }

    incidentCreateMap.on('click', function (event) {
        const latitude = event.latlng.lat;
        const longitude = event.latlng.lng;

        placeIncidentMapPin(latitude, longitude);
        mapSearchStatus.textContent = 'Map pin placed manually.';
        mapSearchStatus.className = 'mt-2 text-xs text-green-600';
    });

    if (oldLatitude && oldLongitude) {
        placeIncidentMapPin(oldLatitude, oldLongitude);
        incidentCreateMap.setView([oldLatitude, oldLongitude], 16);
    }

    latitudeInput.form?.addEventListener('tn:draft-restored', () => {
        if (latitudeInput.value && longitudeInput.value) {
            const lat = Number(latitudeInput.value), lng = Number(longitudeInput.value);
            if (Number.isFinite(lat) && Number.isFinite(lng)) {
                placeIncidentMapPin(lat, lng);
                incidentCreateMap.setView([lat, lng], 16);
            }
        } else if (incidentCreateMarker) {
            incidentCreateMap.removeLayer(incidentCreateMarker);
            incidentCreateMarker = null;
        }
    });

    function submitQuickBarangayForm() {
    const barangayNameInput = document.getElementById('quick_barangay_name');
    const hiddenBarangayName = document.getElementById('quick_barangay_name_hidden');
    const form = document.getElementById('quickAddBarangayForm');

    const barangayName = barangayNameInput.value.trim();

    if (! barangayName) {
        return;
    }

    hiddenBarangayName.value = barangayName;
    form.submit();
}

function submitQuickDeleteBarangayForm() {
    const barangayId = document.getElementById('delete_barangay_id').value;
    const form = document.getElementById('quickRemoveBarangayForm');

    if (! barangayId) {
        return;
    }


    const baseUrl = "{{ url('/admin/barangays') }}";
    form.action = `${baseUrl}/${barangayId}/quick-delete`;
    form.submit();
}
</script>

<script>
    function createIncidentReferenceForm(action, method, fields = {}) {
        const form = document.createElement('form');

        form.method = 'POST';
        form.action = action;
        form.classList.add('hidden');

        const csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = '_token';
        csrf.value = @json(csrf_token());
        form.appendChild(csrf);

        if (method && method.toUpperCase() !== 'POST') {
            const methodInput = document.createElement('input');
            methodInput.type = 'hidden';
            methodInput.name = '_method';
            methodInput.value = method.toUpperCase();
            form.appendChild(methodInput);
        }

        Object.entries(fields).forEach(([name, value]) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            form.appendChild(input);
        });

        document.body.appendChild(form);
        form.submit();
    }

    function submitQuickIncidentCategoryForm(button) {
        const input = document.getElementById('quick_incident_category_name');
        const categoryName = input?.value?.trim();
        const storeUrl = button?.dataset?.storeUrl;

        if (! categoryName || ! storeUrl) {
            return;
        }

        createIncidentReferenceForm(
            storeUrl,
            'POST',
            {
                category_name: categoryName,
            }
        );
    }

    function submitQuickDeleteIncidentCategoryForm() {
        const select = document.getElementById('delete_incident_category_id');
        const selectedOption = select?.options?.[select.selectedIndex];
        const deleteUrl = selectedOption?.dataset?.deleteUrl;

        if (! deleteUrl) {
            return;
        }


        createIncidentReferenceForm(
            deleteUrl,
            'DELETE'
        );
    }

    async function centerIncidentMapOnSelectedBarangay() {
        const barangaySelect =
            document.getElementById('barangay_id');

        const searchInput =
            document.getElementById('mapSearchInput');

        const status =
            document.getElementById('mapSearchStatus');

        if (! barangaySelect || ! searchInput) {
            return;
        }

        const option =
            barangaySelect.options[
                barangaySelect.selectedIndex
            ];

        const barangayName =
            option?.textContent?.trim();

        if (
            ! barangaySelect.value
            || ! barangayName
        ) {
            if (status) {
                status.textContent =
                    'Select a barangay above and the map will move to that area automatically.';
            }

            return;
        }

        /*
         * A changed barangay invalidates an exact pin from the previous
         * barangay. Clear it before moving the map.
         */
        if (
            typeof clearIncidentMapPin
            === 'function'
        ) {
            clearIncidentMapPin();
        }

        searchInput.value =
            barangayName;

        if (
            typeof searchIncidentMapLocation
            !== 'function'
        ) {
            return;
        }

        if (status) {
            status.textContent =
                `Moving map to ${barangayName}, Dao, Capiz...`;
        }

        await searchIncidentMapLocation();

        /*
         * The established search helper also places a marker. For automatic
         * barangay centering we keep only the map position; the reporter must
         * still click the map for the exact incident point.
         */
        if (
            typeof clearIncidentMapPin
            === 'function'
        ) {
            clearIncidentMapPin();
        }

        if (status) {
            status.textContent =
                `Map centered on ${barangayName}. Click the map to pin the exact incident location.`;
        }
    }

    document.addEventListener(
        'DOMContentLoaded',
        function () {
            const barangaySelect =
                document.getElementById(
                    'barangay_id'
                );

            if (! barangaySelect) {
                return;
            }

            barangaySelect.addEventListener(
                'change',
                centerIncidentMapOnSelectedBarangay
            );

            const latitude =
                document.getElementById(
                    'latitude'
                )?.value;

            const longitude =
                document.getElementById(
                    'longitude'
                )?.value;

            if (
                barangaySelect.value
                && ! latitude
                && ! longitude
            ) {
                centerIncidentMapOnSelectedBarangay();
            }
        }
    );
</script>
@endsection
