<div id="{{ $viewerId }}" data-tn-sos-map data-editable="{{ ($viewerEditable ?? false) ? 'true' : 'false' }}" data-placeholder="{{ ($viewerPlaceholder ?? false) ? 'true' : 'false' }}" data-auto-load="{{ ($viewerAutoLoad ?? false) ? 'true' : 'false' }}" data-compact="{{ ($viewerCompact ?? false) ? 'true' : 'false' }}"
    @if (($viewerShareResponder ?? false) || ($viewerWatchResponder ?? false) || ($viewerShareReporter ?? false) || ($viewerWatchReporter ?? false))
        data-live-url="{{ route('emergency-alerts.live-responder.show', $viewerLiveAlertId) }}" data-live-csrf="{{ csrf_token() }}"
        data-live-write-url="{{ ($viewerShareReporter ?? false) ? route('emergency-alerts.live-reporter.update', $viewerLiveAlertId) : route('emergency-alerts.live-responder.update', $viewerLiveAlertId) }}"
        data-share-reporter="{{ ($viewerShareReporter ?? false) ? 'true' : 'false' }}" data-watch-reporter="{{ ($viewerWatchReporter ?? false) ? 'true' : 'false' }}"
    @endif
    data-latitude="{{ $viewerLatitude ?? '' }}" data-longitude="{{ $viewerLongitude ?? '' }}" data-accuracy="{{ $viewerAccuracy ?? '' }}"
    @if ($viewerLatitude === null || $viewerLongitude === null) hidden @endif
    class="mt-4 min-w-0">
    <style>[data-tn-sos-map] [hidden] {display:none!important;} [data-tn-sos-map] [data-sos-map-status]:empty {display:none!important;}</style>
    <div class="space-y-2">
        @if (filled($viewerLabel ?? null))<p class="text-sm font-semibold text-slate-700">{{ $viewerLabel }}</p>@endif
        <div class="flex flex-wrap gap-2" role="group" aria-label="Location view" title="Opening the map shares coordinates with the map provider. Satellite imagery is recorded, not live.">
            <button type="button" data-sos-mode="map" aria-pressed="false" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold">Map</button>
            <button type="button" data-sos-mode="satellite" aria-pressed="false" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold">Satellite</button>
            @if (($viewerShareResponder ?? false) || ($viewerShareReporter ?? false))
                <button type="button" data-sos-share aria-pressed="false" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold" title="Share your live location with {{ ($viewerShareReporter ?? false) ? 'responders' : 'this SOS reporter' }} until you stop or leave the page">Share live location</button>
            @endif
            @if (($viewerTrackResponder ?? false) || ($viewerShareReporter ?? false))
                <button type="button" data-sos-track @if ($viewerShareReporter ?? false) hidden @endif aria-pressed="false" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold" title="Track your device on this map; map providers receive tile requests">Start navigation</button>
                <button type="button" data-sos-fit hidden class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold">Show both pins</button>
            @endif
        </div>
        @if (($viewerTrackResponder ?? false) || ($viewerShareReporter ?? false))
            <div data-sos-nav-panel hidden class="space-y-1 text-sm">
                <p data-sos-nav-status role="status" aria-live="polite"></p>
                <p data-sos-nav-distance></p>
                <p data-sos-nav-legend hidden><span style="color:#dc2626;font-weight:bold">● SOS</span> <span style="color:#2563eb;font-weight:bold">● Your location</span></p>
            </div>
        @endif
        @if (($viewerShareResponder ?? false) || ($viewerShareReporter ?? false))
            <p data-sos-share-status role="status" class="text-xs">Sharing is off. {{ ($viewerShareReporter ?? false) ? 'Admin, DERU and Officials can see your shared location.' : 'Only this SOS reporter can see your shared location.' }} Sharing does not change report status.</p>
        @endif
        @if (($viewerWatchResponder ?? false) || ($viewerWatchReporter ?? false))
            <div data-sos-live-panel class="space-y-1 text-sm">
                <p data-sos-live-status role="status">{{ ($viewerWatchReporter ?? false) ? 'Checking reporter live location…' : 'Checking responder locations…' }}</p>
                <p data-sos-live-distance></p>
                <button type="button" data-sos-live-fit hidden class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold">Show all pins</button>
            </div>
        @endif
        <p data-sos-map-status role="status" class="text-xs text-slate-600"></p>
        <div data-sos-frame class="w-full rounded-lg border border-slate-200" style="height: clamp(300px, 50vh, 480px); z-index: 1;" aria-label="Distress signal location map"></div>
    </div>
