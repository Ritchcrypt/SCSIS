<style>
#adminMainContent .tn-incident-group > section {border-top:1px solid var(--tn-border,#cbd5e1);min-width:0;}
#adminMainContent .tn-incident-group > section > .border-b {border-bottom:0!important;padding-bottom:0;}
#adminMainContent .tn-incident-group > section > .p-6 {padding-top:1rem;}
#adminMainContent .tn-incident-group [hidden] {display:none!important;}
#adminMainContent #tnIncidentCustom[hidden],#adminMainContent #tnIncidentPreview[hidden] {display:none!important;}
#adminMainContent .tn-incident-compact .tn-incident-group > .p-6,
#adminMainContent .tn-incident-compact section > .p-6 {padding:16px 20px;}
#adminMainContent .tn-incident-compact .tn-incident-group > .border-b,
#adminMainContent .tn-incident-compact section > .border-b {padding:13px 20px;}
#adminMainContent .tn-incident-response-grid {display:grid;grid-template-columns:minmax(0,1fr);align-items:stretch;}
#adminMainContent .tn-incident-response-grid > * {min-width:0;}
#adminMainContent .tn-incident-response-actions > section + section {border-top:1px solid var(--tn-border-strong,#cbd5e1);}
#adminMainContent .tn-incident-location {border-top:1px solid var(--tn-border-strong,#cbd5e1);}
#adminMainContent .tn-history-list {max-height:360px;overflow-y:auto;overscroll-behavior:contain;scrollbar-width:thin;padding:4px 10px;scrollbar-color:var(--tn-border-strong,#94a3b8) transparent;}
#adminMainContent .tn-history-controls {display:flex;gap:6px;justify-content:flex-end;margin-bottom:8px;}
#adminMainContent .tn-history-controls button {width:34px;height:34px;border-radius:10px;border:1px solid var(--tn-border-strong,#cbd5e1);background:var(--tn-surface,#fff);color:var(--tn-text-main,#0f172a);}
#adminMainContent .tn-history-controls button:hover {background:var(--tn-accent-soft,#dbeafe);}
#adminMainContent .tn-incident-location #incidentDetailMap {height:clamp(220px,30vh,300px);}
@media (min-width:1100px) {
 #adminMainContent .tn-incident-staff-grid {grid-template-columns:minmax(0,1fr) minmax(0,1fr);}
 #adminMainContent .tn-incident-staff-grid > .tn-incident-context {border-left:1px solid var(--tn-border-strong,#cbd5e1);}
}
#adminMainContent .tn-incident-context {min-width:0;display:flex;flex-direction:column;}
#adminMainContent .tn-incident-context > section {min-width:0;}
#adminMainContent .tn-incident-compact .tn-incident-context section > .p-6,
#adminMainContent .tn-incident-compact .tn-incident-context section > .space-y-5 {padding:14px 18px;}
#adminMainContent .tn-incident-compact .tn-incident-context section > .border-b {padding:12px 18px;}
#adminMainContent .tn-history-list {padding:7px 12px 8px 14px;}
#adminMainContent .tn-history-entry {border-left:0!important;position:relative;}
#adminMainContent .tn-history-entry:not(:last-child)::before {content:"";position:absolute;left:0;top:8px;bottom:-24px;width:2px;background:var(--tn-border-strong,#cbd5e1);}
#adminMainContent .tn-history-entry > .absolute {left:-5px!important;}
#adminMainContent .tn-agency-summary {display:flex;align-items:center;justify-content:space-between;gap:8px;list-style:none;}
#adminMainContent .tn-agency-summary::-webkit-details-marker {display:none;}
#adminMainContent .tn-agency-summary::marker {content:"";}
#adminMainContent .tn-agency-chevron {flex:0 0 1em;display:block;width:1em;text-align:center;transform-origin:center;}
#adminMainContent .tn-agency-editor[open] > summary .tn-agency-chevron {transform:rotate(180deg);}
#adminMainContent .tn-agency-remove-row {display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:8px;}
@media(max-width:640px){#adminMainContent .tn-agency-remove-row{grid-template-columns:minmax(0,1fr);}}
@media(max-width:1099px){#adminMainContent .tn-incident-context {border-top:1px solid var(--tn-border-strong,#cbd5e1);}}

/* TN13: consistent header divider geometry and theme-aware history timeline. */
#adminMainContent .tn-incident-compact .tn-incident-response-actions > section > .border-b,
#adminMainContent .tn-incident-compact .tn-incident-context > section > .border-b {
    min-height:52px;box-sizing:border-box;padding:12px 20px!important;display:flex;align-items:center;
    border-bottom:1px solid var(--tn-border-strong,#cbd5e1)!important;
}
#adminMainContent .tn-incident-context > section + section {border-top:1px solid var(--tn-border-strong,#cbd5e1);}
#adminMainContent .tn-incident-staff-grid > .tn-incident-context {align-self:stretch;min-height:100%;}
#adminMainContent .tn-history-list {--tn-history-gap:16px;display:grid;gap:var(--tn-history-gap);padding:8px 12px 12px;}
#adminMainContent .tn-history-list > .tn-history-entry {margin:0!important;padding-left:24px!important;min-width:0;}
#adminMainContent .tn-history-entry:not(:last-child)::before {left:5px;top:12px;bottom:calc(-1 * var(--tn-history-gap) - 12px);width:2px;background:var(--tn-accent,#2563eb);opacity:.48;}
#adminMainContent .tn-history-entry > .absolute {left:0!important;top:6px!important;width:12px;height:12px;border-radius:50%;background:var(--tn-accent,#2563eb)!important;}
#adminMainContent .tn-history-entry .tn-history-status {background:var(--tn-accent-soft,#dbeafe)!important;color:var(--tn-accent-text,#1d4ed8)!important;border-color:color-mix(in srgb,var(--tn-accent,#2563eb) 30%,var(--tn-border,#cbd5e1))!important;}
#adminMainContent .tn-incident-compact .tn-incident-context section > .p-6 {padding:14px 20px;}
@media(max-width:1099px){#adminMainContent .tn-incident-staff-grid > .tn-incident-context{min-height:0;}}
#adminMainContent .tn-incident-history #tnEscalationReasonPreview {overflow-wrap:anywhere;}
</style>
