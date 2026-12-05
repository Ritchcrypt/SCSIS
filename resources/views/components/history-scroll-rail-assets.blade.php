@once
<style>
.tn-history-scroll-shell {display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:stretch;min-width:0;gap:4px;}
.tn-history-scroll-shell > .tn-history-list {min-width:0;min-height:0;max-height: min(240px,45vh)!important;overflow-y:auto!important;overflow-x:hidden;overscroll-behavior-y:contain;align-content:start;}
.tn-history-scroll-shell.tn-history-rail-ready > .tn-history-list {scrollbar-width:none!important;scrollbar-gutter:auto!important;}
.tn-history-scroll-shell.tn-history-rail-ready > .tn-history-list::-webkit-scrollbar {display:none;width:0;}
.tn-history-scroll-shell > .tn-history-rail[hidden] {display:none!important;}
.tn-history-scroll-shell > .tn-history-rail {display:flex;flex-direction:column;align-items:center;width:18px;min-height:0;box-sizing:border-box;padding:3px 0;background:var(--tn-surface,#fff);border-radius:7px;}
.tn-history-rail > button {display:grid;place-items:center;width:18px;height:18px;flex:0 0 18px;border:0;background:transparent;color:var(--tn-border-strong,#94a3b8);cursor:pointer;padding:0;}
.tn-history-rail > button::before {content:"";width:0;height:0;border-left:4px solid transparent;border-right:4px solid transparent;border-bottom:6px solid currentColor;}
.tn-history-rail > button[data-history-step="1"]::before {transform:rotate(180deg);}
.tn-history-rail > button:disabled {opacity:.45;cursor:default;}
.tn-history-rail-track {position:relative;flex:1 1 0;width:7px;min-height:0;margin:2px 0;background:color-mix(in srgb,var(--tn-border-strong,#94a3b8) 18%,transparent);border-radius:999px;cursor:pointer;}
.tn-history-rail-thumb {position:absolute;left:0;top:0;width:100%;border-radius:999px;background:var(--tn-border-strong,#94a3b8);cursor:grab;touch-action:none;}
.tn-history-rail-thumb:active {cursor:grabbing;}
.tn-history-rail-thumb[aria-disabled="true"] {cursor:default;opacity:.55;}
.tn-history-rail :focus-visible {outline:2px solid var(--tn-accent,#2563eb);outline-offset:2px;}
</style>
@verbatim
<script>
(() => {
    if (window.__tnHistoryRail40) return;
    window.__tnHistoryRail40 = true;
    const active = new Map();
    const clamp = (n, max) => Math.max(0, Math.min(n, max));
    function attach(shell) {
        const list = shell.querySelector(':scope > .tn-history-list');
        const rail = shell.querySelector(':scope > [data-history-rail]');
        if (!list || !rail) return;
        const track = rail.querySelector('[data-history-track]');
        const thumb = rail.querySelector('[data-history-thumb]');
        const up = rail.querySelector('[data-history-step="-1"]');
        const down = rail.querySelector('[data-history-step="1"]');
        if (!track || !thumb || !up || !down) return;
        let drag = null;
        const range = () => Math.max(0, list.scrollHeight - list.clientHeight);
        const travel = () => Math.max(0, track.clientHeight - thumb.offsetHeight);
        function sync() {
            const max = range(), height = track.clientHeight;
            const size = max > 1 ? Math.min(height, Math.max(22, height * list.clientHeight / list.scrollHeight)) : height;
            thumb.style.height = size + 'px';
            thumb.style.top = (max > 1 ? clamp(list.scrollTop, max) / max * Math.max(0, height - size) : 0) + 'px';
            thumb.setAttribute('aria-valuenow', String(max > 1 ? Math.round(clamp(list.scrollTop, max) / max * 100) : 0));
            thumb.setAttribute('aria-disabled', String(max <= 1));
            thumb.tabIndex = max > 1 ? 0 : -1;
            up.disabled = max <= 1 || list.scrollTop <= 1;
            down.disabled = max <= 1 || list.scrollTop >= max - 1;
        }
        function step(delta) { list.scrollTop += delta; sync(); }
        list.addEventListener('scroll', sync, {passive:true});
        up.addEventListener('click', () => step(-Math.max(48, list.clientHeight * .8)));
        down.addEventListener('click', () => step(Math.max(48, list.clientHeight * .8)));
        track.addEventListener('pointerdown', e => {
            if (e.target === thumb || range() <= 1 || travel() <= 0 || e.button !== 0) return;
            list.scrollTop = clamp(e.clientY - track.getBoundingClientRect().top - thumb.offsetHeight / 2, travel()) / travel() * range();
            sync();
        });
        thumb.addEventListener('pointerdown', e => {
            if (range() <= 1 || travel() <= 0 || e.button !== 0) return;
            drag = {id:e.pointerId, y:e.clientY, top:parseFloat(thumb.style.top) || 0};
            thumb.setPointerCapture(e.pointerId); e.preventDefault();
        });
        thumb.addEventListener('pointermove', e => {
            if (!drag || drag.id !== e.pointerId || travel() <= 0) return;
            list.scrollTop = clamp(drag.top + e.clientY - drag.y, travel()) / travel() * range(); sync();
        });
        for (const type of ['pointerup','pointercancel','lostpointercapture']) thumb.addEventListener(type, () => { drag = null; });
        thumb.addEventListener('keydown', e => {
            const delta = {ArrowUp:-40,ArrowDown:40,PageUp:-list.clientHeight,PageDown:list.clientHeight,Home:-range(),End:range()}[e.key];
            if (delta === undefined) return;
            e.preventDefault(); step(delta);
        });
        rail.hidden = false;
        shell.classList.add('tn-history-rail-ready');
        const resize = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(sync) : null;
        if (resize) { resize.observe(list); resize.observe(track); for (const child of list.children) resize.observe(child); }
        active.set(shell, {list, rail, sync, dispose:() => { resize?.disconnect(); list.removeEventListener('scroll',sync); }});
        sync();
    }
    function scan() {
        for (const [shell, state] of active) {
            if (!shell.isConnected || !shell.contains(state.list) || !shell.contains(state.rail)) { state.dispose(); active.delete(shell); }
        }
        document.querySelectorAll('.tn-history-scroll-shell').forEach(shell => {
            if (!active.has(shell)) attach(shell); else active.get(shell).sync();
        });
    }
    function start() {
        scan();
        let scheduled = false;
        new MutationObserver(() => {
            if (scheduled) return; scheduled = true;
            requestAnimationFrame(() => { scheduled = false; scan(); });
        }).observe(document.body,{childList:true,subtree:true});
        window.addEventListener('resize', scan, {passive:true});
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',start,{once:true}); else start();
})();
</script>
@endverbatim
@endonce
