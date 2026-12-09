{{-- TN_HEADER_ACCOUNT_V1: shared authenticated website header. --}}
@if ($authUser)
<details id="tn-header-account" class="tn-account">
    <summary aria-label="Account menu" title="Account menu" aria-controls="tn-account-panel" class="tn-account-trigger">
        <span class="tn-account-avatar">
            @if ($authPhotoUrl)
                <img src="{{ $authPhotoUrl }}" alt="" onerror="this.hidden=true; this.nextElementSibling.hidden=false;">
                <span hidden>{{ $authInitial }}</span>
            @else
                <span>{{ $authInitial }}</span>
            @endif
        </span>
        <span class="tn-account-label">
            <strong>{{ $authUser?->name ?? 'User' }}</strong>
            <small>{{ \App\Support\WebsiteRoleLabel::format($authUser?->role ?? 'User') }}</small>
        </span>
        <svg class="tn-account-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </summary>
    <div id="tn-account-panel" class="tn-account-panel" aria-label="Account actions">
        <div class="tn-account-info">
            <span class="tn-account-avatar tn-account-avatar-large">
                @if ($authPhotoUrl)
                    <img src="{{ $authPhotoUrl }}" alt="" onerror="this.hidden=true; this.nextElementSibling.hidden=false;">
                    <span hidden>{{ $authInitial }}</span>
                @else
                    <span>{{ $authInitial }}</span>
                @endif
            </span>
            <span class="tn-account-info-text">
                <strong>{{ $authUser?->name ?? 'User' }}</strong>
                <small>{{ \App\Support\WebsiteRoleLabel::format($authUser?->role ?? 'User') }}</small>
            </span>
        </div>
        <div class="tn-account-actions">
            <a href="{{ $authProfileUrl }}" class="tn-account-action">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M4.5 21v-2a7.5 7.5 0 0 1 15 0v2" stroke-linecap="round"/></svg>
                <span>Profile</span>
            </a>
            @if ($anotherAccountUrl = \App\Support\LocalAccountTabs::loginUrl(request()))
                <a href="{{ $anotherAccountUrl }}" target="_blank" rel="noopener noreferrer"
                   data-tn-local-account-tab class="tn-account-action"
                   title="Sign in to another TabangNow account in a new tab"
                   aria-label="Add TabangNow account in a new tab">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M3 9h18M12 12v5m-2.5-2.5h5" stroke-linecap="round"/></svg>
                    <span>Add TabangNow account</span>
                </a>
            @endif
        </div>
        <form method="POST" action="{{ route('logout') }}" class="tn-account-logout">
            @csrf
            <button type="submit" class="tn-account-action">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m11-9h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span>Logout</span>
            </button>
        </form>
    </div>
