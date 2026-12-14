@include('distress-signal.status-history-styles')
    <div class="flex flex-col gap-6">

        <div>
            <p class="text-xs font-black uppercase tracking-[0.18em] text-red-700">
                Emergency Response
            </p>

            <div class="tn-module-title-row">
    @php
        $returnRoute = match (true) {
            $registeredUser?->isActive() && $registeredUser?->isAdmin() => 'admin.mobile-sos.index',
            $registeredUser?->isActive() && $registeredUser?->isDeru() => 'deru.mobile-sos.index',
            $registeredUser?->isActive() && $registeredUser?->isOfficial() => 'official.mobile-sos.index',
            $registeredUser?->isActive() && $registeredUser?->isResident() => 'resident.mobile-sos.index',
            auth()->check() => 'dashboard',
            default => 'login',
        };
        $returnLabel = match ($returnRoute) {
            'admin.mobile-sos.index', 'official.mobile-sos.index', 'resident.mobile-sos.index', 'deru.mobile-sos.index' => 'Back to Distress Signal',
            'dashboard' => 'Back to Dashboard',
            default => 'Back to Login',
        };
    @endphp
    @include('components.module-back-button', ['href' => route($returnRoute), 'label' => $returnLabel])
    <h1 class="mt-2 text-2xl font-black text-slate-950">
                {{ $receipt ? 'Distress Signal Details' : 'Send a Distress Signal' }}
            </h1>
