{{-- TN_OUTSIDE_DISMISS_V1: reuse existing cancellation handlers. --}}
<script>
(() => {
    if (window.__tnOutsideDismissV1) return;
    window.__tnOutsideDismissV1 = true;
    const closeById = {
        announcementModal: 'closeAnnouncementModal',
        specificIncidentReportModal: 'closeSpecificIncidentReportModal',
        specificComplaintReportModal: 'closeSpecificComplaintReportModal',
        specificSosReportModal: 'closeSpecificSosReportModal'
    };
    let down = null;
    document.addEventListener('pointerdown', event => { down = event.target; }, true);
    document.addEventListener('click', event => {
        const target = event.target;
        if (!(target instanceof Element)) return;
        // A drag that started inside the dialog must never close it.
        if (target === down && Object.prototype.hasOwnProperty.call(closeById, target.id)) {
            if (!target.classList.contains('hidden') && typeof window[closeById[target.id]] === 'function') {
                window[closeById[target.id]]();
            }
            return;
        }
        // Do not close a different panel when clicking a modal/backdrop.
        if (target.closest('.fixed.inset-0, .tn-confirm-overlay, [aria-modal="true"]')) return;
        const theme = document.getElementById('themePreferenceDetails');
        if (theme?.open && !theme.contains(target)) theme.open = false;
        const bell = document.querySelector('.tn-notification-menu');
        if (bell?.open && !bell.contains(target)) bell.open = false;
        const chat = document.getElementById('tn-staff-chat');
        const toggle = chat?.querySelector('[data-chat-toggle]');
        // Use chat's existing close path so it preserves unsent text and typing state.
        if (toggle?.getAttribute('aria-expanded') === 'true' && !chat.contains(target)) toggle.click();
    });
})();
</script>
