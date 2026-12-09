@extends('layouts.admin')

@section('title', 'Report Incident | DaoSystem')

@section('content')
@include('components.incident-controls')
<style>
.tn-incident-report .tn-report-reference{border-top:1px solid var(--tn-border,#cbd5e1);padding-top:.5rem}
.tn-incident-report .tn-report-reference summary{cursor:pointer;color:var(--tn-accent-text,#1d4ed8);font-size:.8rem;font-weight:650;width:fit-content;padding:.15rem .25rem; border-radius:.4rem}
.tn-incident-report .tn-report-small-action{display:inline-flex;align-items:center;justify-content:center;min-height:36px;padding:.4rem .75rem;border:1px solid var(--tn-border,#cbd5e1);border-radius:.75rem;background:var(--tn-surface-soft,#f1f5f9);color:var(--tn-text-main,#0f172a);font-size:.8rem;font-weight:650;cursor:pointer;white-space:normal}
.tn-incident-report .tn-report-small-action:hover{background:var(--tn-accent-soft,#dbeafe)}
.tn-incident-report .tn-report-remove{color:var(--tn-text-main,#0f172a)}
.tn-incident-report .tn-report-status{display:inline-flex;align-items:center;border:1px solid var(--tn-border,#cbd5e1);border-radius:999px;padding:.2rem .65rem;background:var(--tn-accent-soft,#dbeafe);color:var(--tn-accent-text,#1d4ed8);font-size:.75rem;font-weight:700}
.tn-incident-report .tn-report-location{border-top:1px solid var(--tn-border,#cbd5e1)}
@media(min-width:1280px){.tn-incident-report .tn-report-columns{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}.tn-incident-report .tn-report-location{border-top:0;border-left:1px solid var(--tn-border,#cbd5e1)}}
</style>
@php
    $rawRole = data_get(auth()->user(), 'role', 'resident');

    if (is_object($rawRole)) {
        $role = strtolower((string) data_get($rawRole, 'value', 'resident'));
    } else {
        $role = strtolower((string) $rawRole);
    }

    if ($role === 'dao') { $role = 'official'; }
    $allowedRoles = ['admin', 'official', 'resident', 'deru'];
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
        in_array($role, ['admin', 'official', 'deru'], true)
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

    $canAssessSeverity = (auth()->user()?->isAdmin() ?? false);
@endphp

<div class="space-y-3">
    {{-- Page Header --}}
    <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm flex items-center gap-3">
        @include('components.module-back-button', ['href' => $indexUrl, 'label' => 'Back to Incidents'])
        <h1 class="text-xl font-bold text-slate-900">Report New Incident</h1>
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
    <form method="POST" action="{{ $storeUrl }}" enctype="multipart/form-data" class="space-y-3 tn-incident-report">
        @csrf
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="grid gap-0 xl:grid-cols-2 tn-report-columns">
                <section class="min-w-0 p-4 sm:p-5 space-y-4">
                    <h2 class="text-base font-bold text-slate-900">Incident Details</h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="min-w-0">
                            <label for="category_id" class="mb-1.5 block text-sm font-semibold text-slate-700">Incident Category</label>
                            <select id="category_id" name="category_id" required class="h-11 w-full rounded-xl border border-slate-300 px-3 text-sm">
                                <option value="">Category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->category_name ?? $category->name ?? 'Category' }}</option>
                                @endforeach
                            </select>
                            @error('category_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        @if ($canAssessSeverity)
                            <div class="min-w-0">
                                <label for="priority" class="mb-1.5 block text-sm font-semibold text-slate-700">Severity</label>
                                <select id="priority" name="priority" class="h-11 w-full rounded-xl border border-slate-300 px-3 text-sm">
                                    <option value="">Pending assessment</option>
                                    @foreach ($severityOptions as $value => $label)
                                        <option value="{{ $value }}" @selected(old('priority') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('priority') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                        @else
                            <div class="min-w-0 text-sm">
                                <p class="font-semibold text-slate-700">Severity assessment</p>
                                <p class="mt-1 text-slate-600">Pending assessment by Admin.</p>
                            </div>
                        @endif
                    </div>
                    @if ($canManageIncidentCategories)
                        <details class="tn-report-reference">
                            <summary>Manage categories</summary>
                            <div class="mt-3 space-y-3">
                                <div class="flex flex-wrap items-end gap-2">
                                    <div class="min-w-0 flex-1">
                                        <label for="quick_incident_category_name" class="block text-xs font-semibold mb-1">Category name</label>
                                        <input id="quick_incident_category_name" type="text" maxlength="100" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    </div>
                                    <button type="button" data-store-url="{{ route($categoryStoreRouteName) }}" onclick="submitQuickIncidentCategoryForm(this)" class="tn-report-small-action">Add Category</button>
                                </div>
                                <div class="flex flex-wrap items-end gap-2">
                                    <div class="min-w-0 flex-1">
                                        <label for="delete_incident_category_id" class="block text-xs font-semibold mb-1">Existing category</label>
                                        <select id="delete_incident_category_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                            <option value="">Category</option>
                                            @foreach ($categories as $category)
                                                <option value="{{ $category->id }}" data-delete-url="{{ route($categoryDeleteRouteName, $category->id) }}">{{ $category->category_name ?? $category->name ?? 'Category' }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="button" onclick="submitQuickDeleteIncidentCategoryForm()" class="tn-report-small-action tn-report-remove">Remove Category</button>
                                </div>
                            </div>
                        </details>
                    @endif
                    <div>
                        <label for="tnIncidentPreset" class="mb-1.5 block text-sm font-semibold text-slate-700">Description</label>
                        <select id="tnIncidentPreset" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm" aria-label="Select incident description">
                            <option value="">Description</option>
                            @foreach((config('website_response_presets.incidents', []) + [
                                'Missing Person' => 'A missing person report has been submitted. Please assess and coordinate appropriate assistance.',
                                'Noise Complaint' => 'A noise complaint has been reported at the marked location. Please assess the situation and take appropriate action.',
                            ]) as $label => $description)
                                <option value="{{ $description }}" @selected(old('incident_description') === $description)>{{ $label }}</option>
                            @endforeach
                            <option value="__custom">Other / custom details</option>
                        </select>
                        <p id="tnIncidentPreview" class="mt-2 text-sm leading-6 text-slate-700" hidden></p>
                        <div id="tnIncidentCustom" class="mt-2">
                            <textarea id="incident_description" name="incident_description" rows="3" maxlength="3000" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('incident_description') }}</textarea>
                        </div>
                        @error('incident_description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="pt-3 border-t border-slate-200">
                        <label for="evidence" class="block text-sm font-semibold text-slate-700">Attachments (optional)</label>
                        <input id="evidence" type="file" name="evidence[]" accept="image/jpeg,image/png,image/webp,application/pdf" multiple data-image-preview="true" class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:px-3 file:py-2">
                        <p class="mt-1 text-xs text-slate-500">Up to 5 files · JPG, PNG, WEBP, PDF · 20 MB each</p>
                        @error('evidence') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        @error('evidence.*') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </section>
                <section class="tn-report-location min-w-0 p-4 sm:p-5 space-y-3">
                    <h2 class="text-base font-bold text-slate-900">Location</h2>
                    <div>
                        <label for="barangay_id" class="mb-1.5 block text-sm font-semibold text-slate-700">Barangay</label>
                        <select id="barangay_id" name="barangay_id" required class="h-11 w-full rounded-xl border border-slate-300 px-3 text-sm">
                            <option value="">Barangay</option>
                            @foreach ($barangays as $barangay)
                                <option value="{{ $barangay->id }}" @selected((string) old('barangay_id') === (string) $barangay->id)>{{ $barangay->barangay_name ?? $barangay->name ?? 'Barangay' }}</option>
                            @endforeach
                        </select>
                        @error('barangay_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    @if (in_array($role, ['admin', 'official', 'deru'], true))
                        <details class="tn-report-reference">
                            <summary>Manage barangays</summary>
                            <div class="mt-3 space-y-3">
                                <div class="flex flex-wrap items-end gap-2">
                                    <div class="min-w-0 flex-1">
                                        <label for="quick_barangay_name" class="block text-xs font-semibold mb-1">Barangay name</label>
                                        <input id="quick_barangay_name" type="text" maxlength="255" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    </div>
                                    <button type="button" onclick="submitQuickBarangayForm()" class="tn-report-small-action">Add Barangay</button>
                                </div>
                                <div class="flex flex-wrap items-end gap-2">
                                    <div class="min-w-0 flex-1">
                                        <label for="delete_barangay_id" class="block text-xs font-semibold mb-1">Existing barangay</label>
                                        <select id="delete_barangay_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                            <option value="">Barangay</option>
                                            @foreach ($barangays as $barangay)
                                                <option value="{{ $barangay->id }}" data-delete-url="{{ route($routePrefix . 'barangays.quick-delete', $barangay->id) }}">{{ $barangay->barangay_name ?? $barangay->name ?? 'Barangay' }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="button" onclick="submitQuickDeleteBarangayForm()" class="tn-report-small-action tn-report-remove">Remove Barangay</button>
                                </div>
                            </div>
                        </details>
                    @endif
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-semibold text-slate-700">Pin Incident Location</p>
                        <button type="button" id="tnIncidentGps" onclick="useIncidentCurrentLocation()" class="tn-report-small-action">Use My Current Location</button>
                        <button type="button" onclick="clearIncidentMapPin()" class="tn-report-small-action">Clear Pin</button>
                    </div>
                    <div id="incidentCreateMap" class="relative isolate w-full overflow-hidden rounded-xl border border-slate-200" style="height:clamp(250px,32vh,340px);z-index:0!important;contain:paint;"></div>
                    <p id="mapSearchStatus" role="status" aria-live="polite" class="text-xs text-slate-600"></p>
                    <input id="latitude" type="hidden" name="latitude" value="{{ old('latitude') }}">
                    <input id="longitude" type="hidden" name="longitude" value="{{ old('longitude') }}">
                    @error('latitude') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    @error('longitude') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    @error('location_address') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </section>
            </div>
            <section class="border-t border-slate-200 p-4 sm:p-5">
                <h2 class="text-sm font-bold text-slate-900 mb-3">Submission Info</h2>
                <div class="grid gap-3 sm:grid-cols-3 text-sm">
                    <div><p class="text-xs font-semibold text-slate-500">Reporter</p><p class="mt-1 font-semibold text-slate-900">{{ auth()->user()->name }}</p></div>
                    <div><p class="text-xs font-semibold text-slate-500">Initial Status</p><span class="tn-report-status mt-1">Reported</span></div>
                    <div><p class="text-xs font-semibold text-slate-500">Date</p><p class="mt-1 font-semibold text-slate-900">{{ now()->format('F d, Y') }}</p></div>
                </div>
                <div class="mt-4 flex flex-wrap justify-end gap-2">
                    <a href="{{ $indexUrl }}" class="tn-report-small-action">Cancel</a>
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white">Submit Incident Report</button>
                </div>
            </section>
        </div>
        <script>
            (() => {
                const category = document.getElementById('category_id');
                const select = document.getElementById('tnIncidentPreset');
                const field = document.getElementById('incident_description');
                const custom = document.getElementById('tnIncidentCustom');
                const preview = document.getElementById('tnIncidentPreview');
                if (!category || !select || !field || !custom || !preview || category.form !== field.form) return;
                const norm = value => String(value || '').trim().toLowerCase().replace(/\s+/g, ' ');
                const aliases = {
                    'traffic accident':'Road accident', 'vehicular accident':'Road accident', 'vehicle accident':'Road accident', 'motorcycle accident':'Road accident', 'road traffic accident':'Road accident',
                    'fire':'Fire / smoke', 'fire incident':'Fire / smoke', 'smoke':'Fire / smoke', 'flood':'Flooding',
                    'typhoon':'Severe weather damage', 'storm damage':'Severe weather damage', 'earthquake':'Earthquake damage',
                    'landslide':'Landslide / obstruction', 'road obstruction':'Landslide / obstruction',
                    'medical emergency':'Medical assistance', 'medical incident':'Medical assistance',
                    'disturbance':'Public disturbance', 'public disorder':'Public disturbance',
                    'utility hazard':'Infrastructure hazard', 'infrastructure damage':'Infrastructure hazard',
                    'community concern':'Community safety concern', 'missing persons':'Missing Person', 'noise disturbance':'Noise Complaint'
                };
                const presets = () => [...select.options].filter(o => o.value && o.value !== '__custom');
                const byValue = value => presets().find(o => o.value === value);
                let lastGenerated = null;
                function suggestion() {
                    if (!category.value) return null;
                    const label = category.selectedOptions[0]?.textContent.trim();
                    if (!label) return null;
                    const key = norm(label);
                    const target = norm(Object.hasOwn(aliases,key) ? aliases[key] : label);
                    const match = presets().find(o => norm(o.textContent) === target);
                    return match ? {choice:match.value, value:match.value} : {
                        choice:'__custom', value:`A report regarding ${label.slice(0,100)} has been submitted. Please assess the situation and coordinate appropriate assistance.`
                    };
                }
                function render(choice) {
                    select.value = choice;
                    custom.hidden = choice !== '__custom';
                    field.required = !custom.hidden;
                    preview.hidden = !choice || choice === '__custom';
                    preview.textContent = preview.hidden ? '' : field.value;
                }
                function notify() {
                    field.dispatchEvent(new Event('input', {bubbles:true}));
                    field.dispatchEvent(new Event('change', {bubbles:true}));
                }
                function fill(notifyDraft) {
                    const next = suggestion();
                    field.value = next?.value || '';
                    lastGenerated = next?.value || null;
                    render(next?.choice || '');
                    if (notifyDraft) notify();
                }
                function sync() {
                    const saved = field.value;
                    if (!saved) { fill(false); return; }
                    const match = byValue(saved);
                    const generated = suggestion();
                    lastGenerated = generated?.value === saved ? saved : null;
                    render(match ? match.value : '__custom');
                }
                select.required = true;
                category.addEventListener('change', () => {
                    // Preserve manually written details; only replace an empty or automatic description.
                    if (field.value && field.value !== lastGenerated && !byValue(field.value)) { render('__custom'); return; }
                    fill(true);
                });
                select.addEventListener('change', () => {
                    const choice = select.value;
                    if (choice !== '__custom') { field.value = choice; lastGenerated = choice || null; }
                    else { lastGenerated = null; }
                    render(choice);
                    notify();
                    if (choice === '__custom') field.focus();
                });
                field.addEventListener('input', () => { if (field.value !== lastGenerated) lastGenerated = null; });
                field.form.addEventListener('tn:draft-restored', sync);
                sync();
            })();
        </script>
    </form>
    @if (in_array($role, ['admin', 'official', 'deru'], true))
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

@include('components.current-location-script')
<script>
    const incidentCreateMapCenter = [11.3945, 122.6858];

    const incidentCreateMap = L.map('incidentCreateMap', {
        zoomControl: true,
        scrollWheelZoom: true,
    }).setView(incidentCreateMapCenter, 14);

    const tnStreetLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(incidentCreateMap);
    const tnSatelliteLayer = L.tileLayer('https://services.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        maxNativeZoom: 18,
        attribution: 'Imagery &copy; Esri, Vantor, Earthstar Geographics and the GIS User Community'
    });
    L.control.layers({'Street map': tnStreetLayer, 'Satellite': tnSatelliteLayer}, {}, {position: 'topright', collapsed: false}).addTo(incidentCreateMap);
    @include('components.dao-boundary-overlay', ['tnBoundaryMap' => 'incidentCreateMap'])

    let incidentCreateMarker = null;
    let tnIncidentGpsSequence = 0;
    let tnIncidentGpsPin = false;
    async function useIncidentCurrentLocation() {
        const button = document.getElementById('tnIncidentGps');
        if (!button || button.disabled) return;
        const sequence = ++tnIncidentGpsSequence;
        const current = () => sequence === tnIncidentGpsSequence;
        button.disabled = true;
        mapSearchStatus.textContent = 'Finding your current location…';
        try {
            let accuracy = 0;
            let accepted = false;
            const match = await window.tnCurrentLocation(button.closest('form'), (lat, lng, meters) => {
                if (!current()) return false;
                accuracy = Math.ceil(meters);
                if (meters > 1000) {
                    incidentCreateMap.setView([lat,lng], 12);
                    mapSearchStatus.textContent = 'Device location is approximate (±' + accuracy + ' m). Tap the actual incident location on the map.';
                    return false;
                }
                if (meters > 75 && !window.confirm('Device location is approximate (±' + accuracy + ' m). Use this pin only if it matches the incident location. Continue?')) {
                    mapSearchStatus.textContent = 'Location not changed. Pin the actual incident location or retry.';
                    return false;
                }
                if (!current()) return false;
                accepted = true;
                tnIncidentGpsPin = true;
                ++tnBarangayCenterSequence;
                tnBarangayCenterRequest?.abort();
                placeIncidentMapPin(lat, lng, meters > 75 ? 'Approximate device location (±' + accuracy + ' m)' : 'Current device location');
                incidentCreateMap.setView([lat,lng],meters > 75 ? 15 : 17);
                mapSearchStatus.textContent = 'Current location pinned. Finding barangay…';
                return true;
            });
            if (!current() || !accepted) return;
            const prefix = accuracy > 75 ? 'Approximate location pinned (±' + accuracy + ' m). Verify the pin. ' : 'Current location pinned. ';
            const select = document.getElementById('barangay_id');
            if (match && [...select.options].some(option => option.value === String(match.id))) {
                select.value = String(match.id);
                select.dispatchEvent(new Event('change',{bubbles:true}));
                mapSearchStatus.textContent = prefix + 'Review suggested barangay: ' + match.name + '.';
            } else {
                mapSearchStatus.textContent = prefix + 'Select or verify the barangay manually.';
            }
        } catch (error) { if (current()) mapSearchStatus.textContent = error.message || 'Location unavailable. Pin manually.'; }
        finally { button.disabled = false; }
    }

    const latitudeInput = document.getElementById('latitude');
    const longitudeInput = document.getElementById('longitude');
    const mapSearchStatus = document.getElementById('mapSearchStatus');

    latitudeInput.form?.addEventListener('submit', event => {
        if (latitudeInput.value && longitudeInput.value) return;
        event.preventDefault();
        mapSearchStatus.textContent = 'Pin the incident location before submitting.';
        document.getElementById('incidentCreateMap')?.scrollIntoView({block:'center',behavior:'smooth'});
    }, true);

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
        ++tnIncidentGpsSequence;
        tnIncidentGpsPin = false;
        latitudeInput.value = '';
        longitudeInput.value = '';

        if (incidentCreateMarker) {
            incidentCreateMap.removeLayer(incidentCreateMarker);
            incidentCreateMarker = null;
        }

        latitudeInput.dispatchEvent(new Event('input', { bubbles: true }));
        mapSearchStatus.textContent = '';
        mapSearchStatus.className = 'mt-2 text-xs text-slate-500';
    }

    incidentCreateMap.on('click', function (event) {
        ++tnIncidentGpsSequence;
        tnIncidentGpsPin = false;
        const latitude = event.latlng.lat;
        const longitude = event.latlng.lng;

        placeIncidentMapPin(latitude, longitude);
        mapSearchStatus.textContent = 'Location pinned.';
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
    const select = document.getElementById('delete_barangay_id');
    const form = document.getElementById('quickRemoveBarangayForm');
    const deleteUrl = select?.selectedOptions[0]?.dataset.deleteUrl;
    if (!deleteUrl || !form) return;
    if (!window.confirm('Remove this barangay? Linked records remain protected by the server.')) return;
    form.action = deleteUrl;
    form.requestSubmit();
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


        if (!window.confirm('Remove this category from future selection? Existing incident records are retained.')) return;
        createIncidentReferenceForm(
            deleteUrl,
            'DELETE'
        );
    }

    let tnBarangayCenterSequence = 0;
    let tnBarangayCenterRequest = null;
    async function centerIncidentMapOnSelectedBarangay() {
        const select = document.getElementById('barangay_id');
        if (!select) return;
        const sequence = ++tnBarangayCenterSequence;
        tnBarangayCenterRequest?.abort();
        ++tnIncidentGpsSequence;
        if (tnIncidentGpsPin) { mapSearchStatus.textContent = 'Current location pinned. Verify the selected barangay.'; return; }
        clearIncidentMapPin();
        const name = select.selectedOptions[0]?.textContent.trim();
        if (!select.value || !name) return;
        const selectedId = select.value;
        const controller = new AbortController();
        tnBarangayCenterRequest = controller;
        const current = () => sequence === tnBarangayCenterSequence && select.value === selectedId;
        try {
            const query = encodeURIComponent(name + ', Dao, Capiz, Philippines');
            const response = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${query}`, {
                headers: {Accept:'application/json'}, signal:controller.signal
            });
            if (!response.ok) throw new Error('Map lookup unavailable');
            const results = await response.json();
            if (!current() || latitudeInput.value || longitudeInput.value) return;
            const latitude = Number(results[0]?.lat), longitude = Number(results[0]?.lon);
            if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) {
                mapSearchStatus.textContent = 'Barangay center unavailable. Pin the location manually.';
                return;
            }
            incidentCreateMap.setView([latitude, longitude], 15);
            mapSearchStatus.textContent = '';
        } catch (error) {
            if (error.name !== 'AbortError' && current() && !latitudeInput.value && !longitudeInput.value) {
                mapSearchStatus.textContent = 'Map lookup unavailable. Pin the location manually.';
            }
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
