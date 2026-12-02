{{-- Shared website notices; do not override browser security or destructive confirmations. --}}
<style>
#tn-website-notice{box-sizing:border-box;position:fixed;inset:0;margin:auto;width:min(420px,calc(100% - 32px));max-height:calc(100dvh - 32px);overflow:auto;padding:24px;border:1px solid var(--tn-border,#cbd5e1);border-radius:16px;background:var(--tn-surface,#fff);color:var(--tn-text-main,#0f172a);box-shadow:0 20px 64px rgba(15,23,42,.28);font:inherit}
#tn-website-notice::backdrop{background:rgba(15,23,42,.48)}
#tn-website-notice h2{margin:0 0 8px;font-size:1.15rem;font-weight:700;color:inherit}
#tn-website-notice p{margin:0 0 20px;line-height:1.55;color:var(--tn-text-muted,#475569)}
#tn-website-notice .tn-notice-actions{display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap}
#tn-website-notice button{border:1px solid var(--tn-border,#cbd5e1);border-radius:8px;padding:9px 16px;font:inherit;font-weight:600;cursor:pointer;background:var(--tn-surface-soft,#f1f5f9);color:var(--tn-text-main,#0f172a)}
#tn-website-notice button[data-tn-notice-primary]{background:var(--tn-accent,#2563eb);color:var(--tn-accent-foreground,#fff);border-color:transparent}
#tn-website-notice button[hidden]{display:none!important}
#tn-website-notice button:focus-visible{outline:2px solid var(--tn-accent,#2563eb);outline-offset:2px}
</style>
<script>
(() => {
    if (window.__tnWebsiteNoticesInstalled) return;
    window.__tnWebsiteNoticesInstalled = true;
    let hooked = false;
    let currentKind = null;
    function dialog() {
        let panel = document.getElementById('tn-website-notice');
        if (panel) return panel;
        panel = document.createElement('dialog');
        panel.id = 'tn-website-notice';
        panel.setAttribute('aria-labelledby', 'tn-website-notice-title');
        panel.setAttribute('aria-describedby', 'tn-website-notice-message');
        panel.innerHTML = `<h2 id="tn-website-notice-title"></h2><p id="tn-website-notice-message"></p><div class="tn-notice-actions"><button type="button" data-tn-notice-close>Close</button><button type="button" data-tn-notice-primary>Refresh page</button></div>`;
        panel.querySelector('[data-tn-notice-close]').addEventListener('click', () => panel.close());
        panel.querySelector('[data-tn-notice-primary]').addEventListener('click', () => {
            if (currentKind === 'expired') window.location.reload();
        });
        panel.addEventListener('close', () => { currentKind = null; });
        document.body.appendChild(panel);
        return panel;
    }
    function show(kind) {
        const panel = dialog();
        if (panel.open && currentKind === 'expired' && kind !== 'expired') return;
        currentKind = kind;
        const expired = kind === 'expired';
        panel.querySelector('h2').textContent = expired ? 'Session expired' : 'Theme not saved';
        panel.querySelector('p').textContent = expired
            ? 'This page is out of date. Refresh it to continue. You may need to sign in again.'
            : 'Your theme could not be saved. Please try again.';
        panel.querySelector('[data-tn-notice-primary]').hidden = !expired;
        if (!panel.open) panel.showModal();
        panel.querySelector(expired ? '[data-tn-notice-primary]' : '[data-tn-notice-close]').focus();
    }
    window.addEventListener('tabangnow:website-notice', event => show(event.detail?.kind === 'expired' ? 'expired' : 'theme'));
    function installLivewireInterceptor() {
        if (hooked || typeof window.Livewire?.interceptRequest !== 'function') return;
        hooked = true;
        window.Livewire.interceptRequest(({ onError }) => {
            onError(({ response, preventDefault }) => {
                if (response.status !== 419) return;
                preventDefault(); // Replace Livewire's expired-page browser dialog only.
                show('expired');
            });
        });
    }
    document.addEventListener('livewire:init', installLivewireInterceptor);
    installLivewireInterceptor();
})();
</script>
