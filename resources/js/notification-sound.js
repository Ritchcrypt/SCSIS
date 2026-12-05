(() => {
    if (window.__tabangNowNotificationSoundInstalled) return;
    const meta = name => document.querySelector(`meta[name="${name}"]`)?.content;
    const pulseUrl = meta('notification-pulse-url');
    const userId = meta('notification-user-id');
    const scope = meta('notification-audio-scope');
    if (!pulseUrl || !userId || Number(userId) <= 0) return;
    window.__tabangNowNotificationSoundInstalled = true;

    const assets = {critical:'tabangnow_notification_v4.mp3', moderate:'tabangnow_moderate_v1.mp3', low:'tabangnow_low_v1.mp3'};
    const rank = {critical:3,moderate:2,low:1};
    const prefix = `tabangnow.notification.${userId}.`;
    const ackKey = prefix + 'audio-device-ack-v4';
    const backgroundKey = prefix + 'audio-background-heard-v4';
    const visitKey = prefix + 'audio-last-visit-v4';
    const pending = new Map();
    const localAck = new Set();
    const backgroundHeard = new Set();
    const buffers = new Map();
    const cursors = new Map();
    const startTime = Number(meta('notification-audio-start')) || Date.now();
    const load = (key, fallback) => {try {return JSON.parse(localStorage.getItem(key)) ?? fallback;} catch {return fallback;}};
    const save = (key,value) => {try {localStorage.setItem(key,JSON.stringify(value));}catch {}};
    const storedVisit = Number(load(visitKey,0));
    // New devices receive recent events; returning devices catch up to one day of critical alerts.
    const baseline = storedVisit > 0 ? Math.max(startTime-86400000, storedVisit-5000) : startTime-300000;
    let offset = startTime-Date.now(), context, active=null, busy=false, flushing=false, stopped=false, paused=false;
    let timer, worker, retryAt=0, pollController, permissionBlocked=false;
    let audioReady=false, unlocking=false;
    const sameAccount = () => !stopped && meta('notification-user-id') === userId && meta('notification-audio-scope') === scope;
    const foreground = () => !document.hidden && document.hasFocus();
    const list = key => {const value=load(key,[]);return Array.isArray(value)?value:[];};
    const acked = () => new Set([...localAck,...list(ackKey)]);
    function remember(event) {
        localAck.add(event); if(localAck.size>2000)localAck.delete(localAck.values().next().value);
        save(ackKey,[...acked()].slice(-2000)); pending.delete(event); backgroundHeard.delete(event);
        save(backgroundKey,list(backgroundKey).filter(id=>id!==event));
    }
    function markBackground(event) {
        backgroundHeard.add(event);
        save(backgroundKey,[...new Set([...list(backgroundKey),event])].slice(-2000));
    }
    // Chat preference is stored as the string '1' by the existing staff-chat UI.
    function chatMuted(item) {if(item.channel!=='chat')return false;try{return localStorage.getItem('tabangnow.chat.muted.'+userId)==='1';}catch{return false;}}
    function stopActive() {if(active){active.interrupted=true;try{active.stop();}catch{}}}
    async function unlockAudio() {
        if(!sameAccount()||paused||unlocking)return;
        if(audioReady && context?.state==='running' && !permissionBlocked){void flush();return;}
        unlocking=true;
        try {
            const AudioContextClass=window.AudioContext||window.webkitAudioContext;
            if(AudioContextClass){
                context??=new AudioContextClass();
                if(context.state==='closed'){context=new AudioContextClass();buffers.clear();}
                context.onstatechange=()=>{audioReady=context?.state==='running';if(audioReady){permissionBlocked=false;void flush();}};
                if(context.state!=='running')await Promise.race([context.resume(),new Promise(resolve=>setTimeout(resolve,1500))]);
                audioReady=context.state==='running';
                if(audioReady){permissionBlocked=false;for(const tier of Object.keys(assets))void bufferFor(tier).catch(()=>{});}
            }
        } catch {} finally {unlocking=false;}
        retryAt=0;for(const item of pending.values())item.retryAt=0;void flush();
    }
    async function bufferFor(tier){
        if(!buffers.has(tier)){
            const promise=fetch(`/notification-audio/${assets[tier]}`,{credentials:'same-origin',signal:AbortSignal.timeout(10000)})
                .then(r=>{if(!r.ok)throw Error('Audio asset unavailable');return r.arrayBuffer();})
                .then(b=>context.decodeAudioData(b));
            buffers.set(tier,promise);promise.catch(()=>buffers.delete(tier));
        }
        return buffers.get(tier);
    }
    function eligible(item){return sameAccount()&&!paused&&pending.has(item.event)&&!acked().has(item.event)&&!chatMuted(item);}
    async function play(item){
        if(!eligible(item))return false;
        const session={item,interrupted:false,started:false,background:!foreground(),stop:()=>{}};
        active=session;
        function started(){session.started=true;session.background=!foreground();if(session.background&&item.tier==='critical')markBackground(item.event);permissionBlocked=false;audioReady=true;}
        try{
            if(context?.state==='running'){
                let buffer;
                try{buffer=await bufferFor(item.tier);}catch{}
                if(buffer){
                    if(!eligible(item)||session.interrupted)return false;
                    const source=context.createBufferSource();source.buffer=buffer;source.connect(context.destination);
                    await new Promise((resolve,reject)=>{
                        let timeout;const done=()=>{clearTimeout(timeout);resolve();};
                        session.stop=()=>{try{source.stop();}catch{}done();};source.onended=done;
                        try{source.start();started();timeout=setTimeout(()=>{session.interrupted=true;session.stop();},Math.max(1000,buffer.duration*1000+3000));}catch(e){reject(e);}
                    }).finally(()=>source.disconnect());
                    return session.started&&!session.interrupted;
                }
            }
            // HTML media fallback for unsupported Web Audio or a decode failure.
            if(!eligible(item)||session.interrupted)return false;
            const audio=new Audio(`/notification-audio/${assets[item.tier]}`);
            await new Promise((resolve,reject)=>{
                let timeout;const done=()=>{clearTimeout(timeout);resolve();};
                session.stop=()=>{audio.pause();done();};audio.onended=done;audio.onerror=()=>{clearTimeout(timeout);reject(Error('Audio asset unavailable'));};
                timeout=setTimeout(()=>{session.interrupted=true;session.stop();},12000);
                audio.play().then(()=>{clearTimeout(timeout);if(session.interrupted){audio.pause();done();return;}started();timeout=setTimeout(()=>{session.interrupted=true;session.stop();},Number.isFinite(audio.duration)?audio.duration*1000+3000:90000);}).catch(error=>{clearTimeout(timeout);reject(error);});
            });
            return session.started&&!session.interrupted;
        }catch(error){
            // Network/decode/media errors are not autoplay permission failures.
            permissionBlocked=error?.name==='NotAllowedError';if(permissionBlocked)audioReady=false;
            retryAt=Date.now()+5000;return false;
        }
        finally{if(active===session)active=null;}
    }
    async function flush(){
        if(flushing||!sameAccount()||paused||Date.now()<retryAt||(permissionBlocked&&!audioReady&&!foreground()))return;
        const item=[...pending.values()].filter(x=>eligible(x)&&(!x.retryAt||Date.now()>=x.retryAt)).sort((a,b)=>Number(!!a.played)-Number(!!b.played)||rank[b.tier]-rank[a.tier]||a.issued_at_ms-b.issued_at_ms)[0];
        if(!item)return;
        flushing=true;
        const run=async()=>{
            if(!eligible(item))return;
            const complete=await play(item);
            if(complete&&eligible(item)){
                if(item.tier==='critical'&&!foreground()){item.played=true;item.retryAt=Date.now()+10000;}
                else remember(item.event);
            }else if(eligible(item))item.retryAt=Date.now()+1000;
        };
        try{if(navigator.locks?.request)await navigator.locks.request(prefix+'sound-v4',{ifAvailable:true},lock=>lock?run():undefined);else await run();}
        catch{retryAt=Date.now()+1000;}finally{flushing=false;}
    }
    function consumeEvents(events){
        if(!Array.isArray(events))return; // A transport failure must not discard pending alerts.
        const current=new Set(events.map(item=>item.event));const done=acked();
        for(const [id] of pending)if(!current.has(id)||done.has(id))pending.delete(id);
        if(active&&(!current.has(active.item.event)||done.has(active.item.event)))stopActive();
        for(const item of events){
            const age=Date.now()+offset-Number(item.issued_at_ms);
            if(typeof item.event!=='string'||!Object.hasOwn(assets,item.tier)||!Number.isFinite(age)||age>(item.tier==='critical'?86400000:300000)||Number(item.issued_at_ms)<baseline||done.has(item.event))continue;
            if(chatMuted(item)){remember(item.event);continue;}
            if(!pending.has(item.event))pending.set(item.event,item);
        }
        if(active&&[...pending.values()].some(x=>!x.played&&rank[x.tier]>rank[active.item.tier]))stopActive();
    }
    function enterWebsite(){
        if(!sameAccount()||!foreground())return;
        // A critical alert that has actually started on this device can stop when the recipient returns.
        // An alert not yet played (autoplay blocked/offline) must still get its first audible delivery.
        const heard=new Set([...backgroundHeard,...list(backgroundKey)]);
        for(const id of heard)remember(id);
        if(active?.item.tier==='critical'&&heard.has(active.item.event))stopActive();
        wake();
    }
    function observe(channel,id,notification){
        if(!Number.isSafeInteger(id)||id<=0||!notification)return;
        const key=prefix+'cursor-v4.'+channel;let old=cursors.get(key);
        if(old===undefined){try{old=Number(sessionStorage.getItem(key))||0;}catch{old=0;}}
        if(id<=old)return;cursors.set(key,id);try{sessionStorage.setItem(key,String(id));}catch{}
        if(old>0)window.dispatchEvent(new CustomEvent('tabangnow:notification-received',{detail:notification}));
    }
    function handlePayload(payload){
        if(!sameAccount()||String(payload?.user_id)!==userId){stop();return;}
            const serverTime=Date.parse(payload.server_time);if(Number.isFinite(serverTime))offset=serverTime-Date.now();
            const data=payload.data||{};
            observe('ordinary',Number(data.latest_notification_id),data.notification);
            observe('emergency',Number(data.latest_emergency_notification_id),data.emergency_notification);
            // Fallback uses existing notification events only when the transport queue is unavailable.
            const events=Array.isArray(data.audio_delivery_events)?data.audio_delivery_events:Array.isArray(data.audio_events)?data.audio_events.filter(x=>x.tier!=='silent').map(x=>({...x,subject_id:x.id,issued_at_ms:Number(x.issued_at_ms)})):null;
            consumeEvents(events);
            // Do not advance catch-up time past a still-unplayed event (reload/crash recovery).
            const earliest=[...pending.values()].reduce((n,x)=>Math.min(n,Number(x.issued_at_ms)),Date.now()+offset);
            save(visitKey,earliest-1);void flush();
    }
    function wake(){if(!sameAccount()||paused)return;if(worker){try{worker.postMessage({type:'poll'});}catch{worker.terminate();worker=undefined;startFallback();}}else void poll();void flush();}
    function stopTransport(){clearInterval(timer);timer=undefined;worker?.terminate();worker=undefined;pollController?.abort();}
    function startFallback(){clearInterval(timer);timer=setInterval(()=>{void poll();void flush();},5000);void poll();}
    function startTransport(){
        stopTransport();
        if(typeof Worker==='function'){
            try {
                const candidate=new Worker(new URL('./notification-pulse-worker.js',import.meta.url),{type:'module'});
                worker=candidate;
                const failed=()=>{if(worker!==candidate)return;candidate.terminate();worker=undefined;if(sameAccount()&&!paused)startFallback();};
                candidate.onerror=failed;candidate.onmessageerror=failed;
                candidate.onmessage=({data})=>{
                    if(worker!==candidate||paused||!sameAccount()){if(!sameAccount())stop();return;}
                    if(data?.type==='stop'){stop();return;}
                    if(data?.type==='payload')handlePayload(data.payload);
                    if(data?.type==='tick')void flush();
                };
                candidate.postMessage({type:'start',url:pulseUrl,userId});
                return;
            }catch{worker=undefined;}
        }
        startFallback();
    }
    async function poll(){
        if(busy||paused||!sameAccount())return;busy=true;pollController=new AbortController();
        const deadline=setTimeout(()=>pollController?.abort(),10000);
        try{
            const response=await fetch(pulseUrl,{credentials:'same-origin',cache:'no-store',signal:pollController.signal,headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
            if([401,403,419].includes(response.status)||response.redirected){stop();return;}
            if(!response.ok||!response.headers.get('content-type')?.includes('application/json'))return;
            handlePayload(await response.json());
        }catch{}finally{clearTimeout(deadline);busy=false;pollController=null;}
    }
    function quietChat(ids){const wanted=new Set(ids.map(Number));for(const [id,item] of pending)if(item.channel==='chat'&&wanted.has(Number(item.subject_id)))remember(id);if(active?.item.channel==='chat'&&wanted.has(Number(active.item.subject_id)))stopActive();}
    window.addEventListener('tabangnow:chat-read',e=>{if(String(e.detail?.user)===userId)quietChat(e.detail.ids||[]);});
    window.addEventListener('tabangnow:chat-sound-preference',e=>{if(String(e.detail?.user)===userId&&e.detail.muted){for(const [id,item] of pending)if(item.channel==='chat')remember(id);if(active?.item.channel==='chat')stopActive();}});
    document.addEventListener('toggle',e=>{if(e.target?.matches?.('.tn-notification-menu')&&e.target.open){enterWebsite();}} ,true);
    window.addEventListener('storage',e=>{if(e.key===ackKey){const done=acked();for(const [id] of pending)if(done.has(id))pending.delete(id);if(active&&done.has(active.item.event))stopActive();}});
    for(const event of ['pointerdown','pointerup','keydown','touchend'])document.addEventListener(event,unlockAudio,{capture:true,passive:true});
    document.addEventListener('visibilitychange',()=>{if(!document.hidden)enterWebsite();else{if(active?.item.tier==='critical'&&active.started){active.background=true;markBackground(active.item.event);}wake();}});
    window.addEventListener('focus',enterWebsite);
    window.addEventListener('blur',()=>{if(active?.item.tier==='critical'&&active.started){active.background=true;markBackground(active.item.event);}});
    function stop(){stopped=true;stopTransport();stopActive();pending.clear();if(context&&context.state!=='closed')void context.close().catch(()=>{});}
    window.addEventListener('pagehide',()=>{paused=true;stopTransport();stopActive();});
    window.addEventListener('pageshow',e=>{if(e.persisted&&!stopped){paused=false;start();enterWebsite();}});
    document.addEventListener('livewire:navigated',()=>{if(!sameAccount())stop();else{enterWebsite();}});
    function start(){startTransport();if(foreground())enterWebsite();}
    window.addEventListener('online',wake);
    document.addEventListener('freeze',()=>{paused=true;stopTransport();stopActive();});
    document.addEventListener('resume',()=>{if(!stopped&&paused){paused=false;start();}});
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();
