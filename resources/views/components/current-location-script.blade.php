<script>
window.tnAcquireCurrentPosition = async function () {
    if (!window.isSecureContext || !navigator.geolocation) throw new Error('Location requires HTTPS or localhost and browser permission.');
    const valid = p => {
        if (!p || !p.coords) return false;
        const {latitude, longitude, accuracy} = p.coords;
        const age = Date.now() - p.timestamp;
        return Number.isFinite(latitude) && Number.isFinite(longitude) && Math.abs(latitude) <= 90 && Math.abs(longitude) <= 180 && Number.isFinite(accuracy) && accuracy > 0 && accuracy <= 100000 && Number.isFinite(age) && age >= -5000 && age <= 30000;
    };
    const attempt = (high, timeout) => new Promise(resolve => navigator.geolocation.getCurrentPosition(
        p => resolve({position:p}), error => resolve({error}), {enableHighAccuracy:high, maximumAge:0, timeout}));
    const first = await attempt(true, 12000);
    if (first.error?.code === 1) throw new Error('Location permission denied. Enable it in your browser or select manually.');
    let best = valid(first.position) ? first.position : null;
    if (!best || best.coords.accuracy > 75) {
        const second = await attempt(Boolean(best), 6000);
        if (valid(second.position) && (!valid(best) || second.position.coords.accuracy < best.coords.accuracy)) best = second.position;
    }
    if (!valid(best)) throw new Error('Current location unavailable. Enable device location or select manually.');
    return best;
};
// Like SOS: try a recent cached fix and fresh high-accuracy fix concurrently.
// A cached fix is never treated as verified by the announcement composer.
window.tnAcquireAnnouncementPosition = async function () {
    if (!window.isSecureContext || !navigator.geolocation) throw new Error('Location requires HTTPS or localhost and browser permission.');
    const attempt = (high, timeout, maximumAge) => new Promise(resolve => navigator.geolocation.getCurrentPosition(
        position => resolve({position}), error => resolve({error}), {enableHighAccuracy:high, timeout, maximumAge}));
    const [cached, fresh] = await Promise.all([attempt(false, 1500, 15 * 60 * 1000), attempt(true, 8000, 0)]);
    if (fresh.error?.code === 1 || cached.error?.code === 1) throw new Error('Location permission denied. Enable it or select manually.');
    const valid = result => {
        const p = result.position;
        if (!p?.coords) return false;
        const age = Date.now() - p.timestamp;
        const {latitude, longitude, accuracy} = p.coords;
        return Number.isFinite(age) && age >= -5000 && age <= 900000 && Number.isFinite(latitude) && Math.abs(latitude) <= 90 && Number.isFinite(longitude) && Math.abs(longitude) <= 180 && Number.isFinite(accuracy) && accuracy > 0 && accuracy <= 100000;
    };
    if (valid(fresh) && Date.now() - fresh.position.timestamp <= 30000) {
        if (valid(cached) && Date.now() - cached.position.timestamp <= 30000 && cached.position.coords.accuracy < fresh.position.coords.accuracy) return {position:cached.position, cached:true};
        return {position:fresh.position, cached:false};
    }
    if (valid(cached)) return {position:cached.position, cached:true};
    if (valid(fresh)) return {position:fresh.position, cached:true};
    throw new Error('Current or recent last-known location unavailable. Retry or select manually.');
};
window.tnCurrentLocation = async function (form, onPosition, purpose = null) {
    const fix = purpose === 'announcement' ? await window.tnAcquireAnnouncementPosition() : {position:await window.tnAcquireCurrentPosition(), cached:false};
    const position = fix.position;
    const {latitude, longitude, accuracy} = position.coords;
    if (onPosition && onPosition(latitude, longitude, accuracy, fix.cached) === false) return null;
    const token = form?.querySelector('input[name="_token"]')?.value;
    if (!token) return null;
    try {
        const response = await fetch(@json(route('current-location.barangay', [], false)), {
            method:'POST', credentials:'same-origin', cache:'no-store',
            headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':token},
            body:JSON.stringify({latitude,longitude,accuracy,...(purpose ? {purpose} : {})}), signal:AbortSignal.timeout(8000)
        });
        if (!response.ok) return null;
        return (await response.json()).data ?? null;
    } catch (_) { return null; }
};
</script>
