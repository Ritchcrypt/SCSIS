@include('components.website-action-labels')
@php
    // Use a one-way, server-keyed scope, not the session ID or any credential.
    $tnDraftScope = auth()->check()
        ? hash_hmac('sha256', 'website-form-draft|' . auth()->id() . '|' . session()->getId(), (string) config('app.key'))
        : '';
@endphp
<div id="tn-website-draft-context" hidden data-scope="{{ $tnDraftScope }}" data-saved="{{ session('tn_saved_draft', '') }}"></div>
@verbatim
<script>
(() => {
    'use strict';
    if (window.__tnWebsiteDraftsV1) return;
    window.__tnWebsiteDraftsV1 = true;
    const storageKey = 'tn.website-drafts.v1';
    const lifetime = 2 * 60 * 60 * 1000;
    const maxBytes = 100 * 1024 * 1024; // Up to five 20 MB evidence files.
    const states = new WeakMap();
    const active = new Set();
    let context = null, dbPromise = null, initialization = Promise.resolve();
    let busy = 0;
    const encoder = new TextEncoder(), decoder = new TextDecoder();
    const hex = bytes => Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
    const random = size => crypto.getRandomValues(new Uint8Array(size));
    const randomId = () => hex(random(16));
    const fromHex = value => Uint8Array.from(value.match(/../g), part => parseInt(part, 16));
    function openDb() {
        if (!dbPromise) dbPromise = new Promise((resolve, reject) => {
            const req = indexedDB.open('tabangnow-website-drafts-v1', 1);
            req.onupgradeneeded = () => {
                const store = req.result.createObjectStore('drafts', {keyPath: 'key'});
                store.createIndex('owner', 'owner');
                store.createIndex('expires', 'expires');
            };
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
            req.onblocked = () => reject(new Error('Draft storage is blocked.'));
        });
        return dbPromise;
    }
    async function transact(mode, action) {
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction('drafts', mode);
            let result;
            try { const req = action(tx.objectStore('drafts')); if (req) req.onsuccess = () => { result = req.result; }; }
            catch (error) { tx.abort(); reject(error); return; }
            tx.oncomplete = () => resolve(result);
            tx.onerror = tx.onabort = () => reject(tx.error || new Error('Draft storage failed.'));
        });
    }
    const get = key => transact('readonly', s => s.get(key));
    const put = value => transact('readwrite', s => s.put(value));
    const remove = key => transact('readwrite', s => s.delete(key));
    async function purge(index, range) {
        await transact('readwrite', store => {
            const cursor = store.index(index).openCursor(range);
            cursor.onsuccess = () => { const row = cursor.result; if (row) { row.delete(); row.continue(); } };
        });
    }
    async function forget(owner) {
        if (owner) await purge('owner', IDBKeyRange.only(owner));
    }
    async function encrypt(key, data, binding) {
        const iv = random(12);
        const cipher = await crypto.subtle.encrypt({name: 'AES-GCM', iv, additionalData: encoder.encode(binding)}, key, data);
        return {iv, cipher};
    }
    function decrypt(key, record, binding) {
        return crypto.subtle.decrypt({name: 'AES-GCM', iv: record.iv, additionalData: encoder.encode(binding)}, key, record.cipher);
    }
    function eligible(form) {
        if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post' || form.hasAttribute('wire:submit') || form.hasAttribute('wire:submit.prevent') || form.hasAttribute('data-tn-no-draft')) return false;
        if (!form.matches('[data-tn-draft]') && !form.querySelector('input[type="file"][name]')) return false;
        const url = new URL(form.action, location.href);
        return url.origin === location.origin && !/\/(logout|password|mfa)(\/|$)/i.test(url.pathname);
    }
    function inputs(form) {
        return Array.from(form.elements).filter(el => {
            if (!['INPUT','TEXTAREA','SELECT'].includes(el.tagName) || !el.name || el.disabled || el.readOnly) return false;
            const type = (el.type || '').toLowerCase();
            if (['password','button','submit','reset','image'].includes(type)) return false;
            if (/(password|passcode|token|secret|otp|mfa|csrf|recovery|captcha|credential)/i.test(el.name) || el.name.startsWith('_')) return false;
            return type !== 'hidden' || ['latitude','longitude'].includes(el.name);
        });
    }
    function list(form) {
        const counts = new Map();
        return inputs(form).map(el => {
            if (el.type === 'checkbox' || el.type === 'radio') return [el, `${el.name}:option:${el.value}`];
            const n = counts.get(el.name) || 0; counts.set(el.name, n + 1);
            return [el, `${el.name}:${n}`];
        });
    }
    function formIdentity(form) {
        const url = new URL(form.action, location.href);
        const method = form.querySelector('input[name="_method"]')?.value || 'POST';
        return `${method.toUpperCase()} ${url.pathname}${url.search}`;
    }
    function snapshot(form) {
        const fields = {}, files = {};
        for (const [el, name] of list(form)) {
            if (el.type === 'file') files[name] = Array.from(el.files || []);
            else if (el.type === 'checkbox' || el.type === 'radio') fields[name] = {kind: 'checked', value: el.checked, option: el.value};
            else if (el.multiple && el.tagName === 'SELECT') fields[name] = {kind: 'multiple', value: Array.from(el.selectedOptions, o => o.value)};
            else fields[name] = {kind: 'value', value: el.value};
        }
        return {fields, files};
    }
    function status(state, message) {
        state.note.textContent = message;
    }
    function queue(state, snap) {
        if (!state.ready || state.restoring || state.closed) return state.pending;
        const generation = ++state.generation;
        state.dirty = true;
        status(state, 'Saving draft…');
        busy++;
        state.pending = state.pending.catch(() => {}).then(async () => {
            if (state.closed || generation !== state.generation) return;
            const total = Object.values(snap.files).flat().reduce((sum,f) => sum + f.size, 0);
            if (total > maxBytes) throw new Error('Selected attachments exceed the 100 MB draft limit.');
            const encrypted = {};
            for (const [name, selected] of Object.entries(snap.files)) {
                const previous = state.cached[name];
                if (previous && selected.length === previous.original.length && selected.every((file,i) => file === previous.original[i])) {
                    encrypted[name] = previous.encrypted;
                } else {
                    const records = [];
                    for (const [i,file] of selected.entries()) {
                        const metadata = encoder.encode(JSON.stringify({name:file.name,type:file.type,lastModified:file.lastModified}));
                        const data = new Uint8Array(4 + metadata.length + file.size);
                        new DataView(data.buffer).setUint32(0, metadata.length);
                        data.set(metadata,4); data.set(new Uint8Array(await file.arrayBuffer()),4+metadata.length);
                        records.push(await encrypt(state.owner.key, data, `${state.key}|${name}|${i}`));
                    }
                    encrypted[name] = records;
                    state.cached[name] = {original:selected, encrypted:records};
                }
            }
            const formData = await encrypt(state.owner.key, encoder.encode(JSON.stringify(snap.fields)), `${state.key}|fields`);
            if (state.closed || generation !== state.generation) return;
            await put({key:state.key,owner:state.owner.id,id:state.id,expires:Date.now()+lifetime,formData,files:encrypted});
            if (generation === state.generation) {
                state.dirty = false;
                state.discard.hidden = false;
                status(state, 'Draft saved on this browser tab · expires in 2 hours.');
            }
        }).catch(() => {
            if (generation === state.generation) {
                state.dirty = false;
                status(state, 'Draft could not be saved. Keep this page open and submit or reselect attachments.');
            }
        }).finally(() => { busy--; });
        return state.pending;
    }
    async function restore(state, record) {
        const fields = JSON.parse(decoder.decode(await decrypt(state.owner.key, record.formData, `${state.key}|fields`)));
        const decodedFiles = {};
        // Decode every file before applying any field or attachment; a corrupt draft must not partially restore.
        for (const [name, records] of Object.entries(record.files || {})) {
            const selected = [];
            for (const [i, encoded] of records.entries()) {
                const data = await decrypt(state.owner.key, encoded, `${state.key}|${name}|${i}`);
                const length = new DataView(data).getUint32(0);
                const metadata = JSON.parse(decoder.decode(data.slice(4,4+length)));
                selected.push(new File([data.slice(4+length)], metadata.name, {type:metadata.type,lastModified:metadata.lastModified}));
            }
            decodedFiles[name] = selected;
        }
        if (state.touched || !state.form.isConnected) return;
        state.restoring = true;
        try {
            for (const [el, name] of list(state.form)) {
                const field = fields[name];
                if (el.type === 'file') {
                    if (!decodedFiles[name]) continue;
                    const transfer = new DataTransfer();
                    decodedFiles[name].forEach(file => transfer.items.add(file));
                    el.files = transfer.files;
                    // Restored inputs must update previews, but not trigger auto-upload handlers.
                    const event = new Event('change', {bubbles:true}); event.tnDraftRestored = true;
                    el.dispatchEvent(event);
                    state.cached[name] = {original:Array.from(el.files), encrypted:record.files[name]};
                } else if (field?.kind === 'checked' && field.option === el.value) el.checked = field.value;
                else if (field?.kind === 'multiple' && el.tagName === 'SELECT') Array.from(el.options).forEach(option => { option.selected = field.value.includes(option.value); });
                else if (field?.kind === 'value') el.value = field.value;
            }
            // Restore fields and attachments only. Draft recovery must never open
            // a dialog after an unrelated delete, update, refresh or navigation.
            // The form's own opener or validation response owns its visibility.
            if (state.form.querySelector('[data-welcome-photo-trigger]') && Object.values(decodedFiles).some(files => files.length)) {
                state.retry.hidden = false;
            }
            state.form.dispatchEvent(new CustomEvent('tn:draft-restored', {bubbles:true}));
            state.discard.hidden = false;
            status(state, 'Draft restored. Review and submit when ready.');
        } finally { state.restoring = false; }
    }
    async function attach(form, owner) {
        if (!eligible(form) || states.has(form)) return;
        const key = `${owner.id}|${formIdentity(form)}`;
        const state = {form,owner,key,id:randomId(),generation:0,ready:false,restoring:false,closed:false,touched:false,dirty:false,pending:Promise.resolve(),cached:{}};
        states.set(form,state); active.add(state);
        const token = document.createElement('input'); token.type='hidden';token.name='_tn_draft_id';token.value=state.id; form.append(token);
        const bar = document.createElement('div'); bar.className = 'mt-2 flex flex-wrap items-center gap-2 text-xs text-slate-500';
        state.note = document.createElement('span'); state.note.setAttribute('role','status'); state.note.setAttribute('aria-live','polite');
        state.discard = document.createElement('button'); state.discard.type='button'; state.discard.className='underline';state.discard.textContent='Discard saved draft';state.discard.hidden=true;
        state.retry = document.createElement('button'); state.retry.type='submit';state.retry.className='rounded-lg border px-3 py-1';state.retry.textContent='Submit restored photo';state.retry.hidden=true;
        // Announcement drafts remain encrypted and recoverable without a visible status bar.
        // Other forms retain their existing controls, including welcome-photo retry.
        if (form.hasAttribute('data-tn-draft-quiet')) {
            bar.style.setProperty('display', 'none', 'important');
        }
        bar.append(state.note,state.discard,state.retry); form.append(bar);
        state.discard.addEventListener('click', async () => {
            state.closed=true; state.generation++;
            await state.pending.catch(()=>{});
            try { await remove(state.key); state.id=randomId();token.value=state.id;state.cached={};state.discard.hidden=true;state.retry.hidden=true;status(state,'Saved copy discarded. Current form remains unchanged.'); }
            catch (_) { status(state,'Unable to discard saved draft.'); }
            finally { state.closed=false;state.dirty=false; }
        });
        try {
            const record = await get(key);
            if (record && record.expires > Date.now()) {
                state.id=record.id; token.value=record.id;
                await restore(state, record);
            } else if (record) await remove(key);
        } catch (_) { status(state,'Draft restoration unavailable. Review current fields.'); }
        finally {
            state.ready = true;
            if (state.touched) queue(state,snapshot(form));
        }
    }
    function recordChange(event) {
        const form = event.target?.form;
        const state = states.get(form);
        if (!state || state.restoring || event.tnDraftRestored || !inputs(form).includes(event.target)) return;
        state.touched=true;
        // Capture before native auto-upload handlers can submit the selected file.
        queue(state,snapshot(form));
    }
    window.addEventListener('input',recordChange,true);
    window.addEventListener('change',recordChange,true);
    const resubmitting = new WeakSet(), preparing = new WeakSet();
    window.addEventListener('submit',event => {
        const form=event.target,state=states.get(form);
        if (!state || resubmitting.has(form) || event.defaultPrevented || state.restoring) return;
        // Save even programmatically changed fields before the server can return validation errors.
        event.preventDefault(); event.stopImmediatePropagation();
        if (preparing.has(form)) return;
        preparing.add(form);
        const submitter = event.submitter;
        (async () => {
            try {
                await initialization.catch(()=>{});
                await queue(state,snapshot(form));
                if (!form.isConnected) return;
                // Never substitute another action when the original button is gone.
                if (submitter && (!submitter.isConnected || submitter.form !== form || submitter.disabled)) return;
                resubmitting.add(form);
                try { form.requestSubmit(submitter || undefined); }
                finally { resubmitting.delete(form); }
            } finally { preparing.delete(form); }
        })();
    },true);
    window.addEventListener('beforeunload',event=>{
        if (busy && Array.from(active).some(s=>s.form.isConnected && s.dirty)) {event.preventDefault();event.returnValue='';}
    });
    async function init() {
        const node = document.getElementById('tn-website-draft-context');
        const scope = node?.dataset.scope || '';
        let stored;
        try {
            stored = JSON.parse(sessionStorage.getItem(storageKey) || 'null');
            if (!scope || stored?.scope !== scope) {
                sessionStorage.removeItem(storageKey);
                for (const state of active) { state.closed=true; state.generation++; }
                if (stored?.id && window.indexedDB) await forget(stored.id).catch(()=>{});
                stored=null; context=null;
            }
            if (!scope) return;
            if (!window.crypto?.subtle || !window.indexedDB || !window.DataTransfer) throw new Error('Secure storage unavailable');
            if (!stored) {
                stored={scope,id:randomId(),raw:hex(random(32))};
                sessionStorage.setItem(storageKey,JSON.stringify(stored));
            }
            if (!context || context.id !== stored.id) context={id:stored.id,key:await crypto.subtle.importKey('raw',fromHex(stored.raw),'AES-GCM',false,['encrypt','decrypt'])};
            await purge('expires',IDBKeyRange.upperBound(Date.now()));
            const saved=node.dataset.saved;
            if (saved) {
                await transact('readwrite',store=>{
                    const req=store.index('owner').openCursor(IDBKeyRange.only(context.id));
                    req.onsuccess=()=>{const cursor=req.result;if(cursor){if(cursor.value.id===saved) cursor.delete();cursor.continue();}};
                });
            }
            for (const state of active) if (!state.form.isConnected) {state.closed=true;active.delete(state);}
            await Promise.all(Array.from(document.forms).map(form=>attach(form,context)));
        } catch (_) {
            // No insecure fallback: ordinary form submission and validation still work.
            for (const form of Array.from(document.forms).filter(eligible)) {
                if (form.querySelector('[data-tn-draft-unavailable]')) continue;
                const note=document.createElement('p');note.dataset.tnDraftUnavailable='true';note.className='text-xs text-slate-500';note.textContent='Draft recovery is unavailable in this browser. Keep the form open until submitted.';form.append(note);
            }
        }
    }
    function start(){ initialization=initialization.catch(()=>{}).then(init); }
    // Vite's existing preview listeners must be installed before restoring selected files.
    if (document.readyState==='loading') document.addEventListener('DOMContentLoaded',()=>setTimeout(start,0),{once:true}); else setTimeout(start,0);
    document.addEventListener('livewire:navigated',()=>setTimeout(start,0));
    // Discard the decryption key when leaving the authenticated session, including Livewire logout.
    document.addEventListener('submit',event=>{
        const form=event.target;
        if (form instanceof HTMLFormElement && /\/logout\/?$/.test(new URL(form.action, location.href).pathname)) {
            try {sessionStorage.removeItem(storageKey);} catch (_) {}
            if (context) {for (const s of active){s.closed=true;s.generation++;} forget(context.id).catch(()=>{});context=null;}
        }
    });
})();
</script>
@endverbatim
