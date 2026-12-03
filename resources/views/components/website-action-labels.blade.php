{{-- Shared action-label cleanup; no form or navigation mutations. --}}
@include('components.website-rounded-selects')
@include('components.website-feedback-toasts')
@verbatim
<script>
(() => {
    'use strict';
    if (window.__tnActionLabelsV1) return;
    window.__tnActionLabelsV1 = true;
    // Only decorative leading plus signs on labeled action controls. Keep zoom,
    // arithmetic, country codes, counters, and user-entered content unchanged.
    const selector = 'button, [role="button"], a.inline-flex, a.inline-block, input[type="button"], input[type="submit"]';
    const prefix = /^\s*\+\s+(?=\p{L})/u;
    function clean(control) {
        if (!(control instanceof HTMLElement) || !control.matches(selector)) return;
        if (control instanceof HTMLInputElement) {
            if (prefix.test(control.value)) control.value = control.value.replace(prefix, '');
            return;
        }
        const walker = document.createTreeWalker(control, NodeFilter.SHOW_TEXT, {
            acceptNode(node) {
                if (node.parentElement?.closest('svg, script, style, [contenteditable="true"]')) return NodeFilter.FILTER_REJECT;
                return NodeFilter.FILTER_ACCEPT;
            }
        });
        const nodes = [];
        while (walker.nextNode()) nodes.push(walker.currentNode);
        const combined = nodes.map(node => node.data).join('');
        if (!prefix.test(combined)) return;
        const first = nodes.find(node => /\S/.test(node.data));
        if (!first || !/^\s*\+/.test(first.data)) return;
        first.data = first.data.replace(/^(\s*)\+[ \t]*/, '$1');
    }
    function scan(root) {
        if (root instanceof Element) {
            const control = root.closest(selector);
            if (control) clean(control);
        }
        root.querySelectorAll?.(selector).forEach(clean);
    }
    function start() {
        scan(document);
        if (!document.body) return;
        // Reuse the same policy for dynamically inserted buttons and SPA pages.
        const observer = new MutationObserver(records => {
            for (const record of records) {
                if (record.type === 'characterData') {
                    const control = record.target.parentElement?.closest(selector);
                    if (control) clean(control);
                } else {
                    const control = record.target instanceof Element ? record.target.closest(selector) : null;
                    if (control) clean(control);
                    for (const node of record.addedNodes) if (node instanceof Element) scan(node);
                }
            }
        });
        observer.observe(document.documentElement, {childList:true, subtree:true, characterData:true});
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once:true});
    else start();
    document.addEventListener('livewire:navigated', () => scan(document));
})();
</script>
@endverbatim
