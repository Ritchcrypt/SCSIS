{{-- TN_THEME_COVERAGE_V1: authenticated shell presentation only. --}}
<style>
@media screen {
    html[data-theme] { color-scheme: light; }
    html[data-theme='dark'] { color-scheme: dark; }
    @media (prefers-color-scheme: dark) { html[data-theme='system'] { color-scheme: dark; } }

    /* Theme-neutral application surfaces; no image, overlay or PDF filters. */
    html[data-theme] #adminMainContent :is(.bg-zinc-50,.bg-gray-50,.bg-neutral-50,.bg-stone-50,.bg-slate-100) { background-color:var(--tn-surface-muted,#f8fafc)!important; }
    html[data-theme] #adminMainContent :is(.bg-zinc-100,.bg-gray-100,.bg-neutral-100,.bg-stone-100,.bg-zinc-200,.bg-gray-200,.bg-neutral-200,.bg-stone-200) { background-color:var(--tn-surface-soft,#f1f5f9)!important; }
    html[data-theme] #adminMainContent :is(.border-gray-100,.border-gray-200,.border-gray-300,.border-zinc-100,.border-zinc-200,.border-zinc-300,.border-neutral-200,.border-neutral-300) { border-color:var(--tn-border,#e2e8f0)!important; }
    html[data-theme] #adminMainContent :is(.text-gray-900,.text-gray-800,.text-zinc-900,.text-zinc-800,.text-neutral-900,.text-neutral-800,.text-black) { color:var(--tn-text-main,#0f172a)!important; }
    html[data-theme] #adminMainContent :is(.text-gray-700,.text-gray-600,.text-zinc-700,.text-zinc-600,.text-neutral-700,.text-neutral-600) { color:var(--tn-text-soft,#334155)!important; }
    html[data-theme] #adminMainContent :is(.text-gray-500,.text-zinc-500,.text-neutral-500) { color:var(--tn-text-muted,#64748b)!important; }
    html[data-theme] #adminMainContent :is(.text-gray-400,.text-zinc-400,.text-neutral-400) { color:var(--tn-text-faint,#94a3b8)!important; }
    html[data-theme] #adminMainContent :is(.hover\:bg-gray-50,.hover\:bg-gray-100,.hover\:bg-zinc-50,.hover\:bg-zinc-100,.hover\:bg-neutral-50,.hover\:bg-neutral-100,.hover\:bg-white,.hover\:bg-slate-50,.hover\:bg-slate-100,.hover\:bg-slate-200):hover { background-color:var(--tn-surface-soft,#f1f5f9)!important; }
    html[data-theme] #adminMainContent :is(.divide-slate-100,.divide-slate-200,.divide-slate-300,.divide-gray-100,.divide-gray-200,.divide-zinc-200) > :not([hidden]) { border-color:var(--tn-border,#e2e8f0)!important; }
    html[data-theme] #adminMainContent :is(input,textarea):not([type='checkbox']):not([type='radio']):not([type='color']) { caret-color:var(--tn-text-main,#0f172a); }
    html[data-theme] #adminMainContent :is(input,textarea):-webkit-autofill { -webkit-text-fill-color:var(--tn-text-main,#0f172a)!important; box-shadow:0 0 0 1000px var(--tn-surface,#fff) inset!important; }
    html[data-theme] #adminMainContent :is(.overflow-auto,.overflow-y-auto,.overflow-y-scroll,.tn-bell-list,.tn-chat-history,.tn-chat-contacts) { scrollbar-color:var(--tn-border-strong,#94a3b8) var(--tn-surface,#fff); }
    html[data-theme] #adminMainContent :is(.tn-bell-list,.tn-chat-history,.tn-chat-contacts)::-webkit-scrollbar {width:8px}
    html[data-theme] #adminMainContent :is(.tn-bell-list,.tn-chat-history,.tn-chat-contacts)::-webkit-scrollbar-track {background:var(--tn-surface,#fff)}
    html[data-theme] #adminMainContent :is(.tn-bell-list,.tn-chat-history,.tn-chat-contacts)::-webkit-scrollbar-thumb {background:var(--tn-border-strong,#94a3b8);border-radius:10px}

    /* Report cards/rail were fixed blue even when the preference changed. */
    html[data-theme] #adminMainContent .reports-metric-card { background:var(--tn-accent-soft,#dbeafe)!important;border-color:var(--tn-border-strong,#93c5fd)!important;color:var(--tn-text-main,#0f172a)!important; }
    html[data-theme] #adminMainContent .reports-metric-card:hover { background:color-mix(in srgb,var(--tn-accent-soft,#dbeafe) 82%,var(--tn-accent,#2563eb))!important;border-color:var(--tn-accent,#2563eb)!important; }
    html[data-theme] #adminMainContent .reports-metric-card.is-selected { box-shadow:0 0 0 3px var(--tn-accent,#2563eb)!important; }
    html[data-theme] #adminMainContent :is(.reports-metric-label,.reports-metric-arrow,.reports-metric-download) {color:var(--tn-accent-text,#1d4ed8)!important;}
    html[data-theme] #adminMainContent .reports-metric-value {color:var(--tn-text-main,#0f172a)!important;}
    html[data-theme] #adminMainContent .reports-metric-helper {color:var(--tn-text-soft,#334155)!important;}
    html[data-theme] #adminMainContent :is(.reports-metric-download,#reportPreviewRail,#reportPreviewRailTrack,.report-preview-rail-button) {background:var(--tn-surface-soft,#f1f5f9)!important;border-color:var(--tn-border,#e2e8f0)!important;color:var(--tn-accent-text,#1d4ed8)!important;}
    html[data-theme] #adminMainContent :is(.reports-metric-download,.report-preview-rail-button):hover {background:var(--tn-accent-soft,#dbeafe)!important;}
    html[data-theme] #adminMainContent #reportPreviewRailThumb {background:var(--tn-accent,#2563eb)!important;}

    /* Leaflet controls and popups only. Preserve geographic imagery and severity pins. */
    html[data-theme] #barangayMap :is(.leaflet-popup-content-wrapper,.leaflet-popup-tip,.leaflet-bar a,.leaflet-control-attribution,.leaflet-control-layers) {background:var(--tn-surface,#fff)!important;color:var(--tn-text-main,#0f172a)!important;border-color:var(--tn-border,#e2e8f0)!important;}
    html[data-theme] #barangayMap .leaflet-popup-content :is(p,h3,div) {color:var(--tn-text-main,#0f172a)!important;}
    html[data-theme] #barangayMap .leaflet-popup-content a[style] {background:var(--tn-accent,#2563eb)!important;color:var(--tn-accent-foreground,#fff)!important;}
    html[data-theme] #barangayMap :is(.leaflet-popup-close-button,.leaflet-control-attribution a) {color:var(--tn-accent-text,#1d4ed8)!important;}
    html[data-theme] #barangayMap .leaflet-bar a:hover {background:var(--tn-surface-soft,#f1f5f9)!important;}

    /* Use the same variables in staff chat regardless of user role. */
    html[data-theme] #tn-staff-chat .tn-chat-panel {
        --chat-bg:var(--tn-surface,#fff);--chat-fg:var(--tn-text-main,#0f172a);--chat-muted:var(--tn-text-muted,#64748b);
        --chat-line:var(--tn-border,#e2e8f0);--chat-soft:var(--tn-surface-soft,#f1f5f9);--chat-accent:var(--tn-accent,#2563eb);--chat-own:var(--tn-accent-soft,#dbeafe);
    }
    html[data-theme] #tn-staff-chat .tn-chat-form button {color:var(--tn-accent-foreground,#fff)!important;}
    html[data-theme] #tn-staff-chat :is(.tn-chat-toggle,.tn-chat-person,.tn-chat-older,.tn-chat-peer button,.tn-chat-form button),
    html[data-theme] #adminMainContent :is(#themePreferenceTriggerButton,.tn-notification-menu > summary,.tn-bell-action) {cursor:pointer!important;}
    html[data-theme] #tn-staff-chat :is(.tn-chat-toggle,.tn-chat-person,.tn-chat-older,.tn-chat-peer button,.tn-chat-form button) *,
    html[data-theme] #adminMainContent :is(#themePreferenceTriggerButton,.tn-notification-menu > summary,.tn-bell-action) * {cursor:inherit!important;}
    html[data-theme] #adminMainContent .tn-bell-panel {border-color:var(--tn-border,#e2e8f0)!important;}
    html[data-theme] #adminMainContent .tn-bell-list {color-scheme:inherit;}
    html[data-theme] #adminMainContent .tn-bell-row .text-blue-700 {color:var(--tn-accent-text,#1d4ed8)!important;}
    html[data-theme] #adminMainContent .tn-bell-row .bg-blue-100 {background:var(--tn-accent-soft,#dbeafe)!important;}

    html[data-theme="custom"] { --tn-accent-text:color-mix(in srgb,var(--tn-accent) 32%,#0f172a 68%); }
    html[data-theme="custom"] #adminMainContent .tn-c21-dashboard-welcome:not(.tn-dao-ext-active) {background-color:var(--tn-surface)!important;}
    html[data-theme="custom"] #adminMainContent .tn-c21-dashboard-welcome:not(.tn-dao-ext-active)::after {background:linear-gradient(90deg,var(--tn-surface) 0%,color-mix(in srgb,var(--tn-surface) 96%,transparent) 29%,color-mix(in srgb,var(--tn-surface) 74%,transparent) 46%,transparent 100%)!important;}
    html[data-theme="custom"] #adminMainContent .tn-c21-dashboard-welcome:not(.tn-dao-ext-active) .tn-c21-dashboard-welcome__text {color:var(--tn-text-main)!important;}

    /* Custom mode stays an accent system; danger, warning and success keep their meaning. */
    html[data-theme='custom'] #adminMainContent :is(.bg-blue-50,.bg-blue-100,.bg-blue-200,.bg-blue-300,.bg-indigo-50,.bg-indigo-100,.bg-indigo-200,.bg-cyan-50,.bg-cyan-100) {background-color:var(--tn-accent-soft)!important;}
    html[data-theme='custom'] #adminMainContent :is(.text-blue-600,.text-blue-700,.text-blue-800,.text-blue-900,.text-indigo-600,.text-indigo-700,.text-indigo-800,.text-indigo-900,.text-cyan-600,.text-cyan-700,.text-cyan-800) {color:var(--tn-accent-text)!important;}
    html[data-theme='custom'] #adminMainContent :is(.bg-blue-600,.bg-blue-500,.bg-indigo-600,.bg-indigo-500,.bg-cyan-600).text-white {color:var(--tn-accent-foreground)!important;}
    html[data-theme] #adminMainContent .tn-action-icon-edit {background:var(--tn-accent-soft,#dbeafe)!important;border-color:var(--tn-border-strong,#cbd5e1)!important;color:var(--tn-accent-text,#1d4ed8)!important;}
    html[data-theme] #adminMainContent .tn-action-icon-edit:hover {background:color-mix(in srgb,var(--tn-accent-soft,#dbeafe) 80%,var(--tn-accent,#2563eb))!important;}


    /* Semantic surfaces retain distinct status colors with readable dark text contrast. */
html[data-theme='dark'] #adminMainContent :is(.bg-blue-50,.bg-blue-100,.bg-blue-200) {background-color:#162a46!important;}
html[data-theme='dark'] #adminMainContent :is(.text-blue-600,.text-blue-700,.text-blue-800,.text-blue-900,.text-blue-950) {color:#bfdbfe!important;}
html[data-theme='dark'] #adminMainContent :is(.border-blue-100,.border-blue-200,.border-blue-300) {border-color:color-mix(in srgb,#3b82f6 42%,var(--tn-border,#334155))!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:bg-blue-50,.hover\:bg-blue-100,.hover\:bg-blue-200):hover {background-color:color-mix(in srgb,#162a46 84%,#3b82f6)!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:text-blue-700,.hover\:text-blue-800,.hover\:text-blue-900):hover {color:#bfdbfe!important;}
html[data-theme='dark'] #adminMainContent :is(.bg-indigo-50,.bg-indigo-100,.bg-indigo-200) {background-color:#24234a!important;}
html[data-theme='dark'] #adminMainContent :is(.text-indigo-600,.text-indigo-700,.text-indigo-800,.text-indigo-900,.text-indigo-950) {color:#c7d2fe!important;}
html[data-theme='dark'] #adminMainContent :is(.border-indigo-100,.border-indigo-200,.border-indigo-300) {border-color:color-mix(in srgb,#6366f1 42%,var(--tn-border,#334155))!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:bg-indigo-50,.hover\:bg-indigo-100,.hover\:bg-indigo-200):hover {background-color:color-mix(in srgb,#24234a 84%,#6366f1)!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:text-indigo-700,.hover\:text-indigo-800,.hover\:text-indigo-900):hover {color:#c7d2fe!important;}
html[data-theme='dark'] #adminMainContent :is(.bg-cyan-50,.bg-cyan-100,.bg-cyan-200) {background-color:#10333d!important;}
html[data-theme='dark'] #adminMainContent :is(.text-cyan-600,.text-cyan-700,.text-cyan-800,.text-cyan-900,.text-cyan-950) {color:#a5f3fc!important;}
html[data-theme='dark'] #adminMainContent :is(.border-cyan-100,.border-cyan-200,.border-cyan-300) {border-color:color-mix(in srgb,#0891b2 42%,var(--tn-border,#334155))!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:bg-cyan-50,.hover\:bg-cyan-100,.hover\:bg-cyan-200):hover {background-color:color-mix(in srgb,#10333d 84%,#0891b2)!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:text-cyan-700,.hover\:text-cyan-800,.hover\:text-cyan-900):hover {color:#a5f3fc!important;}
html[data-theme='dark'] #adminMainContent :is(.bg-sky-50,.bg-sky-100,.bg-sky-200) {background-color:#123047!important;}
html[data-theme='dark'] #adminMainContent :is(.text-sky-600,.text-sky-700,.text-sky-800,.text-sky-900,.text-sky-950) {color:#bae6fd!important;}
html[data-theme='dark'] #adminMainContent :is(.border-sky-100,.border-sky-200,.border-sky-300) {border-color:color-mix(in srgb,#0284c7 42%,var(--tn-border,#334155))!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:bg-sky-50,.hover\:bg-sky-100,.hover\:bg-sky-200):hover {background-color:color-mix(in srgb,#123047 84%,#0284c7)!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:text-sky-700,.hover\:text-sky-800,.hover\:text-sky-900):hover {color:#bae6fd!important;}
html[data-theme='dark'] #adminMainContent :is(.bg-red-50,.bg-red-100,.bg-red-200) {background-color:#351b25!important;}
html[data-theme='dark'] #adminMainContent :is(.text-red-600,.text-red-700,.text-red-800,.text-red-900,.text-red-950) {color:#fecaca!important;}
html[data-theme='dark'] #adminMainContent :is(.border-red-100,.border-red-200,.border-red-300) {border-color:color-mix(in srgb,#ef4444 42%,var(--tn-border,#334155))!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:bg-red-50,.hover\:bg-red-100,.hover\:bg-red-200):hover {background-color:color-mix(in srgb,#351b25 84%,#ef4444)!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:text-red-700,.hover\:text-red-800,.hover\:text-red-900):hover {color:#fecaca!important;}
html[data-theme='dark'] #adminMainContent :is(.bg-rose-50,.bg-rose-100,.bg-rose-200) {background-color:#351b29!important;}
html[data-theme='dark'] #adminMainContent :is(.text-rose-600,.text-rose-700,.text-rose-800,.text-rose-900,.text-rose-950) {color:#fecdd3!important;}
html[data-theme='dark'] #adminMainContent :is(.border-rose-100,.border-rose-200,.border-rose-300) {border-color:color-mix(in srgb,#f43f5e 42%,var(--tn-border,#334155))!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:bg-rose-50,.hover\:bg-rose-100,.hover\:bg-rose-200):hover {background-color:color-mix(in srgb,#351b29 84%,#f43f5e)!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:text-rose-700,.hover\:text-rose-800,.hover\:text-rose-900):hover {color:#fecdd3!important;}
html[data-theme='dark'] #adminMainContent :is(.bg-amber-50,.bg-amber-100,.bg-amber-200) {background-color:#342817!important;}
html[data-theme='dark'] #adminMainContent :is(.text-amber-600,.text-amber-700,.text-amber-800,.text-amber-900,.text-amber-950) {color:#fde68a!important;}
html[data-theme='dark'] #adminMainContent :is(.border-amber-100,.border-amber-200,.border-amber-300) {border-color:color-mix(in srgb,#d97706 42%,var(--tn-border,#334155))!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:bg-amber-50,.hover\:bg-amber-100,.hover\:bg-amber-200):hover {background-color:color-mix(in srgb,#342817 84%,#d97706)!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:text-amber-700,.hover\:text-amber-800,.hover\:text-amber-900):hover {color:#fde68a!important;}
html[data-theme='dark'] #adminMainContent :is(.bg-yellow-50,.bg-yellow-100,.bg-yellow-200) {background-color:#343017!important;}
html[data-theme='dark'] #adminMainContent :is(.text-yellow-600,.text-yellow-700,.text-yellow-800,.text-yellow-900,.text-yellow-950) {color:#fef08a!important;}
html[data-theme='dark'] #adminMainContent :is(.border-yellow-100,.border-yellow-200,.border-yellow-300) {border-color:color-mix(in srgb,#ca8a04 42%,var(--tn-border,#334155))!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:bg-yellow-50,.hover\:bg-yellow-100,.hover\:bg-yellow-200):hover {background-color:color-mix(in srgb,#343017 84%,#ca8a04)!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:text-yellow-700,.hover\:text-yellow-800,.hover\:text-yellow-900):hover {color:#fef08a!important;}
html[data-theme='dark'] #adminMainContent :is(.bg-orange-50,.bg-orange-100,.bg-orange-200) {background-color:#382518!important;}
html[data-theme='dark'] #adminMainContent :is(.text-orange-600,.text-orange-700,.text-orange-800,.text-orange-900,.text-orange-950) {color:#fed7aa!important;}
html[data-theme='dark'] #adminMainContent :is(.border-orange-100,.border-orange-200,.border-orange-300) {border-color:color-mix(in srgb,#ea580c 42%,var(--tn-border,#334155))!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:bg-orange-50,.hover\:bg-orange-100,.hover\:bg-orange-200):hover {background-color:color-mix(in srgb,#382518 84%,#ea580c)!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:text-orange-700,.hover\:text-orange-800,.hover\:text-orange-900):hover {color:#fed7aa!important;}
html[data-theme='dark'] #adminMainContent :is(.bg-emerald-50,.bg-emerald-100,.bg-emerald-200) {background-color:#12332c!important;}
html[data-theme='dark'] #adminMainContent :is(.text-emerald-600,.text-emerald-700,.text-emerald-800,.text-emerald-900,.text-emerald-950) {color:#a7f3d0!important;}
html[data-theme='dark'] #adminMainContent :is(.border-emerald-100,.border-emerald-200,.border-emerald-300) {border-color:color-mix(in srgb,#10b981 42%,var(--tn-border,#334155))!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:bg-emerald-50,.hover\:bg-emerald-100,.hover\:bg-emerald-200):hover {background-color:color-mix(in srgb,#12332c 84%,#10b981)!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:text-emerald-700,.hover\:text-emerald-800,.hover\:text-emerald-900):hover {color:#a7f3d0!important;}
html[data-theme='dark'] #adminMainContent :is(.bg-green-50,.bg-green-100,.bg-green-200) {background-color:#163324!important;}
html[data-theme='dark'] #adminMainContent :is(.text-green-600,.text-green-700,.text-green-800,.text-green-900,.text-green-950) {color:#bbf7d0!important;}
html[data-theme='dark'] #adminMainContent :is(.border-green-100,.border-green-200,.border-green-300) {border-color:color-mix(in srgb,#22c55e 42%,var(--tn-border,#334155))!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:bg-green-50,.hover\:bg-green-100,.hover\:bg-green-200):hover {background-color:color-mix(in srgb,#163324 84%,#22c55e)!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:text-green-700,.hover\:text-green-800,.hover\:text-green-900):hover {color:#bbf7d0!important;}
html[data-theme='dark'] #adminMainContent :is(.bg-teal-50,.bg-teal-100,.bg-teal-200) {background-color:#103630!important;}
html[data-theme='dark'] #adminMainContent :is(.text-teal-600,.text-teal-700,.text-teal-800,.text-teal-900,.text-teal-950) {color:#99f6e4!important;}
html[data-theme='dark'] #adminMainContent :is(.border-teal-100,.border-teal-200,.border-teal-300) {border-color:color-mix(in srgb,#14b8a6 42%,var(--tn-border,#334155))!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:bg-teal-50,.hover\:bg-teal-100,.hover\:bg-teal-200):hover {background-color:color-mix(in srgb,#103630 84%,#14b8a6)!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:text-teal-700,.hover\:text-teal-800,.hover\:text-teal-900):hover {color:#99f6e4!important;}
html[data-theme='dark'] #adminMainContent :is(.bg-violet-50,.bg-violet-100,.bg-violet-200) {background-color:#2b2345!important;}
html[data-theme='dark'] #adminMainContent :is(.text-violet-600,.text-violet-700,.text-violet-800,.text-violet-900,.text-violet-950) {color:#ddd6fe!important;}
html[data-theme='dark'] #adminMainContent :is(.border-violet-100,.border-violet-200,.border-violet-300) {border-color:color-mix(in srgb,#8b5cf6 42%,var(--tn-border,#334155))!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:bg-violet-50,.hover\:bg-violet-100,.hover\:bg-violet-200):hover {background-color:color-mix(in srgb,#2b2345 84%,#8b5cf6)!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:text-violet-700,.hover\:text-violet-800,.hover\:text-violet-900):hover {color:#ddd6fe!important;}
html[data-theme='dark'] #adminMainContent :is(.bg-purple-50,.bg-purple-100,.bg-purple-200) {background-color:#312342!important;}
html[data-theme='dark'] #adminMainContent :is(.text-purple-600,.text-purple-700,.text-purple-800,.text-purple-900,.text-purple-950) {color:#e9d5ff!important;}
html[data-theme='dark'] #adminMainContent :is(.border-purple-100,.border-purple-200,.border-purple-300) {border-color:color-mix(in srgb,#a855f7 42%,var(--tn-border,#334155))!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:bg-purple-50,.hover\:bg-purple-100,.hover\:bg-purple-200):hover {background-color:color-mix(in srgb,#312342 84%,#a855f7)!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:text-purple-700,.hover\:text-purple-800,.hover\:text-purple-900):hover {color:#e9d5ff!important;}
html[data-theme='dark'] #adminMainContent :is(.bg-pink-50,.bg-pink-100,.bg-pink-200) {background-color:#372139!important;}
html[data-theme='dark'] #adminMainContent :is(.text-pink-600,.text-pink-700,.text-pink-800,.text-pink-900,.text-pink-950) {color:#fbcfe8!important;}
html[data-theme='dark'] #adminMainContent :is(.border-pink-100,.border-pink-200,.border-pink-300) {border-color:color-mix(in srgb,#ec4899 42%,var(--tn-border,#334155))!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:bg-pink-50,.hover\:bg-pink-100,.hover\:bg-pink-200):hover {background-color:color-mix(in srgb,#372139 84%,#ec4899)!important;}
html[data-theme='dark'] #adminMainContent :is(.hover\:text-pink-700,.hover\:text-pink-800,.hover\:text-pink-900):hover {color:#fbcfe8!important;}
html[data-theme='dark'] #adminMainContent .tn-bell-action-danger {color:#fca5a5!important;}
html[data-theme='dark'] #adminMainContent .tn-action-icon-delete {background:#451a23!important;border-color:#7f2938!important;color:#fecaca!important;}
html[data-theme='dark'] #adminMainContent .tn-action-icon-delete:hover {background:#632432!important;}
    @media (prefers-color-scheme: dark) {
html[data-theme='system'] #adminMainContent :is(.bg-blue-50,.bg-blue-100,.bg-blue-200) {background-color:#162a46!important;}
html[data-theme='system'] #adminMainContent :is(.text-blue-600,.text-blue-700,.text-blue-800,.text-blue-900,.text-blue-950) {color:#bfdbfe!important;}
html[data-theme='system'] #adminMainContent :is(.border-blue-100,.border-blue-200,.border-blue-300) {border-color:color-mix(in srgb,#3b82f6 42%,var(--tn-border,#334155))!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:bg-blue-50,.hover\:bg-blue-100,.hover\:bg-blue-200):hover {background-color:color-mix(in srgb,#162a46 84%,#3b82f6)!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:text-blue-700,.hover\:text-blue-800,.hover\:text-blue-900):hover {color:#bfdbfe!important;}
html[data-theme='system'] #adminMainContent :is(.bg-indigo-50,.bg-indigo-100,.bg-indigo-200) {background-color:#24234a!important;}
html[data-theme='system'] #adminMainContent :is(.text-indigo-600,.text-indigo-700,.text-indigo-800,.text-indigo-900,.text-indigo-950) {color:#c7d2fe!important;}
html[data-theme='system'] #adminMainContent :is(.border-indigo-100,.border-indigo-200,.border-indigo-300) {border-color:color-mix(in srgb,#6366f1 42%,var(--tn-border,#334155))!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:bg-indigo-50,.hover\:bg-indigo-100,.hover\:bg-indigo-200):hover {background-color:color-mix(in srgb,#24234a 84%,#6366f1)!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:text-indigo-700,.hover\:text-indigo-800,.hover\:text-indigo-900):hover {color:#c7d2fe!important;}
html[data-theme='system'] #adminMainContent :is(.bg-cyan-50,.bg-cyan-100,.bg-cyan-200) {background-color:#10333d!important;}
html[data-theme='system'] #adminMainContent :is(.text-cyan-600,.text-cyan-700,.text-cyan-800,.text-cyan-900,.text-cyan-950) {color:#a5f3fc!important;}
html[data-theme='system'] #adminMainContent :is(.border-cyan-100,.border-cyan-200,.border-cyan-300) {border-color:color-mix(in srgb,#0891b2 42%,var(--tn-border,#334155))!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:bg-cyan-50,.hover\:bg-cyan-100,.hover\:bg-cyan-200):hover {background-color:color-mix(in srgb,#10333d 84%,#0891b2)!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:text-cyan-700,.hover\:text-cyan-800,.hover\:text-cyan-900):hover {color:#a5f3fc!important;}
html[data-theme='system'] #adminMainContent :is(.bg-sky-50,.bg-sky-100,.bg-sky-200) {background-color:#123047!important;}
html[data-theme='system'] #adminMainContent :is(.text-sky-600,.text-sky-700,.text-sky-800,.text-sky-900,.text-sky-950) {color:#bae6fd!important;}
html[data-theme='system'] #adminMainContent :is(.border-sky-100,.border-sky-200,.border-sky-300) {border-color:color-mix(in srgb,#0284c7 42%,var(--tn-border,#334155))!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:bg-sky-50,.hover\:bg-sky-100,.hover\:bg-sky-200):hover {background-color:color-mix(in srgb,#123047 84%,#0284c7)!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:text-sky-700,.hover\:text-sky-800,.hover\:text-sky-900):hover {color:#bae6fd!important;}
html[data-theme='system'] #adminMainContent :is(.bg-red-50,.bg-red-100,.bg-red-200) {background-color:#351b25!important;}
html[data-theme='system'] #adminMainContent :is(.text-red-600,.text-red-700,.text-red-800,.text-red-900,.text-red-950) {color:#fecaca!important;}
html[data-theme='system'] #adminMainContent :is(.border-red-100,.border-red-200,.border-red-300) {border-color:color-mix(in srgb,#ef4444 42%,var(--tn-border,#334155))!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:bg-red-50,.hover\:bg-red-100,.hover\:bg-red-200):hover {background-color:color-mix(in srgb,#351b25 84%,#ef4444)!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:text-red-700,.hover\:text-red-800,.hover\:text-red-900):hover {color:#fecaca!important;}
html[data-theme='system'] #adminMainContent :is(.bg-rose-50,.bg-rose-100,.bg-rose-200) {background-color:#351b29!important;}
html[data-theme='system'] #adminMainContent :is(.text-rose-600,.text-rose-700,.text-rose-800,.text-rose-900,.text-rose-950) {color:#fecdd3!important;}
html[data-theme='system'] #adminMainContent :is(.border-rose-100,.border-rose-200,.border-rose-300) {border-color:color-mix(in srgb,#f43f5e 42%,var(--tn-border,#334155))!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:bg-rose-50,.hover\:bg-rose-100,.hover\:bg-rose-200):hover {background-color:color-mix(in srgb,#351b29 84%,#f43f5e)!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:text-rose-700,.hover\:text-rose-800,.hover\:text-rose-900):hover {color:#fecdd3!important;}
html[data-theme='system'] #adminMainContent :is(.bg-amber-50,.bg-amber-100,.bg-amber-200) {background-color:#342817!important;}
html[data-theme='system'] #adminMainContent :is(.text-amber-600,.text-amber-700,.text-amber-800,.text-amber-900,.text-amber-950) {color:#fde68a!important;}
html[data-theme='system'] #adminMainContent :is(.border-amber-100,.border-amber-200,.border-amber-300) {border-color:color-mix(in srgb,#d97706 42%,var(--tn-border,#334155))!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:bg-amber-50,.hover\:bg-amber-100,.hover\:bg-amber-200):hover {background-color:color-mix(in srgb,#342817 84%,#d97706)!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:text-amber-700,.hover\:text-amber-800,.hover\:text-amber-900):hover {color:#fde68a!important;}
html[data-theme='system'] #adminMainContent :is(.bg-yellow-50,.bg-yellow-100,.bg-yellow-200) {background-color:#343017!important;}
html[data-theme='system'] #adminMainContent :is(.text-yellow-600,.text-yellow-700,.text-yellow-800,.text-yellow-900,.text-yellow-950) {color:#fef08a!important;}
html[data-theme='system'] #adminMainContent :is(.border-yellow-100,.border-yellow-200,.border-yellow-300) {border-color:color-mix(in srgb,#ca8a04 42%,var(--tn-border,#334155))!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:bg-yellow-50,.hover\:bg-yellow-100,.hover\:bg-yellow-200):hover {background-color:color-mix(in srgb,#343017 84%,#ca8a04)!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:text-yellow-700,.hover\:text-yellow-800,.hover\:text-yellow-900):hover {color:#fef08a!important;}
html[data-theme='system'] #adminMainContent :is(.bg-orange-50,.bg-orange-100,.bg-orange-200) {background-color:#382518!important;}
html[data-theme='system'] #adminMainContent :is(.text-orange-600,.text-orange-700,.text-orange-800,.text-orange-900,.text-orange-950) {color:#fed7aa!important;}
html[data-theme='system'] #adminMainContent :is(.border-orange-100,.border-orange-200,.border-orange-300) {border-color:color-mix(in srgb,#ea580c 42%,var(--tn-border,#334155))!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:bg-orange-50,.hover\:bg-orange-100,.hover\:bg-orange-200):hover {background-color:color-mix(in srgb,#382518 84%,#ea580c)!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:text-orange-700,.hover\:text-orange-800,.hover\:text-orange-900):hover {color:#fed7aa!important;}
html[data-theme='system'] #adminMainContent :is(.bg-emerald-50,.bg-emerald-100,.bg-emerald-200) {background-color:#12332c!important;}
html[data-theme='system'] #adminMainContent :is(.text-emerald-600,.text-emerald-700,.text-emerald-800,.text-emerald-900,.text-emerald-950) {color:#a7f3d0!important;}
html[data-theme='system'] #adminMainContent :is(.border-emerald-100,.border-emerald-200,.border-emerald-300) {border-color:color-mix(in srgb,#10b981 42%,var(--tn-border,#334155))!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:bg-emerald-50,.hover\:bg-emerald-100,.hover\:bg-emerald-200):hover {background-color:color-mix(in srgb,#12332c 84%,#10b981)!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:text-emerald-700,.hover\:text-emerald-800,.hover\:text-emerald-900):hover {color:#a7f3d0!important;}
html[data-theme='system'] #adminMainContent :is(.bg-green-50,.bg-green-100,.bg-green-200) {background-color:#163324!important;}
html[data-theme='system'] #adminMainContent :is(.text-green-600,.text-green-700,.text-green-800,.text-green-900,.text-green-950) {color:#bbf7d0!important;}
html[data-theme='system'] #adminMainContent :is(.border-green-100,.border-green-200,.border-green-300) {border-color:color-mix(in srgb,#22c55e 42%,var(--tn-border,#334155))!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:bg-green-50,.hover\:bg-green-100,.hover\:bg-green-200):hover {background-color:color-mix(in srgb,#163324 84%,#22c55e)!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:text-green-700,.hover\:text-green-800,.hover\:text-green-900):hover {color:#bbf7d0!important;}
html[data-theme='system'] #adminMainContent :is(.bg-teal-50,.bg-teal-100,.bg-teal-200) {background-color:#103630!important;}
html[data-theme='system'] #adminMainContent :is(.text-teal-600,.text-teal-700,.text-teal-800,.text-teal-900,.text-teal-950) {color:#99f6e4!important;}
html[data-theme='system'] #adminMainContent :is(.border-teal-100,.border-teal-200,.border-teal-300) {border-color:color-mix(in srgb,#14b8a6 42%,var(--tn-border,#334155))!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:bg-teal-50,.hover\:bg-teal-100,.hover\:bg-teal-200):hover {background-color:color-mix(in srgb,#103630 84%,#14b8a6)!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:text-teal-700,.hover\:text-teal-800,.hover\:text-teal-900):hover {color:#99f6e4!important;}
html[data-theme='system'] #adminMainContent :is(.bg-violet-50,.bg-violet-100,.bg-violet-200) {background-color:#2b2345!important;}
html[data-theme='system'] #adminMainContent :is(.text-violet-600,.text-violet-700,.text-violet-800,.text-violet-900,.text-violet-950) {color:#ddd6fe!important;}
html[data-theme='system'] #adminMainContent :is(.border-violet-100,.border-violet-200,.border-violet-300) {border-color:color-mix(in srgb,#8b5cf6 42%,var(--tn-border,#334155))!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:bg-violet-50,.hover\:bg-violet-100,.hover\:bg-violet-200):hover {background-color:color-mix(in srgb,#2b2345 84%,#8b5cf6)!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:text-violet-700,.hover\:text-violet-800,.hover\:text-violet-900):hover {color:#ddd6fe!important;}
html[data-theme='system'] #adminMainContent :is(.bg-purple-50,.bg-purple-100,.bg-purple-200) {background-color:#312342!important;}
html[data-theme='system'] #adminMainContent :is(.text-purple-600,.text-purple-700,.text-purple-800,.text-purple-900,.text-purple-950) {color:#e9d5ff!important;}
html[data-theme='system'] #adminMainContent :is(.border-purple-100,.border-purple-200,.border-purple-300) {border-color:color-mix(in srgb,#a855f7 42%,var(--tn-border,#334155))!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:bg-purple-50,.hover\:bg-purple-100,.hover\:bg-purple-200):hover {background-color:color-mix(in srgb,#312342 84%,#a855f7)!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:text-purple-700,.hover\:text-purple-800,.hover\:text-purple-900):hover {color:#e9d5ff!important;}
html[data-theme='system'] #adminMainContent :is(.bg-pink-50,.bg-pink-100,.bg-pink-200) {background-color:#372139!important;}
html[data-theme='system'] #adminMainContent :is(.text-pink-600,.text-pink-700,.text-pink-800,.text-pink-900,.text-pink-950) {color:#fbcfe8!important;}
html[data-theme='system'] #adminMainContent :is(.border-pink-100,.border-pink-200,.border-pink-300) {border-color:color-mix(in srgb,#ec4899 42%,var(--tn-border,#334155))!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:bg-pink-50,.hover\:bg-pink-100,.hover\:bg-pink-200):hover {background-color:color-mix(in srgb,#372139 84%,#ec4899)!important;}
html[data-theme='system'] #adminMainContent :is(.hover\:text-pink-700,.hover\:text-pink-800,.hover\:text-pink-900):hover {color:#fbcfe8!important;}
html[data-theme='system'] #adminMainContent .tn-bell-action-danger {color:#fca5a5!important;}
html[data-theme='system'] #adminMainContent .tn-action-icon-delete {background:#451a23!important;border-color:#7f2938!important;color:#fecaca!important;}
html[data-theme='system'] #adminMainContent .tn-action-icon-delete:hover {background:#632432!important;}
    }
}

/* TN_UNIFORM_MONITORING_V1 — shared authenticated website presentation. */
@media screen {
    /* A low-glare light palette, with enough separation between surfaces. */
    html:is([data-theme='light'],[data-theme='white']) {
        --tn-page-bg:#dce3ea;
        --tn-surface:#e9edf2;
        --tn-surface-muted:#e2e8ee;
        --tn-surface-soft:#d9e2eb;
        --tn-border:#c3ced9;
        --tn-border-strong:#a7b6c5;
        --tn-text-faint:#526579;
    }
    @media (prefers-color-scheme:light) {
        html[data-theme='system'] {
            --tn-page-bg:#dce3ea;
            --tn-surface:#e9edf2;
            --tn-surface-muted:#e2e8ee;
            --tn-surface-soft:#d9e2eb;
            --tn-border:#c3ced9;
            --tn-border-strong:#a7b6c5;
            --tn-text-faint:#526579;
        }
    }
    html[data-theme='custom'] {
        --tn-page-bg:color-mix(in srgb,#dce3ea 94%,var(--tn-accent) 6%);
        --tn-surface:color-mix(in srgb,#e9edf2 95%,var(--tn-accent) 5%);
        --tn-surface-muted:color-mix(in srgb,#e2e8ee 93%,var(--tn-accent) 7%);
        --tn-surface-soft:color-mix(in srgb,#d9e2eb 90%,var(--tn-accent) 10%);
        --tn-border:color-mix(in srgb,#c3ced9 90%,var(--tn-accent) 10%);
        --tn-border-strong:color-mix(in srgb,#a7b6c5 85%,var(--tn-accent) 15%);
        --tn-text-faint:#526579;
    }
    html[data-theme] {
        --tn-monitor-bg:var(--tn-surface);
        --tn-monitor-icon:var(--tn-surface-soft);
        --tn-monitor-hover:color-mix(in srgb,var(--tn-surface) 93%,var(--tn-accent) 7%);
        --tn-monitor-hover-border:color-mix(in srgb,var(--tn-border-strong) 60%,var(--tn-accent) 40%);
    }

    /* Preserve the photo and news overlay; replace only the greeting's bright fade. */
    html[data-theme] #adminMainContent .tn-c21-dashboard-welcome:not(.tn-dao-ext-active) {
        background-color:var(--tn-surface)!important;
    }
    html[data-theme] #adminMainContent .tn-c21-dashboard-welcome:not(.tn-dao-ext-active)::after {
        background:linear-gradient(90deg,var(--tn-surface) 0%,color-mix(in srgb,var(--tn-surface) 96%,transparent) 29%,color-mix(in srgb,var(--tn-surface) 74%,transparent) 46%,color-mix(in srgb,var(--tn-surface) 15%,transparent) 76%,transparent 100%)!important;
    }
    html[data-theme] #adminMainContent .tn-c21-dashboard-welcome:not(.tn-dao-ext-active) .tn-c21-dashboard-welcome__text {
        color:var(--tn-text-main)!important;
    }

    /* Shared monitoring card shape: dashboard links, weather tiles, user/alert
       counts, hotline cards, announcement rows and report metric cards.
       Do not select badge spans, form controls, action buttons or map markers. */
    html[data-theme] #adminMainContent main :is(.grid > :is(a,div,section,article).rounded-2xl:is(.border,.p-4,.p-5,.p-6),.space-y-4 > div.rounded-2xl.border.p-6.shadow-sm,article.rounded-2xl.border.shadow-sm,section > div.rounded-2xl.border.p-6.shadow-sm,.reports-metric-card):not([role='alert']):not(.tn-c21-dashboard-welcome) {
        background-color:var(--tn-monitor-bg)!important;
        border-color:var(--tn-border)!important;
        color:var(--tn-text-main)!important;
    }
    /* Keep labels and metric values neutral rather than a different hue per card. */
    html[data-theme] #adminMainContent main .grid > :is(a,div).rounded-2xl :is(p.text-2xl,p.text-3xl,p.text-4xl) {
        color:var(--tn-text-main)!important;
    }
    html[data-theme] #adminMainContent main .grid > :is(a,.tn-duty-monitor).rounded-2xl :is(p.text-sm,p.text-xs):not(.rounded-full) {
        color:var(--tn-text-soft)!important;
    }
    html[data-theme] #adminMainContent main :is(.grid > a.rounded-2xl,.grid > div.rounded-2xl,.space-y-4 > div.rounded-2xl.border.p-6.shadow-sm,article.rounded-2xl.border.shadow-sm) > :is(.h-12.w-12.rounded-xl,.h-12.w-12.rounded-2xl),
    html[data-theme] #adminMainContent main .space-y-4 > div.rounded-2xl.border.p-6.shadow-sm .h-12.w-12.rounded-xl {
        background-color:var(--tn-monitor-icon)!important;
        color:var(--tn-text-soft)!important;
    }
    html[data-theme] #adminMainContent main .reports-metric-card .reports-metric-value {
        color:var(--tn-text-main)!important;
    }
    html[data-theme] #adminMainContent main .reports-metric-card :is(.reports-metric-label,.reports-metric-helper) {
        color:var(--tn-text-soft)!important;
    }
    /* Monitoring-only duty cards retain theme hover without any navigation affordance. */
    html[data-theme] #adminMainContent main .tn-duty-monitor,
    html[data-theme] #adminMainContent main .tn-duty-monitor * {cursor:default!important;}
    /* Use the same theme hover for monitoring cards. Only actual links receive keyboard focus. */
    html[data-theme] #adminMainContent main :is(.grid > a.rounded-2xl,.grid > .tn-duty-monitor.rounded-2xl,.reports-metric-card) {
        transition:background-color .18s ease,border-color .18s ease,box-shadow .18s ease,transform .18s ease!important;
    }
    html[data-theme] #adminMainContent main :is(.grid > :is(a,div,section,article).rounded-2xl:is(.border,.p-4,.p-5,.p-6),.space-y-4 > div.rounded-2xl.border.p-6.shadow-sm,article.rounded-2xl.border.shadow-sm,section > div.rounded-2xl.border.p-6.shadow-sm,.reports-metric-card):not([role='alert']):not(.tn-c21-dashboard-welcome):is(a,.tn-duty-monitor,.reports-metric-card):is(:hover,:focus-visible) {
        background-color:var(--tn-monitor-hover)!important;
        border-color:var(--tn-monitor-hover-border)!important;
        box-shadow:0 4px 14px color-mix(in srgb,var(--tn-accent) 13%,transparent)!important;
    }
    html[data-theme] #adminMainContent main :is(.grid > a.rounded-2xl,.reports-metric-card):focus-visible {
        outline:2px solid var(--tn-accent)!important;
        outline-offset:2px;
    }
    html[data-theme] #adminMainContent main :is(.grid > :is(a,div,section,article).rounded-2xl:is(.border,.p-4,.p-5,.p-6),.space-y-4 > div.rounded-2xl.border.p-6.shadow-sm,article.rounded-2xl.border.shadow-sm,section > div.rounded-2xl.border.p-6.shadow-sm,.reports-metric-card):not([role='alert']):not(.tn-c21-dashboard-welcome).reports-metric-card.is-selected {
        border-color:var(--tn-accent)!important;
        box-shadow:0 0 0 2px var(--tn-accent)!important;
    }
    /* Textual status pills, warning blocks, delete controls and severity
       markers keep the existing theme coverage and semantic colors. */
    @media (prefers-reduced-motion:reduce) {
        html[data-theme] #adminMainContent main :is(.grid > a.rounded-2xl,.grid > .tn-duty-monitor.rounded-2xl,.reports-metric-card) {
            transition:none!important;
            transform:none!important;
            translate:none!important;
        }
    }
}