</div>
<script>
(() => {
    const root = document.getElementById(@json($viewerId));
    if (!root || root.dataset.bound === 'true') return;
    root.dataset.bound = 'true';
    const frame = root.querySelector('[data-sos-frame]');
    const status = root.querySelector('[data-sos-map-status]');
    const buttons = [...root.querySelectorAll('[data-sos-mode]')];
    let activated = root.dataset.autoLoad === 'true';
    let mode = 'map', map, street, satellite, marker, circle, fixKey = '', epoch = 0, activeLayer, tileFailed = false;
    const trackButton = root.querySelector('[data-sos-track]');
    const fitButton = root.querySelector('[data-sos-fit]');
    const navPanel = root.querySelector('[data-sos-nav-panel]');
    const navStatus = root.querySelector('[data-sos-nav-status]');
    const navDistance = root.querySelector('[data-sos-nav-distance]');
    const navLegend = root.querySelector('[data-sos-nav-legend]');
    let tracking = false, watchId = null, navGeneration = 0, responderMarker, responderAccuracy, directionLine, responderFix, removalObserver, staleTimer;
    const shareButton = root.querySelector('[data-sos-share]');
    const shareStatus = root.querySelector('[data-sos-share-status]');
    const livePanel = root.querySelector('[data-sos-live-panel]');
    const liveStatus = root.querySelector('[data-sos-live-status]');
    const liveDistance = root.querySelector('[data-sos-live-distance]');
    const liveFit = root.querySelector('[data-sos-live-fit]');
    let shareSession = null, shareGeneration = 0, sharingReady = false, sharePending = false, shareTimer, shareRequest, shareWatchTimer, lastPosition;
    const shareReporter = root.dataset.shareReporter === 'true';
    const watchReporter = root.dataset.watchReporter === 'true';
    const liveLayers = new Map();
    let livePollTimer, liveExpiry, liveRequest, liveEnded = false, liveObserver;
    async function shareAction(action, session, extra = {}, keepalive = false, signal = undefined) {
        const response = await fetch(root.dataset.liveWriteUrl, {method:'POST', credentials:'same-origin', cache:'no-store',
            headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':root.dataset.liveCsrf},
            body:JSON.stringify({action,session,...extra}), keepalive, signal});
        if (!response.ok) { const error = new Error('Sharing unavailable'); error.status = response.status; throw error; }
        return response.json();
    }
    function stopSharing(message = 'Sharing stopped.') {
        if (!shareButton) return;
        const session = shareSession;
        ++shareGeneration; shareSession = null; sharingReady = false; sharePending = false;
        clearInterval(shareTimer); clearInterval(shareWatchTimer); shareTimer = shareWatchTimer = undefined;
        shareRequest?.abort(); shareRequest = null;
        shareButton.textContent = 'Share live location'; shareButton.setAttribute('aria-pressed','false');
        shareStatus.textContent = message;
        if (session) shareAction('stop',session,{},true).catch(() => {});
        if (shareReporter && tracking) stopTracking();
    }
    async function publishPosition() {
        if (!sharingReady || !shareSession || sharePending || document.hidden || !root.isConnected) return;
        const position = lastPosition;
        if (!position || Date.now() - position.timestamp >= 28000) {
            shareStatus.textContent = 'Waiting for a fresh location. An outdated pin will not be shared.';
            const generation = shareGeneration;
            const controller = new AbortController(); shareRequest = controller; sharePending = true;
            const timeout = setTimeout(() => controller.abort(),6500);
            try {
                const response = await fetch(root.dataset.liveUrl,{headers:{'Accept':'application/json'},credentials:'same-origin',cache:'no-store',signal:controller.signal});
                if (generation !== shareGeneration) return;
                if ([401,403,404,419].includes(response.status)) { stopTracking('Sharing ended.'); return; }
                if (response.ok) {
                    const data = await response.json();
                    if (generation === shareGeneration && ['resolved','awaiting','not_sharing'].includes(data.own_state ?? data.state)) stopTracking('Sharing ended. Reload to start again if needed.');
                }
            } catch (_) { if (generation === shareGeneration) shareStatus.textContent = 'Live connection interrupted. Waiting for location and connection.'; }
            finally { clearTimeout(timeout); if (generation === shareGeneration) { sharePending = false; shareRequest = null; } }
            return;
        }
        const generation = shareGeneration, session = shareSession, c = position.coords;
        if (!Number.isFinite(c.accuracy) || c.accuracy < 0 || c.accuracy > 100000) return;
        sharePending = true;
        const controller = new AbortController(); shareRequest = controller;
        const timeout = setTimeout(() => controller.abort(), 6500);
        try {
            await shareAction('position',session,{latitude:c.latitude,longitude:c.longitude,accuracy:c.accuracy,captured_at:Math.floor(position.timestamp/1000)},false,controller.signal);
            if (generation === shareGeneration) shareStatus.textContent = shareReporter ? 'Live location shared with responders.' : 'Live location shared with the SOS reporter.';
        } catch (error) {
            if (generation !== shareGeneration) return;
            if ([401,403,404,409,419].includes(error.status)) { stopTracking('Sharing ended. Reload if the SOS is still open.'); shareStatus.textContent = 'Sharing ended.'; return; }
            shareStatus.textContent = 'Location not delivered. Retrying while sharing is active.';
        } finally { clearTimeout(timeout); if (generation === shareGeneration) { sharePending = false; shareRequest = null; } }
    }
    async function startSharing() {
        if (!shareButton || shareSession) return;
        if (!window.isSecureContext || !navigator.geolocation || !globalThis.crypto?.randomUUID) { shareStatus.textContent = 'Live sharing requires HTTPS and device location permission.'; return; }
        const session = crypto.randomUUID(), generation = ++shareGeneration;
        shareSession = session;
        shareButton.textContent = 'Stop sharing'; shareButton.setAttribute('aria-pressed','true');
        shareStatus.textContent = 'Starting live location sharing…';
        const controller = new AbortController(); shareRequest = controller;
        const timeout = setTimeout(() => controller.abort(), 6500);
        try {
            await shareAction('start',session,{},false,controller.signal);
            if (generation !== shareGeneration || !root.isConnected || document.hidden) { shareAction('stop',session,{},true).catch(() => {}); if (generation === shareGeneration) stopSharing(); return; }
            sharingReady = true; shareStatus.textContent = 'Waiting for device location…';
            if (!tracking) await startTracking();
            if (generation !== shareGeneration || !tracking || !root.isConnected) { if (generation === shareGeneration) stopSharing('Navigation unavailable. Sharing stopped.'); return; }
            publishPosition();
            shareTimer = setInterval(publishPosition,8000);
            // Some devices do not emit watchPosition events while stationary. Request fresh fixes as well.
            shareWatchTimer = setInterval(() => {
                if (!tracking || !sharingReady || document.hidden) return;
                const current = navGeneration;
                navigator.geolocation.getCurrentPosition(position => { if (current === navGeneration && generation === shareGeneration) updateResponder(position); }, error => { if (error.code === 1 && generation === shareGeneration) stopTracking('Location permission denied.'); }, {enableHighAccuracy:true,maximumAge:0,timeout:10000});
            },12000);
        } catch (_) { if (generation === shareGeneration) stopSharing('Could not start sharing. Verify the SOS status and connection.'); }
        finally { clearTimeout(timeout); if (generation === shareGeneration && shareRequest === controller) shareRequest = null; }
    }
    shareButton?.addEventListener('click', () => shareSession ? stopSharing() : startSharing());
    // Stop any pending opt-in even before the location watch has started.
    if (shareButton) {
        const shareObserver = new MutationObserver(() => { if (!root.isConnected) { if (shareSession) stopSharing(); shareObserver.disconnect(); } });
        shareObserver.observe(document.body,{childList:true,subtree:true});
        window.addEventListener('pagehide', () => { if (shareSession) stopSharing(); });
        document.addEventListener('visibilitychange', () => { if (document.hidden && shareSession) stopSharing('Sharing paused. Start sharing to resume.'); });
    }
    function removeLiveActor(id) {
        const entry = liveLayers.get(id);
        if (!entry) return;
        if (map) [entry.marker,entry.line,entry.circle].forEach(layer => { if (layer) map.removeLayer(layer); });
        liveLayers.delete(id);
    }
    function removeLiveLayers() {
        clearTimeout(liveExpiry); liveExpiry = undefined;
        [...liveLayers.keys()].forEach(removeLiveActor);
        if (liveFit) liveFit.hidden = true;
        if (liveDistance) liveDistance.replaceChildren();
    }
    function fitLive() {
        const sos = readFix(); if (!map || !sos || !liveLayers.size) return;
        map.fitBounds([[sos.lat,sos.lon], ...[...liveLayers.values()].map(entry=>entry.point)],{padding:[36,36],maxZoom:17});
    }
    liveFit?.addEventListener('click',fitLive);
    function updateLiveSummary() {
        const count = liveLayers.size;
        liveStatus.textContent = watchReporter ? (count ? 'Reporter sharing live location' : 'Reporter location update delayed.') : (count ? `${count} responder${count === 1 ? '' : 's'} sharing live location` : 'Responder location update delayed.');
        liveDistance.replaceChildren();
        for (const entry of liveLayers.values()) {
            const item = document.createElement('p');
            item.style.borderLeft = `3px solid ${entry.role === 'Resident' ? '#059669' : (entry.role === 'Admin' ? '#7c3aed' : '#2563eb')}`; item.style.paddingLeft = '8px';
            item.textContent = `${entry.name} · ${entry.role} · ${entry.distance} straight-line to SOS · ± ${Math.round(entry.accuracy)} m`;
            liveDistance.appendChild(item);
        }
        liveFit.hidden = !count;
    }
    function drawLive(data) {
        const sos = readFix(); if (!map || !sos) return;
        const first = !liveLayers.size, L = window.L, target = [sos.lat,sos.lon];
        const keep = new Set(data.map(row => row.id));
        [...liveLayers.keys()].filter(id => !keep.has(id)).forEach(removeLiveActor);
        for (const row of data) {
            const point = [row.latitude,row.longitude];
            let entry = liveLayers.get(row.id);
            const color = row.role === 'Resident' ? '#059669' : (row.role === 'Admin' ? '#7c3aed' : '#2563eb');
            if (!entry) {
                const tooltip = document.createElement('span'); tooltip.textContent = `${row.role} · ${row.responder_name || 'Responder'}`;
                entry = {marker:L.circleMarker(point,{radius:9,color:'#fff',weight:3,fillColor:color,fillOpacity:1}).bindTooltip(tooltip).addTo(map)};
                liveLayers.set(row.id,entry);
            } else entry.marker.setLatLng(point);
            if (entry.circle) map.removeLayer(entry.circle);
            entry.circle = row.accuracy > 0 ? L.circle(point,{radius:row.accuracy,color,weight:1,fillOpacity:0.06,interactive:false}).addTo(map) : null;
            if (!entry.line) entry.line = L.polyline([point,target],{color,dashArray:'6 8',weight:2,interactive:false}).addTo(map);
            else entry.line.setLatLngs([point,target]);
            const meters = map.distance(point,target);
            Object.assign(entry,{point,name:row.responder_name || 'Responder',role:row.role,accuracy:row.accuracy, distance:meters<1000?Math.round(meters)+' m':(meters/1000).toFixed(2)+' km',expires:Date.now()+Math.max(0,(30-row.age_seconds)*1000)});
        }
        updateLiveSummary(); if (first) fitLive();
        clearTimeout(liveExpiry);
        function expire() {
            const now = Date.now();
            for (const [id,entry] of liveLayers) if (entry.expires <= now) removeLiveActor(id);
            updateLiveSummary();
            if (liveLayers.size) liveExpiry = setTimeout(expire, Math.max(1,Math.min(...[...liveLayers.values()].map(entry=>entry.expires))-now));
        }
        if (liveLayers.size) liveExpiry = setTimeout(expire,Math.max(1,Math.min(...[...liveLayers.values()].map(entry=>entry.expires))-Date.now()));
    }
    function endLive() { liveEnded = true; clearTimeout(livePollTimer); liveRequest?.abort(); liveObserver?.disconnect(); removeLiveLayers(); }
    async function pollLive() {
        if (liveEnded || !root.isConnected) { endLive(); return; }
        if (!document.hidden) {
            const controller = new AbortController(); liveRequest = controller;
            const timeout = setTimeout(() => controller.abort(),6500), started = Date.now();
            try {
                const response = await fetch(root.dataset.liveUrl,{headers:{'Accept':'application/json'},credentials:'same-origin',cache:'no-store',signal:controller.signal});
                if ([401,403,404,419].includes(response.status)) { if (shareSession) stopSharing('Live location unavailable.'); if (shareButton) shareButton.disabled = true; endLive(); liveStatus.textContent = 'Live location unavailable.'; return; }
                if (!response.ok) throw new Error('Connection unavailable');
                const data = await response.json();
                if (liveEnded || !root.isConnected) { endLive(); return; }
                if (document.hidden) throw new Error('Hidden');
                if (data.state === 'resolved') { if (shareSession) stopSharing('SOS resolved. Live sharing ended.'); if (shareButton) shareButton.disabled = true; endLive(); liveStatus.textContent = 'SOS resolved. Live sharing ended.'; return; }
                const validRows = () => (watchReporter ? (data.reporter ? [data.reporter] : []) : (Array.isArray(data.responders) ? data.responders : [])).map(row=>({...row,age_seconds:Number(row.age_seconds)+(Date.now()-started)/1000})).filter(row=>Number.isInteger(row.id) && row.id>0 && (watchReporter ? row.role === 'Resident' : ['Admin','DERU','Official'].includes(row.role)) && Number.isFinite(row.age_seconds) && row.age_seconds>=0 && row.age_seconds<30 && Number.isFinite(row.latitude) && Math.abs(row.latitude)<=90 && Number.isFinite(row.longitude) && Math.abs(row.longitude)<=180 && Number.isFinite(row.accuracy) && row.accuracy>=0 && row.accuracy<=100000);
                if (validRows().length && (watchReporter || data.state === 'live')) {
                    if (!map) { activated = true; await render(); }
                    if (!liveEnded && root.isConnected && !document.hidden) {
                        const fresh = validRows();
                        if (map && fresh.length) drawLive(fresh);
                        else { removeLiveLayers(); liveStatus.textContent = 'Responder location or map unavailable. Retrying…'; }
                    }
                } else {
                    removeLiveLayers(); liveStatus.textContent = watchReporter ? 'Reporter is not sharing a current location.' : ({awaiting:'Awaiting responder acknowledgment.',not_sharing:'No responder is sharing a live location.',waiting:'Responder has enabled sharing. Waiting for a device fix.',stale:'Responder location update delayed.'})[data.state] || 'Live location unavailable.';
                }
            } catch (_) { if (!liveEnded) { removeLiveLayers(); liveStatus.textContent = 'Live connection interrupted. Reconnecting…'; } }
            finally { clearTimeout(timeout); if (liveRequest === controller) liveRequest = null; }
        }
        if (!liveEnded) livePollTimer = setTimeout(pollLive,5000);
    }
    if (livePanel) {
        liveObserver = new MutationObserver(() => { if (!root.isConnected) endLive(); }); liveObserver.observe(document.body,{childList:true,subtree:true});
        window.addEventListener('pagehide',endLive,{once:true});
        window.addEventListener('pageshow',event => { if (event.persisted && root.isConnected) window.location.reload(); });
        document.addEventListener('visibilitychange', () => { if (document.hidden) removeLiveLayers(); });
    }
    function removeResponderLayers() {
        if (map) [responderMarker, responderAccuracy, directionLine].forEach(layer => { if (layer) map.removeLayer(layer); });
        responderMarker = responderAccuracy = directionLine = null;
    }
    function stopTracking(message = '') {
        tracking = false;
        if (shareSession) stopSharing(message || 'Sharing stopped.');
        lastPosition = null;
        navGeneration++;
        tracking = false;
        if (watchId !== null) navigator.geolocation?.clearWatch(watchId);
        watchId = null;
        if (staleTimer !== undefined) clearTimeout(staleTimer);
        staleTimer = undefined;
        removalObserver?.disconnect(); removalObserver = null;
        window.removeEventListener('pagehide', onPageHide);
        document.removeEventListener('visibilitychange', onVisibility);
        removeResponderLayers(); responderFix = null;
        if (!trackButton) return;
        trackButton.textContent = 'Start navigation';
        trackButton.setAttribute('aria-pressed', 'false');
        fitButton.hidden = navLegend.hidden = true;
        navDistance.textContent = '';
        navStatus.textContent = message;
        navPanel.hidden = !message;
    }
    function onPageHide() { stopTracking(); }
    function onVisibility() { if (document.hidden) stopTracking('Navigation paused. Start navigation to resume.'); }
    function fitBoth() {
        const sos = readFix();
        if (!map || !responderFix || !sos) return;
        map.fitBounds([[sos.lat,sos.lon],[responderFix.lat,responderFix.lon]], {padding:[36,36], maxZoom:17});
    }
    function updateResponder(position) {
        if (!tracking || !map || !root.isConnected || document.hidden) return;
        const sos = readFix(), c = position.coords;
        if (!sos || !Number.isFinite(c.latitude) || !Number.isFinite(c.longitude) || Math.abs(c.latitude)>90 || Math.abs(c.longitude)>180) return;
        if (!Number.isFinite(position.timestamp) || Date.now()-position.timestamp >= 30000 || (lastPosition && position.timestamp < lastPosition.timestamp)) return;
        lastPosition = position;
        const firstFix = !responderFix;
        const lat = c.latitude, lon = c.longitude;
        const accuracy = Number.isFinite(c.accuracy) && c.accuracy >= 0 ? c.accuracy : null;
        responderFix = {lat,lon};
        const L = window.L;
        if (!responderMarker) responderMarker = L.circleMarker([lat,lon], {radius:9,color:'#fff',weight:3,fillColor:'#2563eb',fillOpacity:1}).bindTooltip('Your location').addTo(map);
        else responderMarker.setLatLng([lat,lon]);
        if (responderAccuracy) { map.removeLayer(responderAccuracy); responderAccuracy = null; }
        if (accuracy !== null && accuracy > 0) responderAccuracy = L.circle([lat,lon], {radius:accuracy,color:'#2563eb',fillOpacity:0.06,weight:1,interactive:false}).addTo(map);
        if (!directionLine) directionLine = L.polyline([[lat,lon],[sos.lat,sos.lon]], {color:'#475569',dashArray:'6 8',weight:2,interactive:false}).addTo(map);
        else directionLine.setLatLngs([[lat,lon],[sos.lat,sos.lon]]);
        const meters = map.distance([lat,lon],[sos.lat,sos.lon]);
        navDistance.textContent = `${meters < 1000 ? Math.round(meters)+' m' : (meters/1000).toFixed(2)+' km'} straight-line distance to SOS`;
        navStatus.textContent = accuracy === null ? 'Device location updated' : `Device location updated · ± ${Math.round(accuracy)} m`;
        fitButton.hidden = navLegend.hidden = false;
        if (firstFix || !map.getBounds().pad(-0.1).contains([lat,lon])) fitBoth();
        if (staleTimer !== undefined) clearTimeout(staleTimer);
        staleTimer = setTimeout(() => {
            if (!tracking) return;
            removeResponderLayers(); responderFix = null;
            fitButton.hidden = navLegend.hidden = true;
            navDistance.textContent = '';
            navStatus.textContent = 'Location update delayed. Waiting for a fresh device fix.';
        }, Math.max(1,30000-(Date.now()-position.timestamp)));
    }
    async function startTracking() {
        if (!trackButton || tracking) return;
        navPanel.hidden = false;
        if (!window.isSecureContext || !navigator.geolocation) { stopTracking('Device navigation requires HTTPS and location access.'); return; }
        tracking = true;
        const generation = ++navGeneration;
        trackButton.textContent = 'Stop navigation'; trackButton.setAttribute('aria-pressed','true');
        navStatus.textContent = 'Waiting for device location…';
        removalObserver = new MutationObserver(() => { if (!root.isConnected) stopTracking(); });
        removalObserver.observe(document.body,{childList:true,subtree:true});
        window.addEventListener('pagehide',onPageHide);
        document.addEventListener('visibilitychange',onVisibility);
        activated = true;
        if (!map) await render();
        if (!tracking || generation !== navGeneration || !root.isConnected) return;
        if (!map) { stopTracking('Map unavailable. Try again.'); return; }
        try {
            watchId = navigator.geolocation.watchPosition(position => {
                if (generation === navGeneration) updateResponder(position);
            }, error => {
                if (generation !== navGeneration) return;
                if (error.code === 1) { stopTracking('Location permission denied.'); return; }
                removeResponderLayers(); responderFix = null; lastPosition = null;
                fitButton.hidden = navLegend.hidden = true; navDistance.textContent = '';
                navStatus.textContent = 'Waiting for device location. Check GPS or network access.';
            }, {enableHighAccuracy:true, maximumAge:0, timeout:15000});
        } catch (_) { stopTracking('Device location unavailable.'); }
    }
    trackButton?.addEventListener('click', () => { if (tracking) stopTracking(); else startTracking(); });
    fitButton?.addEventListener('click',fitBoth);
    function loadLeaflet() {
        if (!document.querySelector('link[href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"]')) {
            const css = document.createElement('link'); css.rel = 'stylesheet';
            css.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
            css.integrity = 'sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY='; css.crossOrigin = 'anonymous';
            document.head.appendChild(css);
        }
        if (window.L?.map) return Promise.resolve(window.L);
        if (!window.tnSosLeafletPromise) {
            window.tnSosLeafletPromise = new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                script.integrity = 'sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo='; script.crossOrigin = 'anonymous';
                const timeout = setTimeout(() => { script.remove(); reject(new Error('Map load timeout')); }, 12000);
                script.onload = () => { clearTimeout(timeout); window.L?.map ? resolve(window.L) : reject(new Error('Map unavailable')); };
                script.onerror = () => { clearTimeout(timeout); script.remove(); reject(new Error('Map unavailable')); };
                document.head.appendChild(script);
            }).catch(error => { delete window.tnSosLeafletPromise; throw error; });
        }
        return window.tnSosLeafletPromise;
    }
    function readFix() {
        if (!root.dataset.latitude?.trim() || !root.dataset.longitude?.trim()) return null;
        const lat = Number(root.dataset.latitude), lon = Number(root.dataset.longitude);
        if (!Number.isFinite(lat) || !Number.isFinite(lon) || Math.abs(lat) > 90 || Math.abs(lon) > 180) return null;
        const raw = root.dataset.accuracy;
        return {lat, lon, accuracy: raw?.trim() && Number.isFinite(Number(raw)) && Number(raw) >= 0 ? Number(raw) : null};
    }
    function clear() {
        if (tracking) stopTracking();
        removeLiveLayers();
        if (map) map.remove();
        map = street = satellite = marker = circle = activeLayer = null; fixKey = ''; tileFailed = false;
    }
    function describe(fix) {
        status.textContent = [root.dataset.compact === 'true' ? '' : (fix.accuracy === null ? 'Location accuracy not reported' : `Approximate location · ${Math.round(fix.accuracy)} m accuracy`), tileFailed ? 'Some map tiles could not load. Try Map or retry.' : ''].filter(Boolean).join(' · ');
    }
    async function render() {
        const request = ++epoch, fix = readFix();
        root.hidden = !fix;
        if (!fix) { clear(); frame.hidden = true; return; }
        if (!root.isConnected) { clear(); return; }
        if (!activated) { frame.hidden = true; status.textContent = ''; return; }
        frame.hidden = false;
        buttons.forEach(button => {
            const active = button.dataset.sosMode === mode;
            button.setAttribute('aria-pressed', String(active));
            button.style.outline = active ? '2px solid currentColor' : '';
            button.style.outlineOffset = active ? '-2px' : '';
        });
        status.textContent = 'Loading map…';
        try {
            const L = await loadLeaflet();
            if (request !== epoch || !activated || !root.isConnected) return;
            // An empty editor starts at regional scale. The initial centre is never a report pin.
            const emptyEditor = root.dataset.editable === 'true' && root.dataset.placeholder === 'true';
            const inspecting = emptyEditor && root.dataset.coordinatePreview === 'true';
            const zoom = inspecting ? 17 : emptyEditor ? 9 : 16;
            if (!map) {
                map = L.map(frame, {zoomControl: true, scrollWheelZoom: true, maxZoom: 19}).setView([fix.lat,fix.lon], zoom);
                // Match the existing Barangay Map tile sources; no incident layer or incident API is loaded.
                street = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom:19, attribution:'&copy; OpenStreetMap contributors'});
                satellite = L.tileLayer('https://services.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {maxZoom:19, maxNativeZoom:18, attribution:'Imagery &copy; Esri, Vantor, Earthstar Geographics and the GIS User Community'});
                [street, satellite].forEach(layer => {
                    layer.on('tileerror', () => { if (activeLayer !== layer) return; tileFailed = true; const current = readFix(); if (current) describe(current); });
                    layer.on('tileload', () => { if (activeLayer !== layer) return; const current = readFix(); if (current) describe(current); });
                });
                marker = L.circleMarker([fix.lat,fix.lon], {radius:8, color:'#fff', weight:3, fillColor:'#dc2626', fillOpacity:1});
                if (root.dataset.editable === 'true') map.on('click', event => {
                    root.dispatchEvent(new CustomEvent('tn:sos-pin-selected', {detail:{lat:event.latlng.lat,lon:event.latlng.lng}}));
                });
            }
            const nextLayer = mode === 'satellite' ? satellite : street;
            if (activeLayer !== nextLayer) {
                if (activeLayer) map.removeLayer(activeLayer);
                tileFailed = false; activeLayer = nextLayer; activeLayer.addTo(map);
            } else if (tileFailed) { tileFailed = false; activeLayer.redraw(); }
            const key = `${fix.lat},${fix.lon},${fix.accuracy},${emptyEditor},${inspecting}`;
            if (key !== fixKey) {
                fixKey = key; marker.setLatLng([fix.lat,fix.lon]);
                if (circle) { map.removeLayer(circle); circle = null; }
                if (inspecting) {
                    circle = L.circleMarker([fix.lat,fix.lon], {interactive:false, radius:9, color:'#1d4ed8', weight:3, fillColor:'#fff', fillOpacity:0.7}).addTo(map);
                    map.setView([fix.lat,fix.lon], zoom);
                } else if (fix.accuracy !== null && fix.accuracy > 0) {
                    circle = L.circle([fix.lat,fix.lon], {interactive:!emptyEditor, radius:fix.accuracy, color:'#2563eb', fillOpacity:0.08, weight:1}).addTo(map);
                    map.fitBounds(circle.getBounds(), {padding:[24,24], maxZoom:17});
                } else map.setView([fix.lat,fix.lon], zoom);
            }
            if (root.dataset.placeholder === 'true') { if (map.hasLayer(marker)) map.removeLayer(marker); }
            else if (!map.hasLayer(marker)) marker.addTo(map);
            map.invalidateSize(); describe(fix);
        } catch (_) { if (request === epoch) { clear(); status.textContent = 'Map unavailable. Select Map or Satellite to retry.'; } }
    }
    buttons.forEach(button => button.addEventListener('click', () => { mode = button.dataset.sosMode; activated = true; render(); }));
    root.addEventListener('tn:sos-location', render);
    render();
    if (livePanel) pollLive();
})();
</script>
