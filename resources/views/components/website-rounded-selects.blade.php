<style>
/* Shared website single-choice controls; native semantics and validation retained. */
html :is(body,#adminMainContent) select:not([multiple]):is(:not([size]),[size="1"]) {border-radius:14px!important;min-width:0;}
/* Shared triangle for browsers without customizable selects. Native input behavior remains intact. */
@supports not ((appearance:base-select) and selector(::picker(select))) {
 html :is(body,#adminMainContent) select:not([multiple]):is(:not([size]),[size="1"]) {
   appearance:none!important; -webkit-appearance:none!important;
   background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath fill='%2364748b' d='M3 6h10L8 11z'/%3E%3C/svg%3E")!important;
   background-repeat:no-repeat!important; background-position:right 12px center!important;
   background-size:16px 16px!important; padding-inline-end:36px!important; min-height:42px;
 }
 @supports selector(select:open) {
  html :is(body,#adminMainContent) select:not([multiple]):is(:not([size]),[size="1"]):open {background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath fill='%2364748b' d='M3 10h10L8 5z'/%3E%3C/svg%3E")!important;}
 }
}
@supports (appearance:base-select) and selector(::picker(select)) {
 html :is(body,#adminMainContent) select:not([multiple]):is(:not([size]),[size="1"]) {
   appearance:base-select!important; background-image:none!important;
   color:var(--tn-text-main,CanvasText)!important; background-color:var(--tn-surface,Canvas)!important;
   border:1px solid var(--tn-border-strong,#94a3b8)!important; min-height:42px;
   padding:10px 14px!important; align-items:center; gap:10px; cursor:pointer; box-sizing:border-box;
 }
 html :is(body,#adminMainContent) select:not([multiple]):is(:not([size]),[size="1"])::picker(select) {
   appearance:base-select!important; border:1px solid var(--tn-border-strong,#94a3b8); border-radius:14px;
   background:var(--tn-surface,Canvas); color:var(--tn-text-main,CanvasText); padding:5px; margin-block:4px;
   max-height:min(360px,55vh); overflow:auto; box-shadow:0 12px 30px #0003;
 }
 html :is(body,#adminMainContent) select:not([multiple]):is(:not([size]),[size="1"]) option {
   border-radius:9px; padding:9px 11px; white-space:normal; overflow-wrap:anywhere;
 }
 html :is(body,#adminMainContent) select:not([multiple]):is(:not([size]),[size="1"]) option:checked,
 html :is(body,#adminMainContent) select:not([multiple]):is(:not([size]),[size="1"]) option:hover,
 html :is(body,#adminMainContent) select:not([multiple]):is(:not([size]),[size="1"]) option:focus-visible {background:var(--tn-accent-soft,#dbeafe);color:var(--tn-accent-text,#1e40af);}
 html :is(body,#adminMainContent) select:not([multiple]):is(:not([size]),[size="1"])::picker-icon {
   content:"▾"; display:block; flex:0 0 1em; inline-size:1em; block-size:1em; line-height:1;
   margin-inline-start:auto; text-align:center; color:currentColor; transform-origin:center; transition:transform .18s ease;
 }
 html :is(body,#adminMainContent) select:not([multiple]):is(:not([size]),[size="1"]):open::picker-icon {transform:rotate(180deg);}
 html :is(body,#adminMainContent) select:not([multiple]):is(:not([size]),[size="1"]):disabled {cursor:not-allowed;opacity:.65;}
 html :is(body,#adminMainContent) select[hidden] {display:none!important;}
}
/* TN_SHARED_ROUNDED_SCROLL_SURFACES_V21: clip the scrollbar as part of the picker,
   not the entire page or every card. Preserve native selection, focus and scrolling. */
@media screen {
    @supports (appearance:base-select) and selector(::picker(select)) {
        html :is(body,#adminMainContent) select:not([multiple]):is(:not([size]),[size="1"])::picker(select) {
            border-radius:14px!important;
            overflow:auto;
            clip-path:none;
            scrollbar-width:thin;
            scrollbar-color:var(--tn-border-strong,#94a3b8) transparent;
            overscroll-behavior:contain;
        }
    }
    /* Scroll containers keep visible, theme-matched scrollbars. */
    html body :where(.overflow-auto,.overflow-x-auto,.overflow-y-auto,.overflow-y-scroll,[role="listbox"],.tn-history-list,.tn-bell-list,.tn-chat-history,.tn-chat-contacts) {
        scrollbar-width:thin;
        scrollbar-color:var(--tn-border-strong,#94a3b8) transparent;
    }
    /* Inherit only the corners that actually touch the outer rounded card.
       Do not clip arbitrary ancestors of dropdowns, popovers or modals. */
    html body :where(.rounded-lg,.rounded-xl,.rounded-2xl,.rounded-3xl) > :where(.overflow-x-auto,.overflow-auto):first-child:has(> table) {
        border-start-start-radius:inherit;
        border-start-end-radius:inherit;
    }
    html body :where(.rounded-lg,.rounded-xl,.rounded-2xl,.rounded-3xl) > :where(.overflow-x-auto,.overflow-auto):last-child:has(> table) {
        border-end-start-radius:inherit;
        border-end-end-radius:inherit;
    }
    /* Standalone rounded, already-scrollable table wrappers. */
    html body :where(.rounded-lg,.rounded-xl,.rounded-2xl,.rounded-3xl):is(.overflow-x-auto,.overflow-auto):has(> table) {
        background-clip:padding-box;
    }
    /* The roster has no overlay controls in its table; clip its table surfaces at the card boundary. */
    .tn-roster-table-shell {overflow:hidden;}
    .tn-roster-avatar {display:grid;place-items:center;flex:0 0 40px;width:40px;height:40px;overflow:hidden;border-radius:50%;background:var(--tn-accent-soft,#dbeafe);color:var(--tn-accent-text,#1d4ed8);font-weight:700;line-height:1;}
    .tn-roster-avatar img {width:100%;height:100%;object-fit:cover;display:block;}
    .tn-roster-avatar:has(img:not([hidden])) {background:transparent;}
    .tn-roster-avatar [hidden] {display:none!important;}
}
form[data-tn-once][aria-busy="true"] button[type="submit"] {opacity:.65;cursor:progress;}
/* Shared disclosure triangle: no movement of label or dropdown dimensions. */
.tn-dropdown-triangle { display:inline-block; flex:0 0 1em; inline-size:1em; block-size:1em; line-height:1; text-align:center; transform-origin:center; transition:transform .18s ease; }
details[open] > summary .tn-dropdown-triangle { transform:rotate(180deg); }
@media (prefers-reduced-motion:reduce) { .tn-dropdown-triangle { transition:none!important; } }
@media (prefers-reduced-motion:reduce) {
 @supports (appearance:base-select) and selector(::picker(select)) {
  html :is(body,#adminMainContent) select:not([multiple]):is(:not([size]),[size="1"])::picker-icon {transition:none;}
 }
}
/* TN_PICKER_SCROLL_INSET_V24: reserve physical space for native scrollbar ends. */
@media screen {
    @supports (appearance:base-select) and selector(::picker(select)) {
        html :is(body,#adminMainContent) select:not([multiple]):is(:not([size]),[size="1"])::picker(select) {
            clip-path:none!important;
            border:8px solid var(--tn-surface,Canvas)!important;
            border-block-width:10px!important;
            border-radius:14px!important;
            padding:0 3px!important;
            background-clip:border-box;
            box-shadow:0 0 0 1px var(--tn-border-strong,#94a3b8),0 12px 30px #0003;
            scrollbar-width:thin;
            scrollbar-color:var(--tn-border-strong,#94a3b8) transparent;
        }
    }
    /* The signup combobox has its own scroller. Inset its scrollbar too. */
    html body [x-ref="optionsMenu"]:has([role="listbox"]) {
        clip-path:none!important;
        border:8px solid var(--tn-surface,Canvas)!important;
        border-block-width:10px!important;
        border-radius:14px!important;
        background-clip:border-box;
        padding:0 3px!important;
        box-shadow:0 0 0 1px var(--tn-border-strong,#94a3b8),0 12px 30px #0003;
        scrollbar-color:var(--tn-border-strong,#94a3b8) transparent;
        scrollbar-width:thin;
    }
}

</style>
@verbatim
<script>
(() => {
 if(window.__tnIncidentActionsV11) return; window.__tnIncidentActionsV11=true;
 const locked=new WeakSet();
 document.addEventListener('submit',event=>{
  const form=event.target;
  if(!(form instanceof HTMLFormElement) || !form.matches('[data-tn-once]') || event.defaultPrevented)return;
  if(locked.has(form)){event.preventDefault();return;}
  locked.add(form);form.setAttribute('aria-busy','true');
  queueMicrotask(()=>{if(event.defaultPrevented){locked.delete(form);form.removeAttribute('aria-busy');}});
 });
 const unlock=()=>document.querySelectorAll('form[data-tn-once]').forEach(form=>{locked.delete(form);form.removeAttribute('aria-busy');});
 window.addEventListener('pageshow',unlock);document.addEventListener('livewire:navigated',unlock);
 document.addEventListener('click',event=>{
  const button=event.target instanceof Element?event.target.closest('[data-tn-history-scroll]'):null;
  if(!button)return;const list=document.getElementById(button.getAttribute('aria-controls'));if(!list)return;
  list.scrollBy({top:Number(button.dataset.tnHistoryScroll)*Math.max(80,list.clientHeight*.8),behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth'});
 });
})();
</script>
@endverbatim
