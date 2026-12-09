{{-- Shared authenticated website presentation; no role, data or workflow changes. --}}
<style id="tn-global-ui-consistency-v1">
@media screen {
    /* Author display rules must not override explicit hidden states. */
    html body [hidden]:not([hidden="until-found"]), html body [x-cloak] { display: none !important; }

    html[data-theme] {
        --tn-ui-gutter: clamp(16px, 3vw, 32px);
        --tn-ui-header-gutter: clamp(12px, 3vw, 32px);
        --tn-ui-control-size: 44px;
        --tn-ui-control-radius: 12px;
        --tn-ui-panel-radius: 16px;
        --tn-ui-panel-shadow: 0 12px 34px rgb(15 23 42 / .22);
    }

    /* One shell for Admin, Official and Resident. Keep sidebar state/animation. */
    html[data-theme] #adminMainContent { min-width: 0; }
    html[data-theme] #adminMainContent > header {
        padding-inline: var(--tn-ui-header-gutter);
        gap: 8px;
    }
    html[data-theme] #adminMainContent > header > .ml-auto {
        min-width: 0;
        gap: clamp(6px, 1vw, 12px);
    }
    html[data-theme] #adminMainContent > main {
        min-width: 0;
        padding: var(--tn-ui-gutter);
    }
    html[data-theme] #adminMainContent > main > .grid > *,
    html[data-theme] #adminMainContent > main > .space-y-6 > .grid > *,
    html[data-theme] #adminMainContent > main .overflow-x-auto {
        min-width: 0;
        max-width: 100%;
    }

    /* Common header control geometry; keep existing colored icons and badges. */
    html[data-theme] #adminMainContent > header :is(
        #sidebarToggleButton, #themePreferenceTriggerButton,
        .tn-notification-menu > summary, #tn-staff-chat .tn-chat-toggle,
        #tn-header-account .tn-account-trigger
    ) {
        box-sizing: border-box;
        height: var(--tn-ui-control-size);
        min-height: var(--tn-ui-control-size);
        border-radius: var(--tn-ui-control-radius);
        border-color: var(--tn-border) !important;
        background-color: var(--tn-surface) !important;
        color: var(--tn-text-soft) !important;
    }
    html[data-theme] #adminMainContent > header :is(
        #sidebarToggleButton, #themePreferenceTriggerButton,
        .tn-notification-menu > summary, #tn-staff-chat .tn-chat-toggle
    ) {
        width: var(--tn-ui-control-size);
        flex-shrink: 0;
    }
    html[data-theme] #adminMainContent > header :is(
        #sidebarToggleButton, #themePreferenceTriggerButton,
        .tn-notification-menu > summary, #tn-staff-chat .tn-chat-toggle,
        #tn-header-account .tn-account-trigger
    ):is(:hover, :focus-visible) {
        background-color: var(--tn-surface-soft) !important;
        border-color: var(--tn-border-strong) !important;
    }
    html[data-theme] #adminMainContent > header :is(
        #sidebarToggleButton, #themePreferenceTriggerButton,
        .tn-notification-menu > summary, #tn-staff-chat .tn-chat-toggle,
        #tn-header-account .tn-account-trigger
    ):focus-visible {
        outline: 2px solid var(--tn-accent) !important;
        outline-offset: 2px;
    }

    /* Menus share the same top/right alignment and surface in every theme. */
    html[data-theme] #adminMainContent > header :is(
        #themePreferenceDetails > div.fixed, .tn-bell-panel,
        #tn-staff-chat .tn-chat-panel, #tn-header-account .tn-account-panel
    ) {
        position: fixed;
        inset-inline-end: var(--tn-ui-header-gutter);
        top: 72px;
        max-width: calc(100% - 2 * var(--tn-ui-header-gutter));
        max-width: calc(100vw - 2 * var(--tn-ui-header-gutter));
        border-radius: var(--tn-ui-panel-radius);
        border-color: var(--tn-border) !important;
        background-color: var(--tn-surface) !important;
        color: var(--tn-text-main) !important;
        box-shadow: var(--tn-ui-panel-shadow);
    }
    html[data-theme] #adminMainContent > header :is(
        #themePreferenceDetails > div.fixed, #tn-header-account .tn-account-panel
    ) {
        max-height: calc(100vh - 84px);
        max-height: calc(100dvh - 84px);
        overflow-y: auto;
        overscroll-behavior-y: contain;
        scrollbar-color: var(--tn-border-strong) var(--tn-surface);
    }
    html[data-theme] #adminMainContent > header #tn-staff-chat .tn-chat-panel {
        --chat-bg: var(--tn-surface);
        --chat-fg: var(--tn-text-main);
        --chat-muted: var(--tn-text-muted);
        --chat-line: var(--tn-border);
        --chat-soft: var(--tn-surface-soft);
        --chat-accent: var(--tn-accent);
        --chat-own: var(--tn-accent-soft);
    }
    html[data-theme] #adminMainContent > header .tn-bell-list {
        color-scheme: inherit;
    }

    /* Neutral panels, tables and form controls use the existing low-glare tokens.
       Do not recolor emergency panels, status pills, images, maps or PDF templates. */
    html[data-theme] #adminMainContent main :is(div, section, article, form, details).rounded-2xl.border.bg-white:not([role='alert']) {
        border-color: var(--tn-border) !important;
        background-color: var(--tn-surface) !important;
    }
    html[data-theme] #adminMainContent main :is(thead, tr).bg-slate-100 {
        background-color: var(--tn-surface-soft) !important;
    }
    html[data-theme] #adminMainContent main :is(input:not([type='hidden']):not([type='checkbox']):not([type='radio']):not([type='color']):not([type='file']):not([type='range']):not([type='submit']):not([type='button']):not([type='reset']), select, textarea):is(.rounded-lg,.rounded-xl):is(.border-slate-200,.border-slate-300) {
        box-sizing: border-box;
        max-width: 100%;
        border-width: 1px;
        border-style: solid;
        border-color: var(--tn-border-strong) !important;
    }
    html[data-theme] #adminMainContent main :is(input:not([type='hidden']):not([type='checkbox']):not([type='radio']):not([type='color']):not([type='file']):not([type='range']):not([type='submit']):not([type='button']):not([type='reset']), select, textarea):is(.rounded-lg,.rounded-xl):is(.border-slate-200,.border-slate-300):focus-visible {
        outline: 2px solid var(--tn-accent);
        outline-offset: 2px;
    }

    /* All role-dashboard metric values use a common scale and neutral contrast.
       Scoped to the explicitly marked dashboard grid, not arbitrary alert cards. */
    html[data-theme] #adminMainContent main [data-tn-dashboard-metrics] > :is(a,.tn-duty-monitor).rounded-2xl {
        padding: clamp(16px, 2vw, 24px);
        border-radius: var(--tn-ui-panel-radius);
        min-width: 0;
        overflow-wrap: anywhere;
    }
    html[data-theme] #adminMainContent main [data-tn-dashboard-metrics] > :is(a,.tn-duty-monitor).rounded-2xl :is(p.text-3xl,p.text-4xl) {
        font-size: clamp(1.875rem, 2.5vw, 2.25rem);
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
        color: var(--tn-text-main) !important;
    }
    html[data-theme] #adminMainContent main [data-tn-dashboard-metrics] > :is(a,.tn-duty-monitor).rounded-2xl p.text-sm:not(.rounded-full) {
        color: var(--tn-text-soft) !important;
        line-height: 1.45;
    }

    /* At narrow widths the existing sidebar toggle opens a drawer instead of
       consuming almost the entire content width. Keep the toggle above it. */
    @media (max-width: 767px) {
        html[data-theme] #adminMainContent { padding-left: 0 !important; }
        html[data-theme] #adminSidebar {
            top: 64px;
            height: calc(100vh - 64px);
            height: calc(100dvh - 64px);
            max-width: calc(100vw - 24px);
        }
        html[data-theme] #notificationBackdrop { left: 0 !important; }
    }
}
</style>
