{{-- Nonblocking server feedback. Inline field errors and security dialogs remain independent. --}}
@php
    $tnFeedback = [];
    foreach (['success'=>'Success', 'error'=>'Unable to complete', 'warning'=>'Attention', 'info'=>'Information'] as $tnKind => $tnTitle) {
        $tnMessage = session($tnKind);
        if (is_string($tnMessage) && trim($tnMessage) !== '') {
            $tnFeedback[] = ['kind'=>$tnKind, 'title'=>$tnTitle, 'messages'=>[trim($tnMessage)]];
        }
    }
    if (isset($errors) && $errors->any()) {
        $tnFeedback[] = ['kind'=>'error', 'title'=>'Review required', 'messages'=>array_values(array_unique($errors->all()))];
    }
@endphp
<style>
/* One clipped card surface, with a transparent, padded stack to avoid clipped shadows. */
.tn-feedback-stack {position:fixed;z-index:1200;top:0;right:0;width:min(438px,100vw);max-height:calc(100dvh - 8px);padding:18px 20px 24px;overflow-y:auto;overflow-x:hidden;display:flex;flex-direction:column;gap:10px;pointer-events:none;background:transparent!important;border:0!important;box-shadow:none!important;scrollbar-width:thin;}
.tn-feedback-stack[hidden],.tn-feedback-toast[hidden] {display:none!important;}
.tn-feedback-toast {--tn-feedback-accent:var(--tn-accent,#2563eb);position:relative;flex:none;pointer-events:auto;box-sizing:border-box;overflow:hidden;isolation:isolate;border:1px solid var(--tn-feedback-accent);border-color:color-mix(in srgb,var(--tn-feedback-accent) 42%,var(--tn-border,#cbd5e1));border-radius:16px;padding:14px 15px 14px 19px;background:var(--tn-surface,Canvas);color:var(--tn-text-main,CanvasText);box-shadow:0 4px 12px rgba(15,23,42,.14);transition:opacity .32s ease,transform .32s ease;}
.tn-feedback-toast::before {content:"";position:absolute;inset:0 auto 0 0;width:4px;background:var(--tn-feedback-accent);pointer-events:none;}
.tn-feedback-header {display:flex;align-items:center;justify-content:space-between;gap:12px;font-weight:700;font-size:14px;}
.tn-feedback-toast .tn-feedback-close {font:inherit;color:inherit;border:0;background:transparent;border-radius:8px;width:30px;height:30px;flex:none;cursor:pointer;}
.tn-feedback-close:hover {background:var(--tn-surface-soft,rgba(127,127,127,.12));}
.tn-feedback-close:focus-visible {outline:2px solid var(--tn-feedback-accent);outline-offset:2px;}
.tn-feedback-text {font-size:14px;line-height:1.5;overflow-wrap:anywhere;margin:5px 0 0;}
.tn-feedback-duplicate {display:none!important;}
.tn-feedback-toast.is-leaving {opacity:0;transform:translateY(-8px);pointer-events:none;}
@media(prefers-reduced-motion:no-preference){.tn-feedback-toast{animation:tn-feedback-enter .22s ease-out;}@keyframes tn-feedback-enter{from{opacity:0;transform:translateY(-8px);}to{opacity:1;transform:translateY(0);}}}
@media(prefers-reduced-motion:reduce){.tn-feedback-toast{transition:none;animation:none;}}
@media(max-width:480px){.tn-feedback-stack{padding:12px 12px 20px;}}
</style>
@if (count($tnFeedback))
<div class="tn-feedback-stack" data-tn-feedback-stack aria-label="Action feedback">
    @foreach($tnFeedback as $tnItem)
        <div class="tn-feedback-toast" data-kind="{{ $tnItem['kind'] }}">
            <div class="tn-feedback-header"><span>{{ $tnItem['title'] }}</span><button type="button" class="tn-feedback-close" aria-label="Dismiss notification">×</button></div>
            <div class="tn-feedback-body" role="{{ $tnItem['kind'] === 'error' ? 'alert' : 'status' }}">
                @foreach($tnItem['messages'] as $tnMessage)<p class="tn-feedback-text">{{ $tnMessage }}</p>@endforeach
            </div>
        </div>
    @endforeach
</div>
@endif
@verbatim
<script>
(() => {
    if (window.__tnFeedbackToastsV14) return;
    window.__tnFeedbackToastsV14 = true;
    const normalize = text => String(text || '').replace(/\s+/g,' ').trim();
    const titles = {success:'Success',error:'Unable to complete',warning:'Attention',info:'Information'};
    const active = new Set();
    function setupToast(toast, stack) {
        if (toast.dataset.initialized) return;
        toast.dataset.initialized = '1';
        const wordCount = normalize(toast.querySelector('.tn-feedback-body')?.textContent).split(' ').length;
        const base = ['error','warning'].includes(toast.dataset.kind) ? 8500 : 6500;
        let remaining = Math.min(30000, Math.max(base, 2000 + wordCount * 350));
        let timer = null, started = 0, leaving = false;
        function pause() {
            if (timer !== null) { clearTimeout(timer); timer = null; remaining = Math.max(0, remaining - (performance.now() - started)); }
        }
        function hide() {
            if (leaving) return;
            leaving = true; pause(); active.delete(state);
            toast.classList.add('is-leaving');
            const finish = () => { toast.remove(); if (!stack.querySelector('.tn-feedback-toast')) stack.remove(); };
            if (matchMedia('(prefers-reduced-motion: reduce)').matches) finish();
            else setTimeout(finish, 340);
        }
        function arm() {
            if (leaving || timer !== null || document.hidden || toast.matches(':hover') || toast.contains(document.activeElement)) return;
            started = performance.now(); timer = setTimeout(hide, remaining);
        }
        const state = {toast,pause,arm}; active.add(state);
        toast.querySelector('.tn-feedback-close')?.addEventListener('click',hide);
        toast.addEventListener('mouseenter',pause); toast.addEventListener('mouseleave',arm);
        toast.addEventListener('focusin',pause); toast.addEventListener('focusout',()=>queueMicrotask(arm));
        arm();
    }
    function start() {
        for (const state of active) if (!state.toast.isConnected) { state.pause(); active.delete(state); }
        document.querySelectorAll('[data-tn-feedback-stack]').forEach(stack => {
            if (!stack.dataset.initialized) {
                stack.dataset.initialized = '1';
                // Only hide duplicate standalone banners, never field validation or interactive notices.
                const root = document.querySelector('#adminMainContent main') || document.querySelector('main');
                const messages = new Set(Array.from(stack.querySelectorAll('.tn-feedback-body')).map(body => normalize(Array.from(body.querySelectorAll('.tn-feedback-text')).map(p=>p.textContent).join(' '))));
                root?.querySelectorAll('div[role="alert"], div.rounded-xl, div.rounded-2xl').forEach(node => {
                    if (node.closest('form,[data-tn-feedback-stack]') || node.querySelector('form,input,select,textarea,button,a,[role="button"]')) return;
                    if (!(node.matches('[role="alert"]') || /\b(?:bg|border)-(?:green|red|yellow|amber|emerald)-\d+\b/.test(node.className))) return;
                    if (messages.has(normalize(node.textContent))) node.classList.add('tn-feedback-duplicate');
                });
            }
            stack.querySelectorAll('.tn-feedback-toast').forEach(toast=>setupToast(toast,stack));
        });
    }
    function show({kind,type,title,message,messages} = {}) {
        const candidate = kind || type;
        const tone = Object.hasOwn(titles,candidate) ? candidate : 'info';
        const lines = (Array.isArray(messages) ? messages : [message]).filter(x=>typeof x === 'string' && x.trim());
        if (!lines.length || !document.body) return;
        let stack = document.querySelector('[data-tn-feedback-stack]');
        if (!stack) { stack = document.createElement('div'); stack.className = 'tn-feedback-stack'; stack.dataset.tnFeedbackStack = ''; stack.dataset.initialized = '1'; stack.setAttribute('aria-label','Action feedback'); document.body.append(stack); }
        const toast = document.createElement('div'); toast.className='tn-feedback-toast'; toast.dataset.kind=tone;
        const header = document.createElement('div'); header.className='tn-feedback-header';
        const label = document.createElement('span'); label.textContent = typeof title === 'string' && title.trim() ? title : titles[tone];
        const close = document.createElement('button'); close.type='button'; close.className='tn-feedback-close'; close.setAttribute('aria-label','Dismiss notification'); close.textContent='×';
        header.append(label,close);
        const body = document.createElement('div'); body.className='tn-feedback-body'; body.setAttribute('role',tone==='error'?'alert':'status');
        for (const line of lines) { const p=document.createElement('p'); p.className='tn-feedback-text'; p.textContent=line; body.append(p); }
        toast.append(header,body); stack.append(toast); setupToast(toast,stack);
    }
    window.TabangNowToast = {show, ...Object.fromEntries(Object.keys(titles).map(kind=>[kind,(message,title)=>show({kind,message,title})]))};
    window.addEventListener('tabangnow:toast',event=>show(event.detail || {}));
    document.addEventListener('visibilitychange',()=>{for(const state of active) document.hidden ? state.pause() : state.arm();});
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',start,{once:true}); else start();
    document.addEventListener('livewire:navigated',start);
})();
</script>
@endverbatim