</div>

        </div>

        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if ($receipt)
            <div class="rounded-xl border border-slate-300 p-4 text-sm" id="distressReceipt" data-url="{{ route('distress-signal.create', ['receipt_status' => 1, 'receipt_id' => $receipt->id]) }}">
                <strong title="{{ $receipt->alert_code }}">SOS-{{ $receipt->id }}</strong> · <span id="distressReceiptStatus">{{ ucfirst($receipt->status) }}</span>
                <p class="mt-1" id="distressReceiptHelp">{{ $receipt->status === 'active' ? 'Recorded — awaiting responder acknowledgment.' : ($receipt->status === 'acknowledged' ? 'Acknowledged by a responder.' : 'Marked resolved by a responder.') }}</p>
                <a class="underline" href="{{ route('distress-signal.create', ['receipt'=>1, 'receipt_id'=>$receipt->id]) }}">Refresh status</a>
                <div class="mt-4 grid gap-4 lg:grid-cols-2">
                    <section class="min-w-0 border-t border-slate-200 pt-4" aria-label="Location">
                        <h2 class="text-base font-bold text-slate-900">Location</h2>
                @if ($emergencyAddress && ($receipt->latitude === null || $receipt->longitude === null || !str_starts_with($emergencyAddress, 'Reporter-provided: ')))
                    <p class="mt-4 font-semibold">{{ str_replace('Reporter-provided: ', '', $emergencyAddress) }}</p>
                    @if (str_starts_with($emergencyAddress, 'Near '))<p class="text-xs"><a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap contributors</a></p>@endif
                @elseif ($receipt->latitude !== null && $receipt->longitude !== null)
                    <p class="mt-4 text-sm">Use the recorded pin.</p>
                @endif
                @if ($receipt->latitude !== null && $receipt->longitude !== null)
                    @include('distress-signal.location-confirmation', ['locationAlert'=>$receipt])
                    @include('distress-signal.location-viewer', ['viewerId' => 'saved-distress-location', 'viewerLatitude' => $receipt->latitude, 'viewerLongitude' => $receipt->longitude, 'viewerAccuracy' => $receipt->accuracy_meters, 'viewerLabel' => '', 'viewerCompact' => true, 'viewerAutoLoad' => true, 'viewerWatchResponder' => (($receipt->source === 'website' && $receipt->installation_id === 'website-user-'.(int) $receipt->user_id) || ($receipt->source === 'mobile' && $receipt->device_id !== null)) && $registeredUser && $registeredUser->isActive() && (int) $receipt->user_id === (int) $registeredUser->id && in_array($receipt->status, ['active', 'acknowledged'], true) && ($registeredUser->isResident() || $registeredUser->isAdmin() || $registeredUser->isOfficial() || $registeredUser->isDeru()), 'viewerShareReporter' => (($receipt->source === 'website' && $receipt->installation_id === 'website-user-'.(int) $receipt->user_id) || ($receipt->source === 'mobile' && $receipt->device_id !== null)) && $registeredUser && $registeredUser->isActive() && (int) $receipt->user_id === (int) $registeredUser->id && in_array($receipt->status, ['active', 'acknowledged'], true) && $registeredUser->isResident(), 'viewerLiveAlertId' => $receipt->id])
                @elseif ($registeredUser && $receipt->status !== 'resolved')
                    <p class="mt-4 text-sm">No SOS pin was recorded. Live map navigation is unavailable for this report.</p>
                @endif
                    </section>
                <section class="min-w-0 border-t border-slate-200 pt-4" aria-label="Status history">
                    <h2 class="text-base font-bold text-slate-900">Status History</h2>
                    <div id="distressReceiptHistory" aria-live="polite">
                        @include('distress-signal.status-history', ['alert' => $receipt])
                    </div>
                </section>
                </div>
            </div>
        @else
            @if (!$registeredUser && $latestReceipt)
                <a href="{{ route('distress-signal.create', ['receipt'=>1, 'receipt_id'=>$latestReceipt->id]) }}" class="self-start text-sm font-semibold text-blue-700 underline">View latest SOS status</a>
            @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-black">
                    {{ $errors->has('type_label') || $errors->has('type_key') || $errors->has('type_action') ? 'Emergency type could not be updated.' : 'The distress signal was not sent.' }}
                </p>

                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($registeredUser?->isActive() && $registeredUser?->isAdmin() && $emergencyTypesReady)
            <form id="sosTypeAddForm" data-tn-no-draft method="POST" action="{{ route('admin.mobile-sos.emergency-types') }}">@csrf</form>
            <form id="sosTypeRemoveForm" data-tn-no-draft method="POST" action="{{ route('admin.mobile-sos.emergency-types') }}">@csrf</form>
        @endif
        <form
            id="websiteDistressSignalForm"
            data-tn-no-draft
            method="POST"
            action="{{ route('distress-signal.store') }}"
            class="grid gap-5"
        >
            @csrf
            <input type="hidden" name="submission_token" value="{{ $submissionToken }}">

            @if ($registeredUser)
                <div class="grid gap-2">
                    <label
                        for="registered_reporter_name"
                        class="text-sm font-bold text-slate-800"
                    >
                        Reporter full name
                    </label>

                    <input
                        id="registered_reporter_name"
                        type="text"
                        value="{{ $registeredUser->name }}"
                        readonly
                        class="w-full rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm font-semibold text-slate-900 shadow-sm"
                    >
                </div>
            @else
                <div class="grid gap-2">
                    <label
                        for="reporter_name"
                        class="text-sm font-bold text-slate-800"
                    >
                        Reporter full name
                    </label>

                    <input
                        id="reporter_name"
                        name="reporter_name"
                        type="text"
                        value="{{ old('reporter_name') }}"
                        required
                        maxlength="255"
                        autocomplete="name"

                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-100"
                    >

                    <p class="text-xs leading-5 text-slate-500">
                        Unregistered reporters must provide a complete name with at least a first name and last name.
                    </p>
                </div>
            @endif

            <div class="grid gap-2">
                <label
                    for="contact_number"
                    class="text-sm font-bold text-slate-800"
                >
                    Mobile number
                </label>

                <input
                    id="contact_number"
                    name="contact_number"
                    type="tel"
                    value="{{ $storedPhone ?? old('contact_number') }}"
                    @if ($storedPhone) readonly @endif
                    @if ($registeredUser && !$storedPhone) placeholder="Not available — optional" @endif
                    @if (!$registeredUser) required @endif
                    inputmode="tel"
                    autocomplete="tel"
                    maxlength="13"

                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-100"
                >
            </div>

            <div class="grid gap-2">
                <label for="emergency_type" class="text-sm font-bold text-slate-800">Emergency type</label>
                <select id="emergency_type" name="emergency_type" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900">
                    <option value="">Select emergency</option>
                    @foreach ($emergencyTypes as $key => $label)
                        <option value="{{ $key }}" @selected(old('emergency_type') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @if ($registeredUser?->isActive() && $registeredUser?->isAdmin())
                    <details class="rounded-xl border border-slate-300 p-3" @if($errors->has('type_label') || $errors->has('type_key')) open @endif>
                        <summary class="cursor-pointer text-sm font-semibold">Manage emergency types</summary>
                        @if ($emergencyTypesReady)
                            <div class="mt-3 grid gap-3 md:grid-cols-2">
                                <div class="flex items-end gap-2">
                                    <label class="min-w-0 flex-1 text-sm font-semibold" for="sos_type_label">New emergency type
                                        <input id="sos_type_label" form="sosTypeAddForm" name="type_label" value="{{ old('type_label') }}" maxlength="100" required class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2">
                                    </label>
                                    <button form="sosTypeAddForm" name="type_action" value="add" type="submit" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-bold" title="Add emergency type">Add</button>
                                </div>
                                <div class="flex items-end gap-2">
                                    <label class="min-w-0 flex-1 text-sm font-semibold" for="sos_type_key">Remove emergency type
                                        <select id="sos_type_key" form="sosTypeRemoveForm" name="type_key" required class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2">
                                            <option value="">Select emergency</option>
                                            @foreach ($emergencyTypes as $key => $label)
                                                <option value="{{ $key }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <button form="sosTypeRemoveForm" name="type_action" value="remove" type="submit" aria-label="Remove emergency type" title="Remove emergency type" class="tn-action-icon tn-action-icon-delete inline-flex h-10 w-10 items-center justify-center rounded-xl border"><svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/></svg></button>
                                </div>
                            </div>
                        @else
                            <p class="mt-2 text-sm text-slate-600">Emergency type management requires the existing database upgrade.</p>
                        @endif
                    </details>
                @endif
            </div>
            <div class="grid gap-2">
                <label
                    for="emergency_details"
                    class="text-sm font-bold text-slate-800"
                >
                    Additional details (optional)
                </label>

                <textarea
                    id="emergency_details"
                    name="emergency_details"
                    rows="2"
                    placeholder="Actual emergency address, nearby landmark or additional details"
                    maxlength="1000"

                    class="w-full resize-y rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-100"
                >{{ old('emergency_details') }}</textarea>
            </div>

            <div class="grid gap-2" data-sos-location-compact>
                <p id="distressLocationStatus" data-location-state="pending" role="status" aria-live="polite" class="text-xs text-slate-600">Finding device location…</p>
                <details id="distressPinEditor" class="rounded-xl border border-slate-300 p-3">
                    <summary class="cursor-pointer text-sm font-semibold">Confirm or correct emergency location</summary>
                    <div class="mt-3 grid gap-2">
                        <label for="reported_location_address" class="text-sm font-semibold">Actual emergency address or landmark (optional)</label>
                        <input id="reported_location_address" name="reported_location_address" maxlength="300" value="{{ old('reported_location_address') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2" placeholder="Road, barangay or nearby landmark">
                        <details id="sosCoordinateTools" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <summary class="cursor-pointer font-semibold">Use coordinates from a nearby phone</summary>
                            <div class="mt-2 grid gap-2">
                                <p>At the emergency location, open this Distress Signal page in the phone’s browser. Allow precise location and expand this section on the phone. You do not need to send a second report.</p>
                                <p id="sosDevicePoint" class="font-semibold">Waiting for a fresh estimate within 100 m.</p>
                                <label for="sosCoordinatePair">On the computer, enter the phone’s latitude, then longitude.</label>
                                <input id="sosCoordinatePair" type="text" maxlength="56" autocomplete="off" spellcheck="false" placeholder="Latitude, longitude" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                <p class="text-xs">Preview shares tile requests with the map provider. Check the location before choosing it. Keep these coordinates private.</p>
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" id="sosPreviewPoint" class="rounded-lg border border-slate-300 px-3 py-2 font-semibold">Preview on map</button>
                                    <button type="button" id="sosCancelPoint" hidden class="rounded-lg border border-slate-300 px-3 py-2">Cancel preview</button>
                                </div>
                                <p id="sosPointHint" role="status" class="text-xs"></p>
                            </div>
                        </details>
                        <p class="text-xs">Choose Map or Satellite. Zoom in and click the emergency location to set the red pin. A blue circle alone is an estimate and will not be sent. Map providers receive map requests.</p>
                        @include('distress-signal.location-viewer', ['viewerId'=>'correct-distress-location','viewerLatitude'=>11.4,'viewerLongitude'=>122.7,'viewerAccuracy'=>null,'viewerLabel'=>'','viewerCompact'=>true,'viewerEditable'=>true,'viewerPlaceholder'=>true])
                        <button type="button" id="sosConfirmPoint" hidden class="justify-self-start rounded-lg border border-blue-600 px-3 py-2 text-sm font-bold">Use the blue point as my emergency pin</button>
                        <button id="useDeviceSOSLocation" type="button" class="justify-self-start rounded-lg border border-slate-300 px-3 py-2 text-sm">Retry device location</button>
                    </div>
                </details>
            </div>
                <input
                    id="distressLatitude"
                    name="latitude"
                    type="hidden"
                    value=""
                >

                <input
                    id="distressLongitude"
                    name="longitude"
                    type="hidden"
                    value=""
                >

                <input
                    id="distressAccuracy"
                    name="accuracy_meters"
                    type="hidden"
                    value=""
                >
                <input id="distressLocationSource" name="location_source" type="hidden" value="">
                <input id="distressLocationEpoch" name="location_captured_epoch" type="hidden" value="">

            <button
                id="sendDistressSignalButton"
                type="submit"
                class="inline-flex w-full items-center justify-center rounded-xl bg-red-600 px-5 py-3.5 text-sm font-black text-white shadow-sm hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-60"
            >
                Send Distress Signal
            </button>
        </form>
        @endif


    </div>

    <script>
    (() => {
        const form = document.getElementById('websiteDistressSignalForm');
        if (form) {
        const status = document.getElementById('distressLocationStatus');
        const lat = document.getElementById('distressLatitude');
        const lng = document.getElementById('distressLongitude');
        const accuracy = document.getElementById('distressAccuracy');
        const send = document.getElementById('sendDistressSignalButton');
        const source = document.getElementById('distressLocationSource');
        const epoch = document.getElementById('distressLocationEpoch');
        // Only a fresh, sufficiently precise estimate is eligible for automatic submission.
        const maxAge = 30000, autoRadius = 100, previewRadius = 500;
        let sending = false, lastFix = null, manual = false, preview = null;
        const editor = document.getElementById('correct-distress-location');
        const panel = document.getElementById('distressPinEditor');
        // Local handoff only. The input has no name and cannot post unconfirmed coordinates.
        const pair = document.getElementById('sosCoordinatePair');
        const tools = document.getElementById('sosCoordinateTools');
        const devicePoint = document.getElementById('sosDevicePoint');
        const hint = document.getElementById('sosPointHint');
        const cancelPoint = document.getElementById('sosCancelPoint');
        const waiting = 'No fresh device estimate within 100 m on this device.';
        const confirmPoint = document.getElementById('sosConfirmPoint');
        let inspecting = null;
        confirmPoint.addEventListener('click', () => {
            if (!inspecting || sending) return;
            editor.dispatchEvent(new CustomEvent('tn:sos-pin-selected', {
                detail: {lat: inspecting.latitude, lon: inspecting.longitude}
            }));
        });
        function describeDevice() {
            if (!tools.open) { devicePoint.textContent = ''; return; }
            const fix = lastFix?.coords;
            devicePoint.textContent = fix && fix.accuracy <= autoRadius && Date.now() - lastFix.timestamp <= maxAge
                ? 'This device · ' + fix.latitude.toFixed(5) + ', ' + fix.longitude.toFixed(5) + ' (±' + Math.ceil(fix.accuracy) + ' m)'
                : waiting;
        }
        tools.addEventListener('toggle', describeDevice);
        function closePreview() {
            inspecting = null;
            hint.textContent = '';
            cancelPoint.hidden = confirmPoint.hidden = true;
        }
        function discardPreview() {
            if (!inspecting) return;
            closePreview();
            updateEditor();
        }
        pair.addEventListener('input', discardPreview);
        cancelPoint.addEventListener('click', discardPreview);
        pair.addEventListener('keydown', event => {
            if (event.key === 'Enter') { event.preventDefault(); previewPoint(); }
        });
        function previewPoint() {
            if (sending) return;
            discardPreview();
            const parts = pair.value.trim().split(/\s*,\s*|\s+/);
            const [latitude, longitude] = parts.map(Number);
            if (parts.length !== 2 || !parts.every(v => /^[+-]?\d{1,3}\.\d{4,12}$/.test(v)) ||
                Math.abs(latitude) > 90 || Math.abs(longitude) > 180 || (!latitude && !longitude)) {
                hint.textContent = 'Enter two decimal coordinates with at least four decimal places, latitude first.';
                return;
            }
            // Preview locally. Only confirmation or a map click can replace a pin.
            inspecting = {latitude, longitude};
            cancelPoint.hidden = confirmPoint.hidden = false;
            hint.textContent = 'Preview only. Confirm the blue point below or click the correct location. Sending during preview omits the pin.';
            updateEditor();
            editor.querySelector('[data-sos-mode="map"]').click();
        }
        document.getElementById('sosPreviewPoint').addEventListener('click', previewPoint);
        function updateEditor() {
            if (!editor) return;
            describeDevice();
            const hasFix = lat.value !== '' && lng.value !== '';
            if (inspecting) {
                editor.dataset.latitude = String(inspecting.latitude);
                editor.dataset.longitude = String(inspecting.longitude);
                editor.dataset.accuracy = '';
                editor.dataset.placeholder = 'true';
                editor.dataset.coordinatePreview = 'true';
                if (panel.open) editor.dispatchEvent(new Event('tn:sos-location'));
                return;
            }
            editor.dataset.coordinatePreview = 'false';
            editor.dataset.latitude = hasFix ? lat.value : String(preview?.latitude ?? 11.4);
            editor.dataset.longitude = hasFix ? lng.value : String(preview?.longitude ?? 122.7);
            editor.dataset.accuracy = hasFix ? accuracy.value : String(preview?.accuracy ?? '');
            editor.dataset.placeholder = String(!hasFix);
            if (panel.open) editor.dispatchEvent(new Event('tn:sos-location'));
        }
        panel.addEventListener('toggle', () => { if (panel.open) updateEditor(); });
        editor.addEventListener('tn:sos-pin-selected', event => {
            if (sending) return;
            const point = event.detail;
            if (!Number.isFinite(point.lat) || !Number.isFinite(point.lon) || Math.abs(point.lat)>90 || Math.abs(point.lon)>180) return;
            closePreview();
            pair.value = '';
            stopSampling(); manual = true; lastFix = preview = null;
            lat.value = String(point.lat); lng.value = String(point.lon);
            accuracy.value = epoch.value = ''; source.value = 'manual';
            status.textContent = 'Emergency location selected on map.';
            status.dataset.locationState = 'confirmed';
            updateEditor();
        });
        document.getElementById('useDeviceSOSLocation').addEventListener('click', () => {
            if (sending) return;
            closePreview();
            manual = false;
            lastFix = null;
            clearLocation('Finding device location…');
            locate();
        });
        function clearLocation(message, area = null) {
            if (manual) return;
            preview = area;
            lat.value = lng.value = accuracy.value = source.value = epoch.value = '';
            status.textContent = message; status.dataset.locationState = 'pending'; updateEditor();
        }
        function requestPin(message, area = null) {
            const prompt = status.dataset.locationState !== 'needs-pin';
            clearLocation(message + ' Add a landmark or set a pin below. You can send without a pin.', area);
            status.dataset.locationState = 'needs-pin';
            // Opening the controls does not load any tiles until Map or Satellite is selected.
            if (prompt) panel.open = true;
        }
        // Only sample while the SOS form is visible. Never delay sending.
        let generation = 0, watch = null, deadline, retry, refresh, extraSample;
        function stopSampling() {
            generation++;
            clearTimeout(deadline);
            clearTimeout(retry);
            clearTimeout(extraSample); extraSample = null;
            clearTimeout(refresh);
            if (watch !== null) navigator.geolocation.clearWatch(watch);
            watch = null;
        }
        function displayFix(position) {
            const now = Date.now();
            const age = now - position.timestamp;
            const {latitude, longitude, accuracy: meters} = position.coords;
            if (manual || sending || !Number.isFinite(age) || age > maxAge || age < -60000 ||
                !Number.isFinite(latitude) || !Number.isFinite(longitude) ||
                Math.abs(latitude) > 90 || Math.abs(longitude) > 180 ||
                !Number.isFinite(meters) || meters <= 0 || meters > 999999.99) return false;
            if (lastFix && lastFix !== position && now - lastFix.timestamp <= maxAge) {
                const renewing = now - lastFix.timestamp >= 20000 && age < 10000 && meters <= autoRadius;
                if ((!renewing && meters > lastFix.coords.accuracy) ||
                    (meters === lastFix.coords.accuracy && position.timestamp < lastFix.timestamp)) return false;
            }
            lastFix = position;
            const radius = meters >= 1000 ? '±' + (meters / 1000).toFixed(1) + ' km' : '±' + Math.ceil(meters) + ' m';
            if (meters > autoRadius) {
                // Preview an area only. Never copy the estimate into the submission fields.
                if (meters <= previewRadius) {
                    requestPin('Estimated area ' + radius + '. No automatic pin.', position.coords);
                } else {
                    requestPin('Device estimate too broad (' + radius + '). Check precise location permission or use a nearby phone.');
                }
                return true;
            }
            preview = null;
            lat.value = String(latitude); lng.value = String(longitude);
            accuracy.value = String(meters);
            source.value = 'current';
            epoch.value = String(Math.floor(position.timestamp / 1000));
            status.textContent = 'Device estimate · ' + radius +
                (meters > 30 ? ' · Check or correct the pin below.' : ' · Correct the pin if needed.');
            status.dataset.locationState = meters > 30 ? 'approximate' : 'current';
            updateEditor();
            return true;
        }
        function locate() {
            if (manual || sending || !form.isConnected || document.hidden) return;
            stopSampling();
            const run = generation;
            const geo = navigator.geolocation;
            const unavailable = 'Device location unavailable.';
            if (!lastFix || !displayFix(lastFix)) {
                lastFix = null;
                clearLocation('Finding device location…');
            }
            if (!geo || !window.isSecureContext) {
                lastFix = null; requestPin(unavailable);
                return;
            }
            function finish(denied = false) {
                if (run !== generation) return;
                stopSampling();
                if (denied || !lastFix || !displayFix(lastFix)) {
                    lastFix = null;
                    requestPin(denied ? 'Location access denied.' : unavailable);
                    return;
                }
                // Leave the editor stable while the reporter pans to correct a coarse estimate.
                if (lastFix.coords.accuracy <= autoRadius) {
                    refresh = setTimeout(locate, Math.max(1000, maxAge - 8000 - (Date.now() - lastFix.timestamp)));
                }
            }
            function accept(position) {
                if (run !== generation || document.hidden || !form.isConnected || !displayFix(position)) return;
                if ((extraSample && position.coords.accuracy <= autoRadius) ||
                    (position.coords.accuracy <= 20 && Date.now() - position.timestamp <= 10000)) finish();
            }
            function failed(error) {
                if (error.code === 1) finish(true);
            }
            // While refreshing, expire a previous pin even if the location provider stops answering.
            if (lastFix && lastFix.coords.accuracy <= autoRadius) {
                const previous = lastFix;
                refresh = setTimeout(() => {
                    if (run !== generation || lastFix !== previous) return;
                    lastFix = null;
                    requestPin('The last estimate expired.');
                }, Math.max(0, maxAge + 1 - (Date.now() - previous.timestamp)));
            }
            const options = {enableHighAccuracy: true, maximumAge: 0, timeout: 7000};
            // Give desktops one longer chance to replace a network estimate.
            // Only while this form is visible, never on the submit path.
            deadline = setTimeout(() => {
                if (run !== generation) return;
                if (!lastFix || lastFix.coords.accuracy <= autoRadius || document.hidden || !form.isConnected) {
                    finish();
                    return;
                }
                deadline = setTimeout(() => finish(), 29500);
                extraSample = setTimeout(() => {
                    if (run !== generation || document.hidden || !form.isConnected) return;
                    try { geo.getCurrentPosition(accept, failed, options); } catch { finish(); }
                }, 16500);
            }, 16000);
            try {
                if (typeof geo.watchPosition === 'function') watch = geo.watchPosition(accept, failed, options);
                else geo.getCurrentPosition(accept, failed, options);
                // Stationary desktops may not emit another watch event.
                retry = setTimeout(() => {
                    if (run !== generation) return;
                    try { geo.getCurrentPosition(accept, failed, options); } catch { finish(); }
                }, 6500);
            } catch { finish(); }
        }
        locate();
        document.addEventListener('visibilitychange', () => document.hidden ? stopSampling() : locate());
        window.addEventListener('pagehide', stopSampling);
        form.addEventListener('submit', event => {
            if (sending) { event.preventDefault(); return; }
            // Never wait for the device, submit a preview, or reuse a stale fix.
            if (inspecting) {
                lat.value = lng.value = accuracy.value = source.value = epoch.value = '';
            } else if (!manual && (!lastFix || !displayFix(lastFix))) clearLocation('Device location unavailable.');
            stopSampling(); sending = true; send.disabled = true; send.textContent = 'Sending…';
        });
        window.addEventListener('pageshow', event => {
            // A restored, previously submitted form must not resend an old token as a new SOS.
            if (event.persisted && sending) { window.location.reload(); return; }
            if (event.persisted) { locate(); send.disabled = false; send.textContent = 'Send Distress Signal'; }
        });
        }
        const receipt = document.getElementById('distressReceipt');
        if (!receipt) return;
        const state = document.getElementById('distressReceiptStatus');
        const help = document.getElementById('distressReceiptHelp');
        const history = document.getElementById('distressReceiptHistory');
        let lastHistory = null;
        let stopped = false;
        async function poll() {
            if (stopped || !receipt.isConnected) return;
            try {
                if (document.visibilityState === 'visible') {
                    const response = await fetch(receipt.dataset.url, {headers: {'Accept':'application/json'}, cache:'no-store', signal: AbortSignal.timeout(7000)});
                    if (!response.ok) throw new Error('Status unavailable');
                    const result = await response.json();
                    if (!result.status) { help.textContent = 'Receipt unavailable.'; history.replaceChildren(); return; }
                    if (typeof result.history_html === 'string' && result.history_html !== lastHistory) {
                        // Same-origin Blade fragment; all recorded user values are escaped server-side.
                        const previousScroll = history.querySelector('.tn-sos-history-list')?.scrollTop || 0;
                        history.innerHTML = result.history_html; lastHistory = result.history_html;
                        const updatedList = history.querySelector('.tn-sos-history-list');
                        if (updatedList) updatedList.scrollTop = previousScroll;
                    }
                    state.textContent = result.status.charAt(0).toUpperCase()+result.status.slice(1);
                    help.textContent = {active:'Recorded — awaiting responder acknowledgment.', acknowledged:'Acknowledged by a responder.', resolved:'Marked resolved by a responder.'}[result.status] || 'Status updated.';
                    if (result.status === 'resolved') return;
                }
            } catch (_) { help.textContent = 'Status connection interrupted. Refresh status.'; }
            if (!stopped) setTimeout(poll, 5000);
        }
        poll(); window.addEventListener('pagehide', () => { stopped = true; }, {once:true});
    })();
    </script>
