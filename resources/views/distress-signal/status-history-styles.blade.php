<style>
.tn-sos-history-list {--tn-history-gap:16px;display:grid;gap:var(--tn-history-gap);padding:8px 12px 12px;max-height:300px;overflow-y:auto;overscroll-behavior:contain;scrollbar-width:thin;}
.tn-sos-history-list > .tn-history-entry {position:relative;min-width:0;border-left:0!important;margin:0!important;padding-left:24px!important;}
.tn-sos-history-list > .tn-history-entry:not(:last-child)::before {content:"";position:absolute;left:5px;top:12px;bottom:calc(-1 * var(--tn-history-gap) - 12px);width:2px;background:var(--tn-accent,#2563eb);opacity:.48;}
.tn-sos-history-list > .tn-history-entry > .absolute {position:absolute;left:0!important;top:6px!important;width:12px;height:12px;border-radius:50%;background:var(--tn-accent,#2563eb)!important;}
.tn-sos-history-list .tn-history-status {background:var(--tn-accent-soft,#dbeafe)!important;color:var(--tn-accent-text,#1d4ed8)!important;border-color:color-mix(in srgb,var(--tn-accent,#2563eb) 30%,var(--tn-border,#cbd5e1))!important;}
.tn-sos-history-shell {display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:start;gap:8px;}
.tn-sos-history-shell .tn-sos-history-list {min-width:0;}
.tn-sos-history-controls {display:flex;flex-direction:column;gap:6px;margin-top:12px;}
.tn-sos-history-controls button {width:34px;height:34px;border-radius:10px;border:1px solid var(--tn-border-strong,#cbd5e1);background:var(--tn-surface,#fff);color:var(--tn-text-main,#0f172a);cursor:pointer;}
.tn-sos-history-controls button:hover {background:var(--tn-accent-soft,#dbeafe);}
</style>
<script>
(() => {
    if(window.__tnSosHistoryScrollInstalled)return;
    window.__tnSosHistoryScrollInstalled=true;
    document.addEventListener('click',event=>{
        const button=event.target instanceof Element?event.target.closest('[data-sos-history-scroll]'):null;
        if(!button)return;
        const list=document.getElementById(button.getAttribute('aria-controls'));
        if(!list||!button.closest('.tn-sos-history-shell')?.contains(list))return;
        list.scrollBy({top:Number(button.dataset.sosHistoryScroll)*Math.max(80,list.clientHeight*.8),behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth'});
    });
})();
</script>
