(() => {
    if (window.__tabangNowNotificationSoundInstalled) return;
    const pulseUrl = document.querySelector('meta[name="notification-pulse-url"]')?.content;
    const userId = document.querySelector('meta[name="notification-user-id"]')?.content;
    if (!pulseUrl || !userId || Number(userId) <= 0) return;
    window.__tabangNowNotificationSoundInstalled = true;

    // These are the original Android notification assets, copied unchanged by
    // the local installer. The server supplies the same FCM alert tier.
    const assets = {
        critical: 'tabangnow_notification_v4.mp3',
        moderate: 'tabangnow_moderate_v1.mp3',
        low: 'tabangnow_low_v1.mp3',
    };
    const prefix = `tabangnow.notification.${userId}.`;
    const cursorKeys = { ordinary: `tabangnow.notification.cursor.${userId}`, emergency: `tabangnow.notification.emergency-cursor.${userId}` };
    const playedKey = prefix + 'audio-delivery-v3';
    const scope = document.querySelector('meta[name="notification-audio-scope"]')?.content || '';
    const startKey = prefix + 'audio-start.' + scope;
    const pageStart = Number(document.querySelector('meta[name="notification-audio-start"]')?.content) || Date.now();
    let baseline = pageStart;
    let serverOffset = pageStart - Date.now();
    try { const prior = sessionStorage.getItem(startKey); if(prior !== null) baseline = Number(prior) || pageStart; else sessionStorage.setItem(startKey,String(pageStart)); } catch {}
    const localPlayed = new Set();
    function played() { try { return new Set([...localPlayed,...JSON.parse(localStorage.getItem(playedKey)||'[]')]); } catch { return new Set(localPlayed); } }
    function remember(event) { localPlayed.add(event); if(localPlayed.size>1000)localPlayed.delete(localPlayed.values().next().value); try { localStorage.setItem(playedKey,JSON.stringify([...played()].slice(-1000))); } catch {} }
    const rank = {critical:3, moderate:2, low:1};
    const cooldownMs = 4000;
    const maxAgeMs = 30000;
    let lastPlayback = 0, lastRank = 0;
    const cooldownKey=prefix+'burst-cooldown-v1';
    const quietKey=prefix+'quiet-signal-v1';
    function cooling(tier) {
        try {const saved=JSON.parse(localStorage.getItem(cooldownKey)||'null');if(saved&&Number(saved.at)>lastPlayback){lastPlayback=Number(saved.at);lastRank=Number(saved.rank);}}catch{}
        return Date.now()-lastPlayback<cooldownMs && rank[tier]<=lastRank;
    }
    function recordPlayback(tier) {
        lastPlayback=Date.now();lastRank=rank[tier];
        try{localStorage.setItem(cooldownKey,JSON.stringify({at:lastPlayback,rank:lastRank}));}catch{}
    }
    let chatMuted=false;
    window.addEventListener('tabangnow:chat-sound-preference',e=>{if(String(e.detail?.user)===userId){chatMuted=!!e.detail.muted;if(chatMuted)quiet(item=>item.channel==='chat');}});
    function muted(item) { if(item.channel!=='chat')return false; try{const value=localStorage.getItem('tabangnow.chat.muted.'+userId);return value===null?chatMuted:value==='1';}catch{return chatMuted;} }
    function consumeEvents(events) {
        if (!Array.isArray(events)) { pending.clear(); stopActive(); return; }
        const delivered = played();
        const current = new Set(events.map(item=>item.event));
        if (activeItem && !current.has(activeItem.event)) stopActive();
        for (const [event] of pending) if (!current.has(event) || delivered.has(event)) pending.delete(event);
        for (const item of events) {
            if(typeof item.event!=='string' || !Object.hasOwn(assets,item.tier) || Number(item.issued_at_ms)<=baseline || delivered.has(item.event) || Date.now()+serverOffset-Number(item.issued_at_ms)>maxAgeMs) continue;
            if(muted(item)){remember(item.event);continue;}
            if (activeItem && rank[item.tier] <= rank[activeItem.tier]) { remember(item.event); continue; }
            if (cooling(item.tier)) {remember(item.event);continue;}
            pending.set(item.event,item);
        }
        if (activeItem && [...pending.values()].some(item=>rank[item.tier]>rank[activeItem.tier])) stopActive();
    }
    let context, timer, busy = false, flushing = false, stopped = false;
    const pending = new Map();
    const buffers = new Map();
    const seen = new Map();
    function read(storage, key) {
        try {
            const value = storage.getItem(key);
            return value === null ? null : Number(value) || 0;
        } catch { return seen.get(key) ?? null; }
    }
    function write(storage, key, id) {
        seen.set(key, id);
        try { storage.setItem(key, String(id)); } catch { /* Storage may be disabled. */ }
    }
    function stop() {
        stopped = true;
        pending.clear();
        stopActive();
        if (timer) clearInterval(timer);
    }
    function sameAccount() {
        return !stopped && document.querySelector('meta[name="notification-user-id"]')?.content === userId && document.querySelector('meta[name="notification-audio-scope"]')?.content === scope;
    }
    async function bufferFor(tier) {
        if (!buffers.has(tier)) {
            const promise = fetch(new URL(`/notification-audio/${assets[tier]}`, window.location.origin), { credentials: 'same-origin' })
                .then(response => {
                    if (!response.ok) throw new Error('Notification audio unavailable');
                    return response.arrayBuffer();
                })
                .then(bytes => context.decodeAudioData(bytes));
            buffers.set(tier, promise);
            promise.catch(() => buffers.delete(tier));
        }
        return buffers.get(tier);
    }
    async function unlockAudio() {
        if (!sameAccount()) return;
        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        if (!AudioContextClass) return;
        try {
            context ??= new AudioContextClass();
            if (context.state !== 'running') await context.resume();
            if (context.state === 'running') {
                for (const tier of Object.keys(assets)) bufferFor(tier).catch(() => {});
                void flush();
            }
        } catch { /* Retry on the next user interaction. */ }
    }
    let activeSource = null, activeItem = null;
    function stopActive() { try { activeSource?.stop(); } catch {} }
    function quiet(predicate) {
        for (const [key,item] of pending) if (predicate(item)) { remember(key); pending.delete(key); }
        if(activeItem && predicate(activeItem)) { remember(activeItem.event); stopActive(); }
    }
    // Reading a chat or opening the bell stops current sound in this browser origin.
    function applyQuiet(detail) {
        if(detail.kind==='bell') quiet(item=>['ordinary','emergency'].includes(item.channel));
        if(detail.kind==='chat') {
            const ids=new Set((detail.ids||[]).map(Number));
            quiet(item=>item.channel==='chat'&&ids.has(Number(item.subject_id)));
        }
    }
    function signalQuiet(detail) {
        applyQuiet(detail);
        try{localStorage.setItem(quietKey,JSON.stringify({...detail,at:Date.now()}));}catch{}
    }
    window.addEventListener('tabangnow:chat-read',e=>{
        if(String(e.detail?.user)===userId) signalQuiet({kind:'chat',ids:e.detail.ids||[]});
    });
    document.addEventListener('toggle',e=>{
        if(e.target?.matches?.('.tn-notification-menu')&&e.target.open) signalQuiet({kind:'bell'});
    },true);
    document.addEventListener('submit',e=>{
        const form=e.target;
        if(form?.closest?.('.tn-notification-menu'))signalQuiet({kind:'bell'});
        else if(form?.closest?.('main') && /\/official\/alerts(?:\/|$)/.test(window.location.pathname))signalQuiet({kind:'bell'});
    },true);
    window.addEventListener('storage',e=>{
        if(e.key!==quietKey||!e.newValue)return;
        try{const detail=JSON.parse(e.newValue);if(Date.now()-detail.at<5000)applyQuiet(detail);}catch{}
    });
    async function sound(item) {
        if (!sameAccount() || context?.state !== 'running') return false;
        const buffer = await bufferFor(item.tier);
        const run = async () => {
            if (!sameAccount() || context?.state !== 'running') return false;
            if (!pending.has(item.event) || played().has(item.event)) return true;
            if (muted(item)) { remember(item.event); return true; }
            // Coalesce the burst into a single sound at the highest priority.
            // If a higher priority arrived while waiting on the buffer/lock, select it first.
            if ([...pending.values()].some(next=>rank[next.tier]>rank[item.tier])) return false;
            const burst=[...pending.values()].filter(next=>rank[next.tier]<=rank[item.tier]);
            if (cooling(item.tier)) {
                for(const next of burst){remember(next.event);pending.delete(next.event);}return true;
            }
            const source = context.createBufferSource();
            source.buffer = buffer; source.connect(context.destination);
            await new Promise((resolve,reject)=>{
                source.onended=resolve; activeSource=source; activeItem=item;
                try {
                    source.start(); recordPlayback(item.tier);
                    for(const next of burst){remember(next.event);pending.delete(next.event);}
                } catch(error) { reject(error); }
            }).finally(()=>{ if(activeSource===source){activeSource=null;activeItem=null;} source.disconnect(); });
            return true;
        };
        return navigator.locks?.request ? navigator.locks.request(prefix + 'sound', run) : run();
    }
    async function flush() {
        if (flushing || !sameAccount() || context?.state !== 'running') return;
        flushing = true;
        try {
            while (pending.size && sameAccount() && context?.state==='running') {
                const item=[...pending.values()].sort((a,b)=>rank[b.tier]-rank[a.tier] || a.issued_at_ms-b.issued_at_ms)[0];
                if (Date.now()+serverOffset-Number(item.issued_at_ms)>maxAgeMs) {remember(item.event);pending.delete(item.event);continue;}
                if (!(await sound(item))) break;
                pending.delete(item.event);
            }
        } catch (error) { console.debug('TabangNow audio will retry on next interaction or poll.',error); }
        finally { flushing=false; }
    }
    function observe(channel, id, notification) {
        const valid = Number.isSafeInteger(id) && id > 0;
        const previous = read(sessionStorage, cursorKeys[channel]);
        if (previous === null) { write(sessionStorage, cursorKeys[channel], valid ? id : 0); return null; }
        if (!valid || id <= previous || !notification || Number(notification.id) !== id) return null;
        write(sessionStorage, cursorKeys[channel], id);
        window.dispatchEvent(new CustomEvent('tabangnow:notification-received', { detail: notification }));
        const tier = notification.alert_tier;
        if (!Object.hasOwn(assets, tier) || notification.is_read) return null;
        return { channel, id, tier };
    }
    async function poll() {
        if (busy || !sameAccount()) return;
        busy = true;
        try {
            const response = await fetch(pulseUrl, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if ([401,403,419].includes(response.status) || response.redirected) { stop(); return; }
            if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) return;
            const payload = await response.json();
            if (String(payload.user_id) !== userId) { stop(); return; }
            const serverTime=Date.parse(payload.server_time); if(Number.isFinite(serverTime)) serverOffset=serverTime-Date.now();
            const data = payload.data ?? {};
            observe('emergency', Number(data.latest_emergency_notification_id ?? 0), data.emergency_notification);
            observe('ordinary', Number(data.latest_notification_id ?? 0), data.notification);
            consumeEvents(data.audio_delivery_events);
            void flush();
        } catch (error) { console.debug('Notification pulse temporarily unavailable.', error); }
        finally { busy = false; }
    }
    for (const event of ['pointerdown', 'keydown', 'touchstart']) {
        document.addEventListener(event, unlockAudio, { passive: true });
    }
    document.addEventListener('visibilitychange', () => { if (!document.hidden) void poll(); });
    window.addEventListener('pagehide', stop);
    window.addEventListener('pageshow', event=>{if(event.persisted && !stopped)void poll();});
    document.addEventListener('livewire:navigating', () => { stopActive(); });
    document.addEventListener('livewire:navigated', () => { if (!sameAccount()) stop(); else void poll(); });
    function start() { void poll(); timer = setInterval(poll, 5000); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
    else start();
})();
