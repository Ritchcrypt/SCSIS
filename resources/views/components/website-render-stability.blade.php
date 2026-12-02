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
    /* Animate sidebar movement only after an explicit hamburger click. */
    html[data-theme] #adminSidebar:not([data-tn-sidebar-motion='user']) { transition: none !important; }
    html[data-theme] #adminSidebar[data-tn-sidebar-motion='user'] { transition: translate 300ms ease-in-out, transform 300ms ease-in-out !important; }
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
