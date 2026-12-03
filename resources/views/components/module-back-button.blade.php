{{-- Shared module-level navigation. Destination is supplied by the existing page. --}}
<a href="{{ $href }}"
   data-tn-module-back
   aria-label="{{ $label }}"
   title="{{ $label }}"
   class="tn-module-back inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-blue-500">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0" aria-hidden="true"><path d="m12 19-7-7 7-7M5 12h14"/></svg>
</a>
@once
<style>
/* TN_COMPACT_MODULE_TITLES_V24 */
.tn-module-title-row {display:flex;align-items:center;gap:12px;min-width:0;}
.tn-module-title-row > :is(h1,h2) {margin:0!important;min-width:0;overflow-wrap:anywhere;font-size:1.25rem;line-height:1.4;}
.tn-module-title-row > .tn-module-back {margin:0!important;flex:0 0 36px;}
[data-tn-module-back] {display:inline-flex!important;align-items:center!important;justify-content:center!important;width:36px!important;height:36px!important;min-width:36px!important;padding:0!important;margin-bottom:0!important;box-sizing:border-box;flex-shrink:0;}
[data-tn-module-back] svg {width:16px;height:16px;flex-shrink:0;}
</style>
@endonce
