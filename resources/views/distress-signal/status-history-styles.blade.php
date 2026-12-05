<style>
.tn-sos-history-list {--tn-history-gap:16px;display:grid;gap:var(--tn-history-gap);padding:8px 12px 12px;max-height:none;overflow:visible;}
.tn-sos-history-list > .tn-history-entry {position:relative;min-width:0;border-left:0!important;margin:0!important;padding-left:24px!important;}
.tn-sos-history-list > .tn-history-entry:not(:last-child)::before {content:"";position:absolute;left:5px;top:12px;bottom:calc(-1 * var(--tn-history-gap) - 12px);width:2px;background:var(--tn-accent,#2563eb);opacity:.48;}
.tn-sos-history-list > .tn-history-entry > .absolute {position:absolute;left:0!important;top:6px!important;width:12px;height:12px;border-radius:50%;background:var(--tn-accent,#2563eb)!important;}
.tn-sos-history-list .tn-history-status {background:var(--tn-accent-soft,#dbeafe)!important;color:var(--tn-accent-text,#1d4ed8)!important;border-color:color-mix(in srgb,var(--tn-accent,#2563eb) 30%,var(--tn-border,#cbd5e1))!important;}
 .tn-sos-history-shell {min-width:0;}
.tn-sos-history-shell > .tn-sos-history-list {min-width:0;max-height:none!important;overflow:visible!important;scrollbar-gutter:auto!important;}
#distressLocationStatus[data-location-state="confirmed"], .tn-location-confirmed {color:#15803d!important;font-weight:700;}
#distressLocationStatus[data-location-state="cached"], .tn-location-cached {color:#a16207!important;font-weight:600;}
html[data-theme="dark"] #distressLocationStatus[data-location-state="confirmed"], html[data-theme="dark"] .tn-location-confirmed {color:#86efac!important;}
html[data-theme="dark"] #distressLocationStatus[data-location-state="cached"], html[data-theme="dark"] .tn-location-cached {color:#fde68a!important;}
@media(prefers-color-scheme:dark){html[data-theme="system"] #distressLocationStatus[data-location-state="confirmed"],html[data-theme="system"] .tn-location-confirmed{color:#86efac!important;}html[data-theme="system"] #distressLocationStatus[data-location-state="cached"],html[data-theme="system"] .tn-location-cached{color:#fde68a!important;}}
</style>
