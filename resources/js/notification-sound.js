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
    const repeatKey = prefix + 'audio-repeat-due-v5';
    const focusKey = prefix + 'audio-focus-v5';
    const tabId = globalThis.crypto?.randomUUID?.() || `${Date.now()}-${Math.random()}`;
    const POLL_MS = 2000, REPEAT_MS = 10000, RETAIN_MS = 86400000;
    const pending = new Map();
    const localAck = new Set();
    const backgroundHeard = new Set();
    const buffers = new Map();
    const cursors = new Map();
    const startTime = Number(meta('notification-audio-start')) || Date.now();
    const load = (key, fallback) => {try {return JSON.parse(localStorage.getItem(key)) ?? fallback;} catch {return fallback;}};
    const save = (key,value) => {try {localStorage.setItem(key,JSON.stringify(value));}catch {}};
    const storedVisit = Number(load(visitKey,0));
    // New devices receive recent events; returning devices catch up to one day of retained alerts.
    const baseline = storedVisit > 0 ? Math.max(startTime-86400000, storedVisit-5000) : startTime-300000;
    let offset = startTime-Date.now(), context, active=null, busy=false, flushing=false, stopped=false, paused=false;
    let timer, worker, retryAt=0, pollController, permissionBlocked=false;
    let audioReady=false, unlocking=false, previewAudio=null;
    let bellBusy=false, bellSignature=null, bellDirty=true, bellRetryAt=0;
    let transportRetryAt=0;
    async function refreshBell(){
        if(bellBusy||!bellDirty||!sameAccount()||paused||Date.now()<bellRetryAt)return;
        const menu=document.querySelector('.tn-notification-menu');
        if(!menu||menu.querySelector('.tn-bell-panel')?.contains(document.activeElement))return;
        bellBusy=true;bellDirty=false;
        try{
            const url=new URL(pulseUrl,location.href);url.searchParams.set('bell','1');
            const response=await fetch(url,{credentials:'same-origin',cache:'no-store',signal:AbortSignal.timeout(10000),headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
            if(!response.ok||response.redirected)throw Error('Bell refresh unavailable');
            const data=await response.json();
            if(!sameAccount()||paused||String(data.user_id)!==userId||!menu.isConnected)return;
            const next=new DOMParser().parseFromString(data.bell_html,'text/html').querySelector('.tn-notification-menu');
            const panel=menu.querySelector('.tn-bell-panel'), replacement=next?.querySelector('.tn-bell-panel');
            if(!panel||!replacement)throw Error('Bell markup unavailable');
            if(panel.contains(document.activeElement)){bellDirty=true;return;}
            const scroll=panel.querySelector('.tn-bell-list')?.scrollTop||0;
            const count=next.querySelector('[data-tn-bell-count]');
            menu.querySelector('[data-tn-bell-count]')?.remove();
            if(count)menu.querySelector('summary')?.append(document.importNode(count,true));
            panel.replaceChildren(...Array.from(replacement.children,node=>document.importNode(node,true)));
            const list=panel.querySelector('.tn-bell-list');if(list)list.scrollTop=scroll;
        }catch{bellDirty=true;bellRetryAt=Date.now()+15000;}
        finally{bellBusy=false;}
    }
    const sameAccount = () => !stopped && meta('notification-user-id') === userId && meta('notification-audio-scope') === scope;
    const localForeground = () => !document.hidden && document.hasFocus();
    const anotherTabFocused = () => !localForeground() && Number(load(focusKey,{}).until)>Date.now();
    const foreground = () => localForeground() || Number(load(focusKey,{}).until)>Date.now();
    function publishFocus(){
        if(!sameAccount())return;
        if(localForeground())save(focusKey,{owner:tabId,until:Date.now()+7000});
        else if(load(focusKey,{}).owner===tabId)save(focusKey,{});
    }
    const repeatDue = id => Number(load(repeatKey,{})[id])||0;
    function setRepeat(id,due){
        const values=load(repeatKey,{});
        if(due)values[id]=due;else delete values[id];
        save(repeatKey,Object.fromEntries(Object.entries(values).filter(([,v])=>Number(v)>Date.now()-RETAIN_MS).slice(-2000)));
    }
    const list = key => {const value=load(key,[]);return Array.isArray(value)?value:[];};
    const acked = () => new Set([...localAck,...list(ackKey)]);
    function remember(event) {
        localAck.add(event); if(localAck.size>2000)localAck.delete(localAck.values().next().value);
        save(ackKey,[...acked()].slice(-2000)); pending.delete(event); backgroundHeard.delete(event);
        save(backgroundKey,list(backgroundKey).filter(id=>id!==event));
        setRepeat(event,0);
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
        previewAudio?.pause();
        const session={item,interrupted:false,started:false,background:!foreground(),stop:()=>{}};
        active=session;
        function started(){session.started=true;session.background=!foreground();if(session.background)markBackground(item.event);permissionBlocked=false;audioReady=true;}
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
            console.warn('[TabangNow Audio] playback failed:',error?.name||'Error');
            retryAt=Date.now()+5000;return false;
        }
        finally{if(active===session)active=null;}
    }
    async function flush(){
        if(flushing||!sameAccount()||paused||anotherTabFocused()||Date.now()<retryAt||(permissionBlocked&&!audioReady&&!foreground()))return;
        const item=[...pending.values()].filter(x=>eligible(x)&&Date.now()>=Math.max(x.retryAt||0,repeatDue(x.event))).sort((a,b)=>Number(!!repeatDue(a.event))-Number(!!repeatDue(b.event))||a.issued_at_ms-b.issued_at_ms||rank[b.tier]-rank[a.tier])[0];
        if(!item)return;
        flushing=true;
        let advanced=false;
        const run=async()=>{
            // Another tab may have played the event while this tab waited for the audio lock.
            if(!eligible(item)||anotherTabFocused()||repeatDue(item.event)>Date.now())return;
            if(foreground()&&list(backgroundKey).includes(item.event)){remember(item.event);advanced=true;return;}
            const complete=await play(item);
            if(complete&&eligible(item)){
                if(!foreground()&&item.tier==='critical'){item.retryAt=Date.now()+REPEAT_MS;setRepeat(item.event,item.retryAt);}
                else remember(item.event);
                advanced=true;
            }else if(eligible(item))item.retryAt=Date.now()+1000;
        };
        try{if(navigator.locks?.request)await navigator.locks.request(prefix+'sound-v4',{ifAvailable:true},lock=>lock?run():undefined);else await run();}
        catch{retryAt=Date.now()+1000;}finally{flushing=false;if(advanced)queueMicrotask(()=>void flush());}
    }
    function consumeEvents(events){
        if(!Array.isArray(events))return; // A transport failure must not discard pending alerts.
        const current=new Set(events.map(item=>item.event));const done=acked();
        for(const [id] of pending)if(!current.has(id)||done.has(id))pending.delete(id);
        if(active&&(!current.has(active.item.event)||done.has(active.item.event)))stopActive();
        for(const item of events){
            const age=Date.now()+offset-Number(item.issued_at_ms);
            if(typeof item.event!=='string'||!Object.hasOwn(assets,item.tier)||!Number.isFinite(age)||age>RETAIN_MS||Number(item.issued_at_ms)<baseline||done.has(item.event))continue;
            if(chatMuted(item)){remember(item.event);continue;}
            if(!pending.has(item.event))pending.set(item.event,item);
        }
        // New arrivals never interrupt an already-playing alert. Fresh alerts precede repeats.
    }
    function enterWebsite(){
        if(!sameAccount()||!localForeground())return;
        publishFocus();
        // Stop every previously heard background alert on return, without suppressing new arrivals.
        // An unplayed alert still gets its first audible delivery.
        const heard=new Set([...backgroundHeard,...list(backgroundKey)]);
        for(const id of heard)remember(id);
        // Resume the context following navigation/focus; normal interaction also unlocks it.
        void unlockAudio();
        if(active&&heard.has(active.item.event))stopActive();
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
            const serverTime=Number(payload.server_time_ms)||Date.parse(payload.server_time);if(Number.isFinite(serverTime))offset=serverTime-Date.now();
            const data=payload.data||{};
            observe('ordinary',Number(data.latest_notification_id),data.notification);
            observe('emergency',Number(data.latest_emergency_notification_id),data.emergency_notification);
            // A populated or empty transport queue can still be missing a current event.
            // Merge by immutable event key; canonical classification wins for current rows.
            const queue=Array.isArray(data.audio_delivery_events)?data.audio_delivery_events:null;
            const current=Array.isArray(data.audio_events)?data.audio_events:null;
            const merged=new Map((queue||[]).map(x=>[x.event,x]));
            for(const x of current||[]){
                if(x.tier==='silent')merged.delete(x.event);
                else merged.set(x.event,{...(merged.get(x.event)||{}),...x,subject_id:x.id,issued_at_ms:Number(x.issued_at_ms)});
            }
            const events=queue||current?[...merged.values()]:null;
            const signature=JSON.stringify([data.latest_notification_id,data.latest_emergency_notification_id,data.notification?.message,data.emergency_notification?.message,events?.map(x=>x.event)]);
            if(signature!==bellSignature){bellSignature=signature;bellDirty=true;}
            consumeEvents(events);
            if(bellDirty)void refreshBell();
            // Do not advance catch-up time past a still-unplayed event (reload/crash recovery).
            const earliest=[...pending.values()].reduce((n,x)=>Math.min(n,Number(x.issued_at_ms)),Date.now()+offset);
            save(visitKey,earliest-1);void flush();
    }
    function wake(){if(!sameAccount()||paused)return;if(worker){try{worker.postMessage({type:'poll'});}catch{worker.terminate();worker=undefined;startFallback();}}else void poll();void flush();}
    function stopTransport(){clearInterval(timer);timer=undefined;worker?.terminate();worker=undefined;pollController?.abort();}
    function startFallback(){clearInterval(timer);timer=setInterval(()=>{publishFocus();void poll();void flush();},POLL_MS);void poll();}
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
                    if(data?.type==='tick'){publishFocus();void flush();}
                };
                candidate.postMessage({type:'start',url:pulseUrl,userId});
                return;
            }catch{worker=undefined;}
        }
        startFallback();
    }
    async function poll(){
        if(busy||paused||!sameAccount()||Date.now()<transportRetryAt)return;busy=true;pollController=new AbortController();
        const deadline=setTimeout(()=>pollController?.abort(),10000);
        try{
            const response=await fetch(pulseUrl,{credentials:'same-origin',cache:'no-store',signal:pollController.signal,headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
            if([401,403,419].includes(response.status)||response.redirected){stop();return;}
            if(response.status===429){transportRetryAt=Date.now()+Math.max(5000,(Number(response.headers.get('Retry-After'))||15)*1000);return;}
            if(!response.ok||!response.headers.get('content-type')?.includes('application/json'))return;
            handlePayload(await response.json());
        }catch{}finally{clearTimeout(deadline);busy=false;pollController=null;}
    }
    // Chat can auto-mark a visible message read before the pulse; read state must not cancel sound.
    window.addEventListener('tabangnow:chat-read',e=>{if(String(e.detail?.user)===userId)wake();});
    window.addEventListener('tabangnow:chat-sound-preference',e=>{if(String(e.detail?.user)===userId&&e.detail.muted){for(const [id,item] of pending)if(item.channel==='chat')remember(id);if(active?.item.channel==='chat')stopActive();}});
    document.addEventListener('click',async e=>{
        const button=e.target?.closest?.('[data-tn-audio-preview]');
        if(!button||!sameAccount()||button.disabled||previewAudio)return;
        if(active||flushing){button.title='An alert is already playing';return;}
        button.disabled=true;
        const preview=new Audio(`/notification-audio/${assets.critical}`);
        previewAudio=preview;preview.volume=1;
        try{
            await preview.play();
            button.title='Code Red preview playing';
            console.info('[TabangNow Audio] local preview started');
            await new Promise(resolve=>{
                const timer=setTimeout(done,20000);
                function done(){clearTimeout(timer);preview.removeEventListener('ended',done);resolve();}
                preview.addEventListener('ended',done,{once:true});
            });
        }catch(error){
            button.title='Sound blocked or unavailable';
            console.warn('[TabangNow Audio] preview failed:',error?.name||'Error');
        }finally{preview.pause();previewAudio=null;button.disabled=false;}
    });
    document.addEventListener('toggle',e=>{if(e.target?.matches?.('.tn-notification-menu')&&e.target.open){bellDirty=true;void refreshBell();enterWebsite();}} ,true);
    window.addEventListener('storage',e=>{if(e.key===ackKey){const done=acked();for(const [id] of pending)if(done.has(id))pending.delete(id);if(active&&done.has(active.item.event))stopActive();}});
    for(const event of ['pointerdown','pointerup','keydown','touchend'])document.addEventListener(event,unlockAudio,{capture:true,passive:true});
    function leaveWebsite(){publishFocus();if(active?.started&&!foreground()){active.background=true;markBackground(active.item.event);}wake();}
    document.addEventListener('visibilitychange',()=>{if(!document.hidden&&localForeground())enterWebsite();else leaveWebsite();});
    window.addEventListener('focus',enterWebsite);
    window.addEventListener('blur',leaveWebsite);
    function stop(){if(load(focusKey,{}).owner===tabId)save(focusKey,{});stopped=true;stopTransport();stopActive();pending.clear();if(context&&context.state!=='closed')void context.close().catch(()=>{});}
    window.addEventListener('pagehide',()=>{if(load(focusKey,{}).owner===tabId)save(focusKey,{});paused=true;stopTransport();stopActive();});
    window.addEventListener('pageshow',e=>{if(e.persisted&&!stopped){paused=false;start();enterWebsite();}});
    document.addEventListener('livewire:navigated',()=>{if(!sameAccount())stop();else{enterWebsite();}});
    function start(){startTransport();if(localForeground())enterWebsite();else void unlockAudio();}
    window.addEventListener('online',wake);
    document.addEventListener('freeze',()=>{if(load(focusKey,{}).owner===tabId)save(focusKey,{});paused=true;stopTransport();stopActive();});
    document.addEventListener('resume',()=>{if(!stopped&&paused){paused=false;start();}});
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();