/* TN_SOFT_WHITE_V2: reduce glare in light palettes only. */
@media screen {
    html:is([data-theme='light'], [data-theme='white']) {
        --tn-page-bg: #cfd7df;
        --tn-surface: #dce2e8;
        --tn-surface-muted: #d6dde4;
        --tn-surface-soft: #cbd5de;
        --tn-border: #b7c3ce;
        --tn-border-strong: #9eafbf;
        --tn-text-muted: #475569;
        --tn-text-faint: #3f5063;
    }
    @media (prefers-color-scheme: light) {
        html[data-theme='system'] {
            --tn-page-bg: #cfd7df;
            --tn-surface: #dce2e8;
            --tn-surface-muted: #d6dde4;
            --tn-surface-soft: #cbd5de;
            --tn-border: #b7c3ce;
            --tn-border-strong: #9eafbf;
            --tn-text-muted: #475569;
            --tn-text-faint: #3f5063;
        }
    }
    html[data-theme='custom'] {
        --tn-page-bg: color-mix(in srgb, #cfd7df 94%, var(--tn-accent) 6%);
        --tn-surface: color-mix(in srgb, #dce2e8 95%, var(--tn-accent) 5%);
        --tn-surface-muted: color-mix(in srgb, #d6dde4 93%, var(--tn-accent) 7%);
        --tn-surface-soft: color-mix(in srgb, #cbd5de 90%, var(--tn-accent) 10%);
        --tn-border: color-mix(in srgb, #b7c3ce 90%, var(--tn-accent) 10%);
        --tn-border-strong: color-mix(in srgb, #9eafbf 85%, var(--tn-accent) 15%);
        --tn-text-muted: #3f5063;
        --tn-text-faint: #3f5063;
        --tn-accent-soft: color-mix(in srgb, var(--tn-surface) 86%, var(--tn-accent) 14%);
    }
}
</style>

{{-- TN_GLOBAL_MODAL_GEOMETRY_V1: shared authenticated website dialogs. --}}
<style>
@media screen {
    /* Full-viewport form dialogs must cover the sticky header and sidebar.
       Scope to centered overlays in main, not header menus, chat, bell or cards. */
    #adminMainContent main .fixed.inset-0.items-center.justify-center {
        --tn-modal-gap: clamp(12px, 2.5vw, 24px);
        --tn-modal-radius: 1rem;
        box-sizing: border-box;
        padding: var(--tn-modal-gap);
    }

    #adminMainContent main .fixed.inset-0.items-center.justify-center:not(#reportRecordPreviewModal) {
        z-index: 1000;
    }

    /* Only direct scrollable dialog panels: preserve their existing max widths,
       forms, open/close handlers, and nested scrolling widgets. */
    #adminMainContent main .fixed.inset-0.items-center.justify-center > .overflow-y-auto.rounded-2xl {
        box-sizing: border-box;
        min-width: 0;
        min-height: 0;
        max-height: min(90vh, calc(100vh - 2 * var(--tn-modal-gap)));
        max-height: min(90dvh, calc(100dvh - 2 * var(--tn-modal-gap)));
        border-radius: var(--tn-modal-radius);
        overflow-x: hidden;
        overflow-y: auto;
        overscroll-behavior-y: contain;
        scrollbar-width: thin;
        scrollbar-color: var(--tn-border-strong, #94a3b8) transparent;
        /* TN_GLOBAL_MODAL_SCROLL_INSET_V2: native scrollbars (including OS
           arrow buttons) occupy the padding box, so inset that box with a
           transparent border. Unlike track margins this also moves buttons. */
        border-block: 12px solid transparent;
        border-inline-end: 8px solid transparent;
        background-clip: border-box;
        /* Native scrollbar painting must stay inside all four rounded corners. */
        clip-path: inset(0 round var(--tn-modal-radius));
    }

    /* Report preview owns a separate scrolling body and custom scroll rail.
       Retain its own height/width and high stacking layer. */
    #adminMainContent main #reportRecordPreviewPanel {
        max-height: min(72vh, calc(100vh - 2 * var(--tn-modal-gap)));
        max-height: min(72dvh, calc(100dvh - 2 * var(--tn-modal-gap)));
        border-radius: var(--tn-modal-radius);
        overflow: hidden;
    }

    /* The record preview has its own custom scrollbar and arrow buttons. */
    #adminMainContent main #reportPreviewRail {
        margin-block: 12px;
        margin-inline-end: 8px;
        border-radius: 8px;
        overflow: hidden;
    }

    /* Existing shared confirmation modal already sits above the header.
       Keep it usable on short screens without changing its layout or actions. */
    .tn-confirm-dialog {
        box-sizing: border-box;
        max-height: calc(100vh - 44px);
        max-height: calc(100dvh - 44px);
        overflow-y: auto;
        overscroll-behavior-y: contain;
        border-block: 12px solid transparent;
        border-inline-end: 8px solid transparent;
        background-clip: border-box;
        outline: 1px solid var(--tn-border, #e2e8f0);
        outline-offset: -1px;
    }
}
</style>

<style>
/* Branding separator is an inset, softly fading accent rather than a full white line. */
#adminSidebar .tn-sidebar-brand {position:relative;z-index:1;border-bottom:0!important;}
#adminSidebar .tn-sidebar-brand::after {content:"";position:absolute;left:24px;right:24px;bottom:0;height:1px;background:linear-gradient(90deg,transparent,rgba(255,255,255,.24),transparent);pointer-events:none;}
#adminSidebar .tn-sidebar-art {position:absolute;inset:0;background-size:cover;background-position:center;background-repeat:no-repeat;pointer-events:none;z-index:0;}
#adminSidebar > nav {position:relative;z-index:1;}
html[data-theme] #adminSidebar:has(.tn-sidebar-art) .tn-sidebar-brand, html[data-theme] #adminSidebar:has(.tn-sidebar-art) > nav a:not([class*="bg-blue-600"]) {color:#fff!important;}
html[data-theme] #adminSidebar:has(.tn-sidebar-art) .tn-sidebar-brand p {color:#e2e8f0!important;}
html[data-theme] #adminSidebar:has(.tn-sidebar-art) > nav a:not([class*="bg-blue-600"]):hover {background:rgba(255,255,255,.16)!important;}
.tn-sidebar-preview {width:132px;height:360px;flex-shrink:0;display:flex;flex-direction:column;gap:22px;padding:18px 12px;border-radius:14px;background-color:#172554;background-size:cover;background-position:center;color:#fff!important;font-size:12px;}
/* Keep notices readable under every theme and OS color preference. */
html[data-theme] #adminMainContent .tn-hotline-guidance {background:var(--tn-surface-soft,#eff6ff)!important;color:var(--tn-text-main,#0f172a)!important;border-color:var(--tn-border-strong,#cbd5e1)!important;box-shadow:none!important;}
html[data-theme] #adminMainContent .tn-hotline-guidance p {color:var(--tn-text-main,#0f172a)!important;}
html[data-theme] #adminMainContent .tn-weather-advisory {background:var(--tn-surface,#fff)!important;border-color:color-mix(in srgb,var(--tn-accent,#2563eb) 55%,var(--tn-border,#e2e8f0))!important;color:var(--tn-text-main,#0f172a)!important;box-shadow:inset 3px 0 var(--tn-accent,#2563eb)!important;transition:box-shadow .18s ease,border-color .18s ease;}
html[data-theme] #adminMainContent .tn-weather-advisory a {color:var(--tn-accent-text,#1d4ed8);}
html[data-theme] #adminMainContent .tn-weather-advisory:hover,html[data-theme] #adminMainContent .tn-weather-advisory:focus-within {border-color:var(--tn-accent,#2563eb)!important;}
</style>

<style>
.tn-weather-advisory-summary {display:flex;align-items:center;justify-content:space-between;gap:12px;cursor:pointer;list-style:none;}
.tn-weather-advisory-summary::-webkit-details-marker {display:none;}
.tn-weather-advisory-chevron {font-size:1.1rem;transition:transform .18s ease;}
.tn-weather-advisory[open] .tn-weather-advisory-chevron {transform:rotate(180deg);}
.tn-weather-advisory-summary:focus-visible {outline:2px solid var(--tn-accent,#2563eb);outline-offset:4px;border-radius:4px;}
@media (prefers-reduced-motion:reduce) {.tn-weather-advisory,.tn-weather-advisory-chevron {transition:none!important;}}
</style>

<style>
/* Branding is not an active navigation item. Preserve the image underneath. */
html[data-theme] #adminSidebar .tn-sidebar-brand,html[data-theme] #adminSidebar .tn-sidebar-brand:hover,html[data-theme] #adminSidebar .tn-sidebar-brand:active,html[data-theme] #adminSidebar .tn-sidebar-brand:focus-visible {background:transparent!important;box-shadow:none!important;}
html[data-theme] #adminSidebar .tn-sidebar-brand > div:first-child {background:transparent!important;box-shadow:none!important;}
html[data-theme] #adminSidebar .tn-sidebar-brand:focus-visible {outline:2px solid currentColor;outline-offset:-4px;}
/* Only the Admin branding link is interactive; other roles keep a static brand. */
html[data-theme] #adminSidebar a.tn-sidebar-brand[href],
html[data-theme] #adminSidebar a.tn-sidebar-brand[href] * {cursor:pointer!important;}
html[data-theme] #adminSidebar a.tn-sidebar-brand[href]:is(:hover,:focus-visible) {background:rgba(255,255,255,.12)!important;}
html[data-theme] #adminSidebar a.tn-sidebar-brand[href]:active {background:rgba(255,255,255,.22)!important;}
html[data-theme] #adminSidebar a.tn-sidebar-brand[href]:focus-visible {outline:2px solid rgba(255,255,255,.8);outline-offset:-4px;}
html[data-theme] #adminSidebar a.tn-sidebar-brand[href][aria-current='page'] {background:rgba(255,255,255,.12)!important;}
html[data-theme] .tn-hotline-guidance {box-shadow:none!important;border-inline-start-width:1px!important;}
</style>
