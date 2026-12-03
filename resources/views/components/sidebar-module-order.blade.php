{{-- In-place reorder of the authorized sidebar links; browser-local preferences only. --}}
<style>
#adminSidebar .tn-module-order { position:relative; z-index:2; flex-shrink:0; display:flex; align-items:center; gap:6px; padding:4px 16px 12px; color:inherit; }
#adminSidebar .tn-order-toggle { display:flex; align-items:center; justify-content:center; gap:7px; flex:1; min-width:0; padding:8px; border-radius:10px; font:inherit; font-size:12px; color:inherit; opacity:.48; cursor:pointer; transition:opacity 220ms,background-color 220ms; }
#adminSidebar .tn-order-toggle:hover,#adminSidebar .tn-order-toggle:focus-visible,#adminSidebar .tn-order-toggle[aria-pressed=true] { opacity:1; background:rgba(148,163,184,.18); }
#adminSidebar .tn-order-reset { font:inherit; font-size:11px; color:inherit; opacity:.8; padding:7px; border-radius:8px; cursor:pointer; }
#adminSidebar .tn-order-reset[hidden] { display:none!important; }
#adminSidebar .tn-order-reset:hover { background:rgba(148,163,184,.18); opacity:1; }
#adminSidebar nav[data-tn-reordering] > a[data-tn-module-order] { cursor:grab!important; touch-action:none; user-select:none; -webkit-user-select:none; -webkit-user-drag:none; }
#adminSidebar nav[data-tn-reordering] > a[data-tn-module-order]:is(:hover,:focus-visible) { outline:1px dashed rgba(255,255,255,.58); outline-offset:-2px; }
#adminSidebar nav[data-tn-reordering] > a[data-tn-dragging] { opacity:.4; cursor:grabbing!important; outline:1px dashed rgba(255,255,255,.7); outline-offset:-2px; }
.tn-sidebar-drag-preview { position:fixed; z-index:2147483000; box-sizing:border-box; display:flex; align-items:center; gap:10px; padding:10px 16px; border:1px solid rgba(255,255,255,.35); border-radius:12px; background:var(--tn-accent,#2563eb); color:#fff; font:600 14px/1.4 system-ui,sans-serif; box-shadow:0 8px 24px #0005; pointer-events:none; user-select:none; }
.tn-sidebar-order-sr { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0; }
@media(prefers-reduced-motion:reduce){#adminSidebar .tn-order-toggle{transition:none}}
</style>
<div class="tn-module-order" data-tn-order-scope="{{ $scope }}">
    <button type="button" class="tn-order-toggle" aria-pressed="false" aria-controls="adminSidebar" data-tn-order-toggle title="Reorder sidebar modules">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m16 4 4 4-12 12H4v-4L16 4Z M14 6l4 4"/></svg>
        <span>Edit modules</span>
    </button>
    <button type="button" class="tn-order-reset" data-tn-order-reset hidden>Reset</button>
    <span class="tn-sidebar-order-sr" data-tn-order-status role="status" aria-live="polite"></span>
</div>
<script>
(() => {
    function initialize() {
        const editor = document.querySelector('#adminSidebar [data-tn-order-scope]');
        const nav = document.querySelector('#adminSidebar nav');
        if (!editor || !nav || editor.dataset.ready === '1') return;
        editor.dataset.ready = '1';
        const toggle = editor.querySelector('[data-tn-order-toggle]');
        const reset = editor.querySelector('[data-tn-order-reset]');
        const status = editor.querySelector('[data-tn-order-status]');
        const key = 'tabangnow.sidebar.order.v1:' + editor.dataset.tnOrderScope;
        const links = [...nav.querySelectorAll(':scope > a[data-tn-module-order]')];
        const byId = new Map(links.map(a => [a.dataset.tnModuleOrder,a]));
        const defaults = [...byId.keys()];
        let order = defaults.slice(), beforeEdit = order.slice(), editing = false, drag = null;
        let raf = 0;
        try {
            const saved = JSON.parse(localStorage.getItem(key) || 'null');
            if (Array.isArray(saved)) order = [...new Set(saved.filter(id => byId.has(id)))];
        } catch (_) {}
        order.push(...defaults.filter(id => !order.includes(id)));
        function apply() { order.forEach(id => nav.appendChild(byId.get(id))); }
        function save() {
            try { localStorage.setItem(key, JSON.stringify(order)); status.textContent='Module order saved.'; }
            catch (_) { status.textContent='Order updated for this page; browser storage unavailable.'; }
        }
        function linkAt(target) {
            const link = target instanceof Element ? target.closest('a[data-tn-module-order]') : null;
            return link && link.parentElement === nav && byId.get(link.dataset.tnModuleOrder) === link ? link : null;
        }
        function editingState(next, commit = true) {
            if (next === editing) return;
            if (drag) finishDrag(false);
            if (next) beforeEdit = order.slice();
            else if (commit) save();
            else { order=beforeEdit.slice(); apply(); status.textContent='Editing canceled.'; }
            editing=next;
            nav.toggleAttribute('data-tn-reordering', editing);
            toggle.setAttribute('aria-pressed', String(editing));
            toggle.querySelector('span').textContent=editing?'Done editing':'Edit modules';
            toggle.title=editing?'Save module order':'Reorder sidebar modules';
            reset.hidden=!editing;
            links.forEach(link=>{
                if(editing) link.setAttribute('aria-keyshortcuts','ArrowUp ArrowDown');
                else link.removeAttribute('aria-keyshortcuts');
            });
            if(editing) status.textContent='Hold and drag any module to move it. Keyboard: focus a module and use Up or Down. Done saves; Escape cancels.';
        }
        function announce(id) { status.textContent=`${byId.get(id).dataset.tnModuleLabel}, position ${order.indexOf(id)+1} of ${order.length}.`; }
        function moveTo(id,index) {
            const old=order.indexOf(id);
            if(old<0 || index<0 || index>=order.length || index===old) return;
            order.splice(old,1); order.splice(index,0,id);
            // Move only the held row, preserving focus, badge elements, and navigation listeners on other rows.
            const next=byId.get(order[index+1]);
            nav.insertBefore(byId.get(id),next||null);
            announce(id);
        }
        function makePreview(d) {
            const rect=d.link.getBoundingClientRect();
            d.ghost=document.createElement('div');
            d.ghost.className='tn-sidebar-drag-preview';
            d.ghost.setAttribute('aria-hidden','true');
            d.ghost.textContent='⠿  '+d.link.dataset.tnModuleLabel;
            d.ghost.style.width=rect.width+'px';
            d.ghost.style.minHeight=rect.height+'px';
            d.ghost.style.left=rect.left+'px';
            document.body.appendChild(d.ghost);
            d.link.setAttribute('data-tn-dragging','');
            positionPreview(d);
        }
        function positionPreview(d) {
            if(d.ghost) d.ghost.style.top=Math.max(0,Math.min(innerHeight-d.ghost.offsetHeight,d.y-d.offsetY))+'px';
        }
        function placeAtPointer(d) {
            const bounds=nav.getBoundingClientRect();
            // Only reorder while over the sidebar (a small horizontal tolerance is intentional).
            if(d.x<bounds.left-28||d.x>bounds.right+28) return;
            const current=order.indexOf(d.id);
            let next=0;
            for(const id of order) {
                if(id===d.id) continue;
                const rect=byId.get(id).getBoundingClientRect();
                if(d.y>rect.top+rect.height/2) next++;
            }
            if(next!==current) moveTo(d.id,next);
        }
        function tick() {
            raf=0;
            if(!drag || !drag.started) return;
            if(!nav.isConnected) { finishDrag(false); return; }
            const d=drag, r=nav.getBoundingClientRect();
            const edge=42;
            if(d.x>=r.left-28&&d.x<=r.right+28) {
                const speed=d.y<r.top+edge?-Math.min(16,(r.top+edge-d.y)/3):d.y>r.bottom-edge?Math.min(16,(d.y-r.bottom+edge)/3):0;
                if(speed) { const old=nav.scrollTop; nav.scrollTop+=speed; if(old!==nav.scrollTop) placeAtPointer(d); }
            }
            raf=requestAnimationFrame(tick);
        }
        function finishDrag(commit) {
            if(!drag) return;
            const d=drag; drag=null;
            if(raf){cancelAnimationFrame(raf);raf=0;}
            d.link.removeAttribute('data-tn-dragging');
            d.ghost?.remove();
            try{if(nav.hasPointerCapture(d.pointer))nav.releasePointerCapture(d.pointer);}catch(_){}
            if(!commit&&d.started){order=d.original.slice();apply();status.textContent='Move canceled.';}
        }
        toggle.addEventListener('click',()=>editingState(!editing));
        reset.addEventListener('click',()=>{if(!editing)return; if(drag)finishDrag(false);order=defaults.slice();apply();status.textContent='Default order restored. Click Done editing to save.';});
        nav.addEventListener('pointerdown',event=>{
            const link=linkAt(event.target);
            if(!editing||!link||event.button!==0||!event.isPrimary||drag)return;
            const rect=link.getBoundingClientRect();
            drag={pointer:event.pointerId,link,id:link.dataset.tnModuleOrder,x:event.clientX,y:event.clientY,startX:event.clientX,startY:event.clientY,offsetY:event.clientY-rect.top,started:false,original:order.slice(),ghost:null};
            event.preventDefault(); // stop text selection and native anchor dragging, not scrolling outside the row
            try{nav.setPointerCapture(event.pointerId);}catch(_){drag=null;}
        });
        nav.addEventListener('pointermove',event=>{
            if(!drag||event.pointerId!==drag.pointer)return;
            const d=drag; d.x=event.clientX; d.y=event.clientY;
            if(!d.started&&Math.hypot(d.x-d.startX,d.y-d.startY)<6)return;
            if(!d.started){d.started=true;makePreview(d);raf=requestAnimationFrame(tick);}
            event.preventDefault();positionPreview(d);placeAtPointer(d);
        });
        nav.addEventListener('pointerup',event=>{if(drag&&event.pointerId===drag.pointer)finishDrag(true);});
        nav.addEventListener('pointercancel',event=>{if(drag&&event.pointerId===drag.pointer)finishDrag(false);});
        nav.addEventListener('lostpointercapture',event=>{if(drag&&event.pointerId===drag.pointer)finishDrag(false);});
        nav.addEventListener('dragstart',event=>{if(editing&&linkAt(event.target))event.preventDefault();});
        // During editing, normal clicks cannot open a module (including wire:navigate links).
        nav.addEventListener('click',event=>{if(editing){event.preventDefault();event.stopImmediatePropagation();}},true);
        nav.addEventListener('auxclick',event=>{if(editing){event.preventDefault();event.stopImmediatePropagation();}},true);
        nav.addEventListener('keydown',event=>{
            if(!editing)return;
            if(event.key==='Escape'){event.preventDefault();if(drag)finishDrag(false);else{editingState(false,false);toggle.focus();}return;}
            const link=linkAt(event.target);if(!link)return;
            if(event.key==='ArrowUp'||event.key==='ArrowDown'){
                event.preventDefault();event.stopPropagation();const id=link.dataset.tnModuleOrder;
                moveTo(id,order.indexOf(id)+(event.key==='ArrowUp'?-1:1));link.focus({preventScroll:true});link.scrollIntoView({block:'nearest'});
            }else if(event.key==='Enter'||event.key===' '){event.preventDefault();event.stopImmediatePropagation();}
        });
        editor.addEventListener('keydown',event=>{if(editing&&event.key==='Escape'){event.preventDefault();editingState(false,false);toggle.focus();}});
        apply();
    }
    if(!window.__tnSidebarOrderInstalled){window.__tnSidebarOrderInstalled=true;document.addEventListener('livewire:navigated',initialize);}
    initialize();
})();
</script>
