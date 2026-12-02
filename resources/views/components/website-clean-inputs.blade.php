{{-- Global website input presentation. Actual values, labels, validation and autocomplete are unchanged. --}}
<style>
    input::placeholder, textarea::placeholder {
        color: transparent !important;
        -webkit-text-fill-color: transparent !important;
        opacity: 0 !important;
    }
    #tn-header-account .tn-account-avatar:has(img:not([hidden])) {
        background: transparent !important;
        border: 0 !important;
        box-shadow: none !important;
    }
    /* Rounded scrolling surfaces only; do not clip parents of open dropdowns. */
    :is(.overflow-y-auto,.overflow-auto,.overflow-y-scroll)[class*="rounded-"]:not(.tn-bell-panel):not(.tn-chat-panel) {
        scrollbar-width: thin;
        scrollbar-color: var(--tn-border-strong,#94a3b8) transparent;
        overscroll-behavior-y: contain;
        background-clip: padding-box;
    }
    :is(.overflow-y-auto,.overflow-auto,.overflow-y-scroll)[class*="rounded-"]::-webkit-scrollbar,
    #signup-barangay-options::-webkit-scrollbar { width: 8px; height: 8px; }
    :is(.overflow-y-auto,.overflow-auto,.overflow-y-scroll)[class*="rounded-"]::-webkit-scrollbar-track { background: transparent; margin-block: 8px; }
    :is(.overflow-y-auto,.overflow-auto,.overflow-y-scroll)[class*="rounded-"]::-webkit-scrollbar-thumb { background: var(--tn-border-strong,#94a3b8); border-radius: 12px; }
    :is(.overflow-y-auto,.overflow-auto,.overflow-y-scroll)[class*="rounded-"]::-webkit-scrollbar-button { display: none; width: 0; height: 0; }
    :is(.overflow-y-auto,.overflow-auto,.overflow-y-scroll).rounded-xl { clip-path: inset(0 round .75rem); }
    :is(.overflow-y-auto,.overflow-auto,.overflow-y-scroll).rounded-2xl { clip-path: inset(0 round 1rem); }
    /* Explicit scroll interior for custom pickers; outer rounded surface is not the scrollbar. */
    #signup-barangay-options { border-radius: 8px; }
</style>
