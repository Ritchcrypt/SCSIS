@php $staffChatDirectory = app(\App\Http\Controllers\StaffChatController::class)->directory(auth()->user()); @endphp
<div id="tn-staff-chat" data-directory="{{ json_encode($staffChatDirectory, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}" data-user="{{ (int) auth()->id() }}" data-base="{{ url('/staff-chat') }}" data-csrf="{{ csrf_token() }}">
    <button type="button" data-chat-toggle aria-label="Staff messages" aria-expanded="false" aria-controls="tn-chat-panel" title="Staff messages" class="tn-chat-toggle relative inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-700 shadow-sm transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-200">
        <svg class="tn-chat-symbol" viewBox="0 0 28 28" width="25" height="25" aria-hidden="true" focusable="false">
            <path d="M11 4.5h9.5a5 5 0 0 1 5 5v5a5 5 0 0 1-5 5h-2l-4 3v-3H11a5 5 0 0 1-5-5v-5a5 5 0 0 1 5-5Z" fill="#38bdf8"/>
            <path d="M7.5 6.5h9a5.5 5.5 0 0 1 5.5 5.5v3.5a5.5 5.5 0 0 1-5.5 5.5h-7l-5 3v-5A5.5 5.5 0 0 1 2 14.5V12a5.5 5.5 0 0 1 5.5-5.5Z" fill="#0d9488" stroke="#0f766e" stroke-width=".7"/>
            <circle cx="8" cy="14" r="1.25" fill="white"/><circle cx="12" cy="14" r="1.25" fill="white"/><circle cx="16" cy="14" r="1.25" fill="white"/>
            <circle cx="23" cy="5" r="3" fill="#f59e0b" stroke="white" stroke-width="1.3"/>
        </svg>
        <span data-chat-badge hidden class="tn-chat-badge"></span>
    </button>
    <section id="tn-chat-panel" data-chat-panel hidden aria-label="Private staff messages" class="tn-chat-panel">
        <div class="tn-chat-heading">
            <div><strong>Staff messages</strong><small>Admin · DERU · Official</small></div>
            <button type="button" data-chat-sound class="tn-chat-sound" aria-pressed="true" title="Toggle incoming chat sound" aria-label="Toggle incoming chat sound">Sound on</button>
        </div>
        <div data-chat-status role="status" class="tn-chat-status" hidden></div>
        <div data-chat-contacts class="tn-chat-contacts">
            <label for="tn-chat-search" class="tn-chat-hint">Search contacts</label>
            <input id="tn-chat-search" type="search" data-chat-search class="tn-chat-search" aria-label="Search staff contacts" autocomplete="off">
            <div data-chat-list></div>
        </div>
        <div data-chat-thread class="tn-chat-thread" hidden>
            <div class="tn-chat-peer"><button type="button" data-chat-back aria-label="Back to contacts">&#8592;</button><span data-chat-peer-avatar class="tn-chat-avatar" aria-hidden="true"></span><div class="tn-chat-peer-label"><strong data-chat-name></strong><small data-chat-role></small></div><button type="button" data-chat-delete class="tn-chat-delete" aria-label="Delete conversation" title="Delete conversation"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 6h18M8 6V4h8v2M5 6l1 14h12l1-14M10 10v6M14 10v6"/></svg></button></div>
            <div data-chat-delete-confirm class="tn-chat-delete-confirm" hidden role="group" aria-label="Confirm conversation deletion"><span>Delete this conversation from your account? The other person's copy stays.</span><button type="button" data-chat-delete-cancel>Cancel</button><button type="button" data-chat-delete-yes>Delete</button></div>
            <div data-chat-history class="tn-chat-history" role="region" aria-label="Conversation">
                <button type="button" data-chat-older hidden class="tn-chat-older">Load earlier messages</button>
                <div data-chat-messages class="tn-chat-messages"></div>
            </div>
            <div data-chat-typing class="tn-chat-typing" role="status" hidden></div>
            <div data-chat-retrybox class="tn-chat-retrybox" hidden><span data-chat-retrytext></span><button type="button" data-chat-retry>Retry</button><button type="button" data-chat-discard>Dismiss</button></div>
            <form data-chat-form class="tn-chat-form"><label for="tn-chat-message" class="sr-only">Message</label><textarea id="tn-chat-message" data-chat-input aria-label="Message" maxlength="2000" rows="2" required></textarea><button type="submit" data-chat-send>Send</button></form>
        </div>
    </section>