</details>
<style>
#tn-header-account{position:relative;flex:none;min-width:0;color:var(--tn-text-main,#0f172a);font-size:14px;line-height:1.3}
#tn-header-account *,#tn-header-account *::before,#tn-header-account *::after{box-sizing:border-box}
#tn-header-account [hidden]{display:none!important}
#tn-header-account .tn-account-trigger{height:44px;max-width:225px;display:flex;align-items:center;gap:9px;padding:3px 9px 3px 4px;border:1px solid var(--tn-border,#cbd5e1);border-radius:12px;background:var(--tn-surface,#dce2e8);color:var(--tn-text-main,#0f172a);list-style:none;cursor:pointer;transition:background-color .16s,border-color .16s,box-shadow .16s}
#tn-header-account summary::-webkit-details-marker{display:none}
#tn-header-account summary::marker{content:''}
#tn-header-account .tn-account-trigger:hover,#tn-header-account[open] .tn-account-trigger{background:var(--tn-surface-soft,#cbd5de);border-color:var(--tn-border-strong,#9eafbf)}
#tn-header-account .tn-account-avatar{display:grid;place-items:center;flex:0 0 34px;width:34px;height:34px;border-radius:50%;overflow:hidden;background:var(--tn-accent,#2563eb);color:var(--tn-accent-foreground,#fff);font-weight:750;font-size:14px}
#tn-header-account .tn-account-avatar:has(img:not([hidden])){background:transparent;border:0;box-shadow:none;padding:0}
#tn-header-account .tn-account-avatar img{display:block;width:100%;height:100%;object-fit:cover;border-radius:0;border:0;box-shadow:none}
#tn-header-account .tn-account-avatar-large{width:44px;height:44px;flex-basis:44px;font-size:18px}
#tn-header-account .tn-account-label,#tn-header-account .tn-account-info-text{display:block;min-width:0}
#tn-header-account strong,#tn-header-account small{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
#tn-header-account strong{font-weight:650;font-size:13px;color:var(--tn-text-main,#0f172a)}
#tn-header-account small{margin-top:2px;font-size:11px;color:var(--tn-text-muted,#475569)}
#tn-header-account .tn-account-chevron{width:15px;height:15px;flex:none;transition:transform .18s;color:var(--tn-text-muted,#475569)}
#tn-header-account[open] .tn-account-chevron{transform:rotate(180deg)}
#tn-header-account .tn-account-panel{position:absolute;right:0;top:calc(100% + 12px);width:260px;max-width:calc(100vw - 24px);max-height:calc(100vh - 90px);max-height:calc(100dvh - 90px);overflow:auto;z-index:130;border:1px solid var(--tn-border,#b7c3ce);border-radius:14px;background:var(--tn-surface,#dce2e8);color:var(--tn-text-main,#0f172a);box-shadow:0 12px 34px rgba(15,23,42,.22);padding:0;}
#tn-header-account:not([open]) .tn-account-panel{display:none}
#tn-header-account[open] .tn-account-panel{animation:tn-account-enter .16s ease-out}
#tn-header-account .tn-account-info{display:flex;align-items:center;gap:12px;padding:14px;border-bottom:1px solid var(--tn-border,#b7c3ce)}
#tn-header-account .tn-account-info-text{flex:1}
#tn-header-account .tn-account-actions,#tn-header-account .tn-account-logout{padding:5px;margin:0}
#tn-header-account .tn-account-logout{border-top:1px solid var(--tn-border,#b7c3ce)}
#tn-header-account .tn-account-action{display:flex;align-items:center;gap:10px;width:100%;min-height:40px;text-align:left;padding:9px 11px;border:0;border-radius:8px;background:transparent;color:var(--tn-text-main,#0f172a);font:inherit;text-decoration:none;cursor:pointer}
#tn-header-account .tn-account-action svg{width:18px;height:18px;flex:none;color:var(--tn-text-muted,#475569)}
#tn-header-account .tn-account-action:hover{background:var(--tn-surface-soft,#cbd5de)}
#tn-header-account .tn-account-trigger:focus-visible,#tn-header-account .tn-account-action:focus-visible{outline:2px solid var(--tn-accent,#2563eb);outline-offset:2px}
@keyframes tn-account-enter{from{opacity:0;transform:translateY(-4px)}to{opacity:1;transform:translateY(0)}}
@media(max-width:1100px){#tn-header-account .tn-account-label{display:none}#tn-header-account .tn-account-trigger{gap:5px}}
@media(max-width:640px){#tn-header-account .tn-account-panel{position:fixed;right:12px;top:72px}#tn-header-account .tn-account-chevron{display:none}#tn-header-account .tn-account-trigger{padding:4px}}
@media(prefers-reduced-motion:reduce){#tn-header-account *,#tn-header-account[open] .tn-account-panel{transition:none;animation:none}}
</style>
<script>
(() => {
    if (window.__tnHeaderAccountV1) return;
    window.__tnHeaderAccountV1 = true;
    const account = () => document.getElementById('tn-header-account');
    document.addEventListener('pointerdown', event => {
        const menu = account();
        if (menu?.open && !menu.contains(event.target)) menu.open = false;
    }, true);
    function prepareAccountTab(event) {
        const menu = account();
        const link = event.target.closest?.('[data-tn-local-account-tab]');
        if (!link || !menu?.contains(link)) return false;
        // Only renew the opaque slot of the server-generated account URL.
        // Preserve the configured host suffix, scheme, port and login path.
        const url = new URL(link.href);
        const slot = /^tn-account-([0-9a-f]{16}|[0-9a-f]{32})(\..+)$/.exec(url.hostname);
        if (slot && window.crypto?.getRandomValues) {
            const random = Array.from(window.crypto.getRandomValues(new Uint8Array(slot[1].length / 2)), b => b.toString(16).padStart(2, '0')).join('');
            url.hostname = `tn-account-${random}${slot[2]}`;
            link.href = url.href;
        } else if (url.origin === window.location.origin && /^\/__tn_account\/[0-9a-f]{32}\/login$/.test(url.pathname) && window.crypto?.getRandomValues) {
            const random = Array.from(window.crypto.getRandomValues(new Uint8Array(16)), b => b.toString(16).padStart(2, '0')).join('');
            url.pathname = `/__tn_account/${random}/login`;
            link.href = url.href;
        }
        // The native link opens the new tab, without a JavaScript popup.
        menu.open = false;
        return true;
    }
    document.addEventListener('click', event => {
        if (prepareAccountTab(event)) return;
        const menu = account();
        if (menu?.open && !menu.contains(event.target)) menu.open = false;
    }, true);
    document.addEventListener('auxclick', event => {
        if (event.button === 1) prepareAccountTab(event);
    }, true);
    document.addEventListener('keydown', event => {
        const menu = account();
        if (event.key === 'Escape' && menu?.open) {
            menu.open = false;
            menu.querySelector('summary')?.focus();
            event.preventDefault();
        }
    });
    document.addEventListener('livewire:navigating', () => { const menu = account(); if (menu) menu.open = false; });
    document.addEventListener('livewire:navigated', () => { const menu = account(); if (menu) menu.open = false; });
})();
</script>
@endif
