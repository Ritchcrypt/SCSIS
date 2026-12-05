{{-- TN_RENDER_STABILITY: shared first-paint geometry. No overlay or forced delay. --}}
<style>
@media screen {
    html[data-theme] { background-color: var(--tn-page-bg, #cfd7df); scrollbar-gutter: stable; }
    html[data-theme='dark'] { background-color: var(--tn-page-bg, #020617); color-scheme: dark; }
    @media (prefers-color-scheme: dark) {
        html[data-theme='system'] { background-color: var(--tn-page-bg, #020617); color-scheme: dark; }
    }
    html[data-tn-auth-shell] { background-color: #eef4fb; }
    @media (min-width: 961px) {
        html[data-tn-auth-shell] .tn-auth-form-panel { scrollbar-gutter: stable; }
    }
    /* TN_SIDEBAR_MOTION_V3: one inherited, animated offset owns both edges.
       Keep the sidebar width fixed and move its visible edge together with content. */
    @property --tn-sidebar-reveal {
        syntax: '<length>';
        inherits: true;
        initial-value: 0px;
    }
    html[data-theme] {
        --tn-sidebar-duration: 260ms;
        --tn-sidebar-easing: cubic-bezier(.22,.68,.32,1);
    }
    html[data-theme] :has(> #adminSidebar + #adminMainContent) {
        --tn-sidebar-width: 16rem;
        --tn-sidebar-reveal: var(--tn-sidebar-width);
        transition: none !important;
    }
    html[data-theme] :has(> #adminSidebar.-translate-x-full + #adminMainContent),
    html[data-tn-sidebar-boot='collapsed'] :has(> #adminSidebar + #adminMainContent) {
        --tn-sidebar-reveal: 0px;
    }
    html[data-theme] #adminSidebar {
        box-sizing: border-box;
        width: var(--tn-sidebar-width, 16rem) !important;
        translate: calc(var(--tn-sidebar-reveal) - var(--tn-sidebar-width)) 0 !important;
        transform: none !important;
    }
    html[data-theme] #adminMainContent { padding-left: var(--tn-sidebar-reveal) !important; }
    html[data-theme] #notificationBackdrop { left: var(--tn-sidebar-reveal) !important; }
    html[data-theme] :is(#adminSidebar, #adminMainContent, #notificationBackdrop) {
        transition: none !important;
    }
    @media (prefers-reduced-motion: no-preference) {
        html[data-theme]:not([data-tn-sidebar-boot]) :has(> #adminSidebar[data-tn-sidebar-motion='user'] + #adminMainContent) {
            transition: --tn-sidebar-reveal var(--tn-sidebar-duration) var(--tn-sidebar-easing) !important;
        }
    }
    /* Narrow screens remain an overlay drawer; the content does not slide. */
    @media (max-width: 767px) {
        html[data-theme] :has(> #adminSidebar + #adminMainContent) {
            --tn-sidebar-width: min(16rem, calc(100vw - 24px));
        }
        html[data-theme] #adminMainContent { padding-left: 0 !important; }
        html[data-theme] #notificationBackdrop { left: 0 !important; }
    }
    /* Keep the hit target still; only the chevron floats. */
    html[data-theme] #sidebarToggleButton { cursor: pointer; }
    #sidebarToggleButton .tn-sidebar-chevron {
        display: block;
        flex-shrink: 0;
        transform-origin: center;
        transform: rotate(0deg);
    }
    #sidebarToggleButton[aria-expanded='false'] .tn-sidebar-chevron,
    html[data-tn-sidebar-boot='collapsed'] #sidebarToggleButton .tn-sidebar-chevron {
        transform: rotate(180deg);
    }
    @keyframes tn-sidebar-chevron-float {
        0%, 100% { translate: 0 0; }
        50% { translate: 0 -2px; }
    }
    @media (prefers-reduced-motion: no-preference) {
        html[data-theme]:not([data-tn-sidebar-boot]) #sidebarToggleButton .tn-sidebar-chevron {
            transition: transform var(--tn-sidebar-duration) var(--tn-sidebar-easing);
            animation: tn-sidebar-chevron-float 1.8s ease-in-out 2;
        }
        html[data-theme]:not([data-tn-sidebar-boot]) #sidebarToggleButton:is(:hover,:focus-visible) .tn-sidebar-chevron {
            animation: tn-sidebar-chevron-float 1.25s ease-in-out infinite;
        }
        html[data-theme] #sidebarToggleButton:active .tn-sidebar-chevron {
            animation: none;
        }
    }
    html[data-tn-sidebar-boot] :is(#adminSidebar, #adminMainContent, #notificationBackdrop) { transition: none !important; }
    html[data-tn-sidebar-boot='collapsed'] #adminSidebar { translate: -100% 0 !important; transform: none !important; }
    html[data-tn-sidebar-boot='collapsed'] #adminMainContent { padding-left: 0 !important; }
    html[data-tn-sidebar-boot='collapsed'] #notificationBackdrop { left: 0 !important; }
    @media (prefers-reduced-motion: reduce) {
        html[data-theme] :is(#adminSidebar, #adminMainContent, #notificationBackdrop),
        html[data-theme] #adminSidebar[data-tn-sidebar-motion='user'] { transition: none !important; }
    }
}
</style>
<script>
(() => {
    const root = document.documentElement;
    if (!root.hasAttribute('data-theme')) return;
    // Resolve the selected theme before the body or Tailwind dark variants paint.
    const mode = root.getAttribute('data-theme');
    root.classList.toggle('dark', mode === 'dark' || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches));
    const prepareSidebar = () => {
        let collapsed = false;
        try { collapsed = window.localStorage.getItem('tabangnow.admin.sidebar-collapsed') === '1'; } catch (_) {}
        root.setAttribute('data-tn-sidebar-boot', collapsed ? 'collapsed' : 'expanded');
        document.getElementById('adminSidebar')?.removeAttribute('data-tn-sidebar-motion');
    };
    prepareSidebar();
    if (!window.__tnRenderStabilityInstalled) {
        window.__tnRenderStabilityInstalled = true;
        document.addEventListener('livewire:navigating', prepareSidebar);
    }
})();
</script>