</div>
<style>
#tn-staff-chat{position:relative;z-index:111;flex-shrink:0}
#tn-staff-chat [hidden]{display:none!important}
#tn-staff-chat .tn-chat-toggle{cursor:pointer}
#tn-staff-chat .tn-chat-symbol{transition:transform .18s ease;flex-shrink:0}
#tn-staff-chat .tn-chat-toggle:hover .tn-chat-symbol{transform:translateY(-1px) scale(1.1)}
#tn-staff-chat .tn-chat-toggle[aria-expanded="true"]{box-shadow:0 0 0 2px rgba(13,148,136,.35)}
@media(prefers-reduced-motion:reduce){#tn-staff-chat .tn-chat-symbol{transition:none;transform:none!important}}
#tn-staff-chat .tn-chat-badge{position:absolute;top:-7px;right:-7px;min-width:20px;height:20px;padding:0 4px;border-radius:20px;background:#dc2626;color:white;font-size:11px;font-weight:800;display:flex;align-items:center;justify-content:center}
#tn-staff-chat .tn-chat-panel{--chat-bg:#fff;--chat-fg:#15243a;--chat-muted:#526174;--chat-line:#d9e1e9;--chat-soft:#f1f5f7;--chat-accent:#245a57;--chat-own:#dceee9;position:fixed;right:2rem;top:4.5rem;bottom:auto;z-index:120;color:var(--chat-fg);background:var(--chat-bg);border:1px solid var(--chat-line);border-radius:16px;box-shadow:0 14px 46px rgba(15,23,42,.22);font-size:14px;text-align:left}
.dark #tn-staff-chat .tn-chat-panel,[data-theme="dark"] #tn-staff-chat .tn-chat-panel{--chat-bg:#182432;--chat-fg:#e6eef7;--chat-muted:#aebdce;--chat-line:#3b4b5d;--chat-soft:#253545;--chat-accent:#23756a;--chat-own:#244b48}
#tn-staff-chat .tn-chat-panel{box-sizing:border-box;width:24rem;max-width:calc(100vw - 2rem);height:420px;max-height:calc(100vh - 5.5rem);max-height:calc(100dvh - 5.5rem);display:flex;flex-direction:column;overflow:hidden}
@media(max-width:640px){#tn-staff-chat .tn-chat-panel{right:1rem}}
#tn-staff-chat .tn-chat-heading{display:flex;justify-content:space-between;align-items:center;background:var(--chat-bg);color:var(--chat-fg);border-bottom:1px solid var(--chat-line);padding:12px 16px;flex-shrink:0}
#tn-staff-chat strong{font-weight:750}#tn-staff-chat small{display:block;font-size:11px;opacity:.85}
#tn-staff-chat .tn-chat-peer [data-chat-back]{display:inline-flex;align-items:center;justify-content:center;box-sizing:border-box;flex:0 0 32px;width:32px;height:32px;padding:0;border-radius:8px;font-size:24px;line-height:1;cursor:pointer}
#tn-staff-chat .tn-chat-peer button:hover{background:var(--chat-soft)}
#tn-staff-chat .tn-chat-status{padding:8px 12px;color:var(--chat-muted);border-bottom:1px solid var(--chat-line);font-size:12px}
#tn-staff-chat .tn-chat-contacts{padding:12px;overflow:auto;flex:1;min-height:0;overscroll-behavior:contain;scrollbar-gutter:stable}#tn-staff-chat .tn-chat-hint{color:var(--chat-muted);font-size:12px;margin:0 0 12px}
#tn-staff-chat .tn-chat-search{display:block;width:100%;margin-bottom:8px;padding:8px 10px;border:1px solid var(--chat-line);border-radius:9px;background:var(--chat-bg);color:var(--chat-fg);font-size:13px}#tn-staff-chat .tn-chat-person{display:flex;align-items:center;gap:10px;width:100%;text-align:left;padding:11px 8px;border-bottom:1px solid var(--chat-line);cursor:pointer;border-radius:8px;color:var(--chat-fg)}
#tn-staff-chat .tn-chat-person:hover{background:var(--chat-soft)}#tn-staff-chat .tn-chat-avatar{display:grid;place-items:center;width:36px;height:36px;flex-shrink:0;border-radius:50%;background:var(--chat-soft);font-weight:800}#tn-staff-chat .tn-chat-person-label{min-width:0;flex:1;overflow-wrap:anywhere}#tn-staff-chat .tn-chat-person-label small{color:var(--chat-muted)}
#tn-staff-chat .tn-chat-unread{font-size:11px;border-radius:12px;background:#dc2626;color:#fff;padding:3px 7px;font-weight:700}
#tn-staff-chat .tn-chat-thread{display:flex;flex:1;min-height:0;flex-direction:column}#tn-staff-chat .tn-chat-peer{display:flex;align-items:center;gap:8px;padding:8px 12px;border-bottom:1px solid var(--chat-line);flex-shrink:0}#tn-staff-chat .tn-chat-peer small{color:var(--chat-muted)}
#tn-staff-chat .tn-chat-history{flex:1;min-height:0;overflow:auto;padding:12px;overscroll-behavior:contain}#tn-staff-chat .tn-chat-messages{display:flex;flex-direction:column;gap:9px}#tn-staff-chat .tn-chat-message{max-width:86%;align-self:flex-start;padding:8px 11px;border-radius:13px 13px 13px 3px;background:var(--chat-soft);color:var(--chat-fg);overflow-wrap:anywhere;white-space:pre-wrap}#tn-staff-chat .tn-chat-message.own{align-self:flex-end;background:var(--chat-own);border-radius:13px 13px 3px 13px}#tn-staff-chat .tn-chat-time{display:block;color:var(--chat-muted);font-size:10px;margin-top:4px;white-space:normal}
#tn-staff-chat .tn-chat-older{display:block;margin:0 auto 12px;padding:6px 10px;border:1px solid var(--chat-line);border-radius:8px;font-size:12px;color:var(--chat-muted);cursor:pointer}
#tn-staff-chat .tn-chat-form{display:flex;gap:8px;align-items:flex-end;padding:10px;border-top:1px solid var(--chat-line);flex-shrink:0}#tn-staff-chat textarea{min-width:0;flex:1;resize:none;border:1px solid var(--chat-line);border-radius:9px;padding:8px;background:var(--chat-bg);color:var(--chat-fg);font-size:14px}#tn-staff-chat .tn-chat-form button{background:var(--chat-accent);color:#fff;padding:10px 13px;border-radius:9px;font-weight:700;cursor:pointer}#tn-staff-chat button:disabled{opacity:.5;cursor:not-allowed}#tn-staff-chat button:focus-visible{outline:2px solid #38bdf8;outline-offset:2px}
#tn-staff-chat .tn-chat-sound,#tn-staff-chat .tn-chat-retrybox button{border:1px solid var(--chat-line);color:var(--chat-fg);background:var(--chat-soft);padding:5px 8px;border-radius:7px;font-size:11px;font-weight:650;cursor:pointer}
#tn-staff-chat .tn-chat-person-label .tn-chat-preview{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:100%;margin-top:3px}
#tn-staff-chat .tn-chat-avatar{position:relative}#tn-staff-chat .tn-chat-avatar img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;border-radius:50%;border:0;box-shadow:none}#tn-staff-chat .tn-chat-avatar img[hidden]{display:none!important}#tn-staff-chat .tn-chat-presence{position:absolute;right:-2px;bottom:-2px;width:11px;height:11px;border:2px solid var(--chat-bg);border-radius:50%;background:var(--chat-muted)}#tn-staff-chat .tn-chat-presence.online{background:#16a34a}
#tn-staff-chat .tn-chat-date{text-align:center;font-size:11px;color:var(--chat-muted);padding:5px 0}
#tn-staff-chat .tn-chat-typing{color:var(--chat-muted);font-size:11px;padding:3px 12px;flex-shrink:0}
#tn-staff-chat .tn-chat-retrybox{display:flex;align-items:center;gap:6px;padding:6px 10px;border-top:1px solid var(--chat-line);font-size:11px;color:var(--chat-muted);flex-shrink:0}#tn-staff-chat .tn-chat-retrybox span{flex:1;min-width:0}
#tn-staff-chat .tn-chat-peer-label{flex:1 1 0;min-width:0;overflow:hidden}
#tn-staff-chat .tn-chat-peer-label :is(strong,small){display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
#tn-staff-chat .tn-chat-peer [data-chat-delete]{display:inline-flex;align-items:center;justify-content:center;box-sizing:border-box;flex:0 0 34px;width:34px;height:34px;margin:0;padding:0;border:1px solid var(--chat-line);border-radius:8px;color:var(--chat-fg);background:transparent;line-height:1;cursor:pointer}
#tn-staff-chat .tn-chat-peer [data-chat-delete] svg{display:block;flex:none;width:18px;height:18px;pointer-events:none}
#tn-staff-chat .tn-chat-peer [data-chat-delete]:hover{background:var(--chat-soft);border-color:var(--chat-muted)}
#tn-staff-chat .tn-chat-peer [data-chat-delete]:disabled{cursor:not-allowed!important}
#tn-staff-chat .tn-chat-delete-confirm{display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:10px 12px;border-bottom:1px solid var(--chat-line);font-size:12px}
#tn-staff-chat .tn-chat-delete-confirm span{flex-basis:100%}#tn-staff-chat .tn-chat-delete-confirm button{border:1px solid var(--chat-line);border-radius:7px;padding:5px 10px}#tn-staff-chat [data-chat-delete-yes]{color:#b91c1c}
</style>
<script>
(() => {
    if (window.__tnStaffChatInstalled) return;
    window.__tnStaffChatInstalled = true;
    let dispose = () => {};
    // Tab-memory only: no private message drafts stored on disk or in browser storage.
    let state = {owner:null, drafts:new Map(), pending:new Map(), histories:new Map(), contacts:[], sound:true};
    function resetState(owner=null) {
        state={owner,drafts:new Map(),pending:new Map(),histories:new Map(),contacts:[],sound:true};
    }
    function uuid() {
        if (globalThis.crypto?.randomUUID) return crypto.randomUUID();
        const b=crypto.getRandomValues(new Uint8Array(16)); b[6]=(b[6]&15)|64;b[8]=(b[8]&63)|128;
        const h=Array.from(b,x=>x.toString(16).padStart(2,'0')).join('');
        return h.slice(0,8)+'-'+h.slice(8,12)+'-'+h.slice(12,16)+'-'+h.slice(16,20)+'-'+h.slice(20);
    }
    function mount() {
        const root = document.getElementById('tn-staff-chat');
        if (!root) {resetState(); return;}
        if (root.dataset.ready) return;
        if(state.owner!==root.dataset.user) resetState(root.dataset.user);
        const memory=state;
        root.dataset.ready = '1';
        const get = name => root.querySelector('[data-chat-' + name + ']');
        const $ = Object.fromEntries(['toggle','badge','panel','status','contacts','list','search','thread','back','peer-avatar','name','role','history','messages','older','form','input','send','sound','typing','retrybox','retrytext','retry','discard','delete','delete-confirm','delete-cancel','delete-yes'].map(n => [n,get(n)]));
        const lifetime = new AbortController();
        let seed = [];
        try { seed = JSON.parse(root.dataset.directory || '[]'); } catch (_) {}
        const cached = new Map(memory.contacts.map(person => [person.id,person]));
        // The server-rendered allowlist wins over old tab memory (including deactivated users).
        let contacts = seed.map(person => ({...person,...(cached.get(person.id)||{}),name:person.name,role:person.role,photo_url:person.photo_url,online:person.online}));
        memory.contacts = contacts;
        let contactBusy = false;
        let mode = 'closed', peer = null, rows = new Map(), hasMore = false, loadedOlder = false, busy = false, sending = false, blocked = false, deleting = false, revision = 0, unread = contacts.reduce((sum, person) => sum + Number(person.unread || 0), 0);
        const valid = () => !lifetime.signal.aborted && root.isConnected && memory===state;
        const visible = () => valid() && document.visibilityState === 'visible';
        const on = (el,event,fn) => el.addEventListener(event,fn,{signal:lifetime.signal});
        let lastTyping=0, typingTimer=null, typingPeer=null;
        function soundUi(){
            try { const saved=localStorage.getItem('tabangnow.chat.muted.'+memory.owner); if(saved!==null)memory.sound=saved!=='1'; } catch(_){}
            $.sound.textContent=memory.sound?'Sound on':'Sound off'; $.sound.setAttribute('aria-pressed',String(memory.sound));
        }
        function syncComposer(){const p=peer&&memory.pending.get(peer.id);$.input.readOnly=!!p;$.send.disabled=!!p||sending||blocked;$.retrybox.hidden=!p||sending;$.retrytext.textContent=p?'Delivery not confirmed. Retry safely.':'';$.retry.disabled=sending||blocked;$.discard.disabled=sending||blocked;}
        function saveDraft(){if(peer&&!memory.pending.has(peer.id)){const text=$.input.value;if(text)memory.drafts.set(peer.id,text);else memory.drafts.delete(peer.id);}}
        function setTyping(id, value){if(!id||blocked||!valid())return;request('/'+id+'/typing','POST',{typing:value}).catch(()=>{});}
        function stopTyping(){clearTimeout(typingTimer);if(typingPeer)setTyping(typingPeer,false);typingPeer=null;lastTyping=0;}
        function updateTyping(){if(!peer||!visible()||mode!=='open'||!$.input.value.trim()||sending||blocked){stopTyping();return;}const id=peer.id;typingPeer=id;if(Date.now()-lastTyping>=4000){lastTyping=Date.now();setTyping(id,true);}clearTimeout(typingTimer);typingTimer=setTimeout(stopTyping,6500);}
        function peerStatus(p){return p.role+' · '+(p.online===null?'Status unavailable':p.online?'Online':'Offline');}
        const error = message => { $.status.textContent = message || ''; $.status.hidden = !message; };
        const node = (tag,cls,text) => { const n=document.createElement(tag); if(cls)n.className=cls; if(text!==undefined)n.textContent=text; return n; };
        function updateBadge() {
            const text = unread > 99 ? '99+' : String(unread);
            $.badge.textContent = text; $.badge.hidden = unread===0;
            $.toggle.setAttribute('aria-label', 'Staff messages' + (unread ? ', '+unread+' unread' : ''));
        }
        function setMode(next) {
            if(next!=='open'){saveDraft();stopTyping();$.typing.hidden=true;}
            mode=next; $.panel.hidden=next!=='open';
            $.toggle.setAttribute('aria-expanded',String(next==='open'));
            if(next==='open') {
                if(blocked){error('Session or access expired. Reload the page to sign in again.');return;}
                // Notification audio is unlocked by the shared pointerdown/keydown listener.
                document.getElementById('notificationBackdrop')?.closest('details')?.removeAttribute('open');
                if (!peer) renderContacts();
                tick();
            }
        }
        async function request(path, method='GET', body) {
            const requestAbort = new AbortController();
            const cancel = () => requestAbort.abort();
            lifetime.signal.addEventListener('abort',cancel,{once:true});
            if(lifetime.signal.aborted)cancel();
            const timeout = setTimeout(cancel,method==='GET'?8000:15000);
            try {
            const response = await fetch(root.dataset.base + path, {
                method, credentials:'same-origin', cache:'no-store', signal:requestAbort.signal,
                headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':root.dataset.csrf},
                ...(body===undefined ? {} : {body:JSON.stringify(body)})
            });
            if (!valid()) throw new Error('Chat closed.');
            if ([401,403,419].includes(response.status) || response.redirected) {
                blocked=true; contacts=[]; memory.contacts=[]; unread=0; updateBadge(); memory.drafts.clear();memory.pending.clear();memory.histories.clear(); rows.clear(); $.messages.replaceChildren(); $.list.replaceChildren(); $.input.value=''; $.send.disabled=true;$.retrybox.hidden=true;$.typing.hidden=true;
                throw new Error('Session or access expired. Reload the page to sign in again.');
            }
            if (response.status===503) { throw new Error('Staff chat is temporarily unavailable. Retrying…'); }
            if (response.status===409) throw new Error('Retry conflict. Dismiss the pending message and check the conversation.');
            if (response.status===429) throw new Error('Please wait before trying again.');
            if (response.status===404) throw new Error('This staff member is no longer available.');
            if (!response.ok) throw new Error('Message request failed. Please retry.');
            const data = await response.json();
            if(blocked || !valid())throw new Error('Chat closed.');
            return data;
            } catch(e) {
                if(e.name==='AbortError' && valid())throw new Error('Chat connection timed out. Retrying…');
                throw e;
            } finally {
                clearTimeout(timeout);
                lifetime.signal.removeEventListener('abort',cancel);
            }
        }
        function fillAvatar(avatar, person, presence=false) {
            const initials=person.name.trim().slice(0,2).toUpperCase();
            const signature=JSON.stringify([person.id,initials,person.photo_url,presence?person.online:null]);
            if(avatar.dataset.avatarSignature===signature)return;
            avatar.dataset.avatarSignature=signature;
            avatar.replaceChildren(node('span','',initials));
            if(person.photo_url){
                try{
                    const url=new URL(person.photo_url,location.origin);
                    if(url.origin===location.origin){
                        const img=document.createElement('img'); img.alt=''; img.hidden=true;
                        img.addEventListener('load',()=>{img.hidden=false;},{once:true});
                        img.addEventListener('error',()=>img.remove(),{once:true});
                        img.src=url.href; avatar.append(img);
                    }
                }catch(e){/* retain initials */}
            }
            if(presence){const dot=node('span','tn-chat-presence'+(person.online?' online':''));dot.setAttribute('aria-hidden','true');avatar.append(dot);}
        }
        let contactSignature=null;
        function renderContacts() {
            const fragment=document.createDocumentFragment();
            const term=$.search.value.trim().toLowerCase();
            const matches=contacts.filter(person=>[person.name,person.role].some(value=>String(value||'').toLowerCase().includes(term)));
            const signature=JSON.stringify([matches,contacts.length,[...memory.pending.keys()]]);
            if(signature===contactSignature)return;
            contactSignature=signature;
            if(!matches.length)fragment.append(node('p','tn-chat-hint',contacts.length?'No matching staff contacts.':'No other active staff accounts available.'));
            matches.forEach(person=>{
                const b=node('button','tn-chat-person'); b.type='button';
                const avatar=node('span','tn-chat-avatar'); fillAvatar(avatar,person,true); b.append(avatar);
                const label=node('span','tn-chat-person-label'); label.append(node('strong','',person.name),node('small','',peerStatus(person)));
                if(person.preview)label.append(node('small','tn-chat-preview',(person.preview_mine?'You: ':'')+person.preview));
                if(memory.pending.has(person.id))label.append(node('small','tn-chat-preview','Delivery not confirmed'));
                b.append(label);
                if(person.unread)b.append(node('span','tn-chat-unread',String(person.unread)));
                b.addEventListener('click',()=>select(person)); fragment.append(b);
            });
            $.list.replaceChildren(fragment);
        }
        function renderMessages(scrollBottom=false, preserve=false) {
            const oldHeight=$.history.scrollHeight, oldTop=$.history.scrollTop;
            const atBottom=oldHeight-oldTop-$.history.clientHeight<45;
            const fragment=document.createDocumentFragment();
            if(!rows.size)fragment.append(node('p','tn-chat-hint',peer&&!memory.histories.has(peer.id)?'Loading conversation…':'No messages yet. Start a conversation.'));
            let lastDate='';
            [...rows.values()].sort((a,b)=>a.id-b.id).forEach(m=>{
                const stamp=new Date(m.created_at);const date=Number.isNaN(stamp.valueOf())?'':stamp.toLocaleDateString([], {year:'numeric',month:'short',day:'numeric'});
                if(date&&date!==lastDate){fragment.append(node('div','tn-chat-date',date));lastDate=date;}
                const b=node('div','tn-chat-message'+(m.mine?' own':''),m.body);
                const formatted=Number.isNaN(stamp.valueOf())?'':stamp.toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});
                b.append(node('span','tn-chat-time',formatted+(m.mine?(m.read?' · Read':' · Sent'):''))); fragment.append(b);
            });
            $.messages.replaceChildren(fragment); $.older.hidden=!hasMore;
            if(scrollBottom || (atBottom&&!preserve))$.history.scrollTop=$.history.scrollHeight;
            else if(preserve)$.history.scrollTop=oldTop+($.history.scrollHeight-oldHeight);
            else $.history.scrollTop=oldTop;
        }
        function select(person) {
            if(sending||deleting)return;
            saveDraft();stopTyping();$.typing.hidden=true; $['delete-confirm'].hidden=true;
            revision++; peer=person;
            const saved=memory.histories.get(person.id); rows=saved?.rows||new Map(); loadedOlder=!!saved?.loadedOlder; hasMore=!!saved?.hasMore;
            $.contacts.hidden=true; $.thread.hidden=false; $.name.textContent=person.name; $.name.title=person.name; fillAvatar($['peer-avatar'],person); $.role.textContent=peerStatus(person); $.input.value=memory.pending.get(person.id)?.body||memory.drafts.get(person.id)||''; syncComposer(); error(''); renderMessages(true); tick(); $.input.focus();
        }
        function back() {
            if(sending||deleting)return;
            saveDraft();stopTyping();$.typing.hidden=true; $['delete-confirm'].hidden=true;
            revision++; peer=null; rows=new Map(); loadedOlder=false; hasMore=false; $.messages.replaceChildren(); $.input.value=''; $.thread.hidden=true; $.contacts.hidden=false; error(''); renderContacts(); tick();
        }
        async function markRead(id, snapshot, version) {
            if(!visible()||mode!=='open'||peer?.id!==id||version!==revision)return;
            const incoming=snapshot.filter(m=>!m.mine&&!m.read);
            if(!incoming.length)return;
            window.dispatchEvent(new CustomEvent('tabangnow:chat-read',{detail:{user:memory.owner,ids:incoming.map(m=>m.id)}}));
            await request('/'+id+'/read','POST',{first_id:Math.min(...incoming.map(m=>m.id)),last_id:Math.max(...incoming.map(m=>m.id))});
            if(valid()&&peer?.id===id&&revision===version){
                incoming.forEach(m=>{if(rows.has(m.id))rows.get(m.id).read=true;});
                const person=contacts.find(p=>p.id===id); if(person){const n=Math.min(person.unread,incoming.length);person.unread-=n;unread=Math.max(0,unread-n);updateBadge();}
            }
        }
        async function refreshContacts() {
            if(!visible()||contactBusy||blocked)return;
            contactBusy=true;
            try {
                const result=await request('/contacts');
                if(!valid()||blocked)return;
                if(!Array.isArray(result.contacts))throw new Error('Contact refresh unavailable. Retrying…');
                contacts=result.contacts; memory.contacts=contacts; unread=result.unread; updateBadge();
                if(peer&&!contacts.some(p=>p.id===peer.id)){back();error('This staff member is no longer available.');return;}
                if(peer){peer=contacts.find(p=>p.id===peer.id)||peer;$.role.textContent=peerStatus(peer);fillAvatar($['peer-avatar'],peer);}
                renderContacts();
                if(mode==='open'&&!peer)error('');
            } catch(e){
                // Network/503/429 failures must never erase the last authorized directory.
                if(valid()&&(blocked||(mode==='open'&&!peer)))error(e.message||'Unable to refresh contacts. Retrying…');
            } finally {contactBusy=false;}
        }
        let lastContactsPoll = 0;
        async function tick() {
            if(!visible()||blocked)return;
            if (mode === 'open' || Date.now() - lastContactsPoll >= 15000) {
                lastContactsPoll = Date.now();
                void refreshContacts();
            }
            if(busy||sending||deleting||mode!=='open'||!peer)return;
            busy=true;
            const tickRevision=revision;
            try {
                const id=peer.id, version=revision;
                const data=await request('/'+id+'/messages');
                if(!valid()||peer?.id!==id||revision!==version||mode!=='open'||sending||deleting)return;
                const wasEmpty=!rows.size;
                const deletedThrough=Number(data.hidden_through_id||0);
                if(deletedThrough>Number(memory.histories.get(id)?.hiddenThrough||0)){loadedOlder=false;hasMore=false;}
                for(const key of rows.keys())if(key<=deletedThrough)rows.delete(key);
                if(!loadedOlder)hasMore=hasMore||data.has_more;
                data.messages.forEach(m=>rows.set(m.id,m));
                // Retain already loaded messages when the newest 50 change. Server deletion cursor always wins.
                memory.histories.set(id,{rows,loadedOlder,hasMore,hiddenThrough:deletedThrough});
                const pending=memory.pending.get(id);
                if(pending&&data.messages.some(m=>m.mine&&m.client_token===pending.token)){memory.pending.delete(id);memory.drafts.delete(id);$.input.value='';syncComposer();}
                $.typing.textContent=peer.name+' is typing…';$.typing.hidden=!data.typing;
                renderMessages(wasEmpty); if(!memory.pending.has(id))error(''); await markRead(id,data.messages,version);
            } catch(e){if(valid()&&(mode==='open'||blocked))error(e.message||'Unable to refresh chat.');}
            finally{busy=false;if(valid()&&!blocked&&mode==='open'&&peer&&revision!==tickRevision)void tick();}
        }
        on($.older,'click',async()=>{
            if(!peer||busy||sending||deleting||blocked||!hasMore||!rows.size)return;
            const id=peer.id,version=revision; busy=true; $.older.disabled=true;
            try{const data=await request('/'+id+'/messages?before='+Math.min(...rows.keys()));
                if(!valid()||peer?.id!==id||version!==revision||mode!=='open')return;
                loadedOlder=true;hasMore=data.has_more;for(const key of rows.keys())if(key<=Number(data.hidden_through_id||0))rows.delete(key);data.messages.forEach(m=>rows.set(m.id,m));memory.histories.set(id,{rows,loadedOlder,hasMore,hiddenThrough:Number(data.hidden_through_id||0)});renderMessages(false,true);await markRead(id,data.messages,version);
            }catch(e){if(valid())error(e.message);}finally{busy=false;$.older.disabled=false;}
        });
        async function deliver(retry=false){
            if(!peer||sending||deleting||blocked)return;
            const id=peer.id, version=revision;
            let pending=memory.pending.get(id);
            if(retry&&!pending)return;
            if(!retry){if(pending||!$.input.value.trim())return;pending={body:$.input.value.trim(),token:uuid()};memory.pending.set(id,pending);memory.drafts.set(id,pending.body);}
            sending=true;stopTyping();syncComposer();
            try{const data=await request('/'+id+'/messages','POST',{body:pending.body,client_token:pending.token});
                memory.pending.delete(id);memory.drafts.delete(id);
                if(!valid()||peer?.id!==id||version!==revision)return;
                rows.set(data.message.id,data.message);memory.histories.set(id,{rows,loadedOlder,hasMore,hiddenThrough:memory.histories.get(id)?.hiddenThrough||0});$.input.value='';renderMessages(true);error('');
            }catch(e){if(valid())error(e.message+' Delivery may already have succeeded; retry uses the same message identifier.');}
            finally{sending=false;if(valid())syncComposer();}
            tick();
        }
        on($.delete,'click',()=>{if(peer&&!sending&&!deleting)$['delete-confirm'].hidden=false;});
        on($['delete-cancel'],'click',()=>{$['delete-confirm'].hidden=true;});
        on($['delete-yes'],'click',async()=>{
            if(!peer||sending||deleting||blocked)return;
            const id=peer.id; deleting=true; revision++; stopTyping(); $.delete.disabled=true; $['delete-yes'].disabled=true; $.send.disabled=true;
            try {
                const result=await request('/'+id+'/conversation','DELETE');
                if(!valid()||peer?.id!==id)return;
                const removed=[...rows.values()].filter(m=>!m.mine&&m.id<=Number(result.hidden_through_id)).map(m=>m.id);
                window.dispatchEvent(new CustomEvent('tabangnow:chat-read',{detail:{user:memory.owner,ids:removed}}));
                for(const key of rows.keys())if(key<=Number(result.hidden_through_id))rows.delete(key);
                memory.pending.delete(id); memory.drafts.delete(id); $.input.value=''; hasMore=false;loadedOlder=false;
                memory.histories.set(id,{rows,loadedOlder,hasMore,hiddenThrough:Number(result.hidden_through_id)}); $['delete-confirm'].hidden=true; renderMessages(true); error('');
            } catch(e){if(valid())error(e.message);}
            finally {deleting=false;if(valid()){$.delete.disabled=false;$['delete-yes'].disabled=false;syncComposer();tick();}}
        });
        on($.form,'submit',e=>{e.preventDefault();deliver(false);});
        on($.retry,'click',()=>deliver(true));
        on($.discard,'click',()=>{if(!peer||sending)return;memory.pending.delete(peer.id);memory.drafts.delete(peer.id);$.input.value='';syncComposer();error('Pending retry dismissed. A previously delivered message remains in history.');tick();});
        on($.input,'input',()=>{saveDraft();updateTyping();});
        on($.sound,'click',()=>{memory.sound=!memory.sound;try{localStorage.setItem('tabangnow.chat.muted.'+memory.owner,memory.sound?'0':'1');}catch(_){}window.dispatchEvent(new CustomEvent('tabangnow:chat-sound-preference',{detail:{user:memory.owner,muted:!memory.sound}}));soundUi();});soundUi();
        on(window,'storage',soundUi);
        on($.input,'keydown',e=>{if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing){e.preventDefault();$.form.requestSubmit();}});
        on($.search,'input',renderContacts);
        on($.toggle,'click',()=>setMode(mode==='open'?'closed':'open'));
        on($.back,'click',back);
        on(document,'pointerdown',e=>{
            if(mode==='open' && !root.contains(e.target)) setMode('closed');
        });
        on(document,'keydown',e=>{
            if(e.key==='Escape' && mode==='open') {setMode('closed'); $.toggle.focus();}
        });
        // Also handle keyboard activation of the notification bell.
        const bell=document.getElementById('notificationBackdrop')?.closest('details');
        if(bell) on(bell,'toggle',()=>{if(bell.open && mode==='open')setMode('closed');});
        on(document,'visibilitychange',()=>{if(visible())tick();else stopTyping();});
        const timer=setInterval(tick,5000);
        dispose=()=>{saveDraft();clearTimeout(typingTimer);lifetime.abort();clearInterval(timer);delete root.dataset.ready;}; renderContacts(); updateBadge(); tick();
    }
    document.addEventListener('livewire:navigating',()=>{dispose();});
    document.addEventListener('livewire:navigated',mount);
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',mount,{once:true});else mount();
})();
</script>
