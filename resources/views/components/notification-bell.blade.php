@php
    $notificationBell = app(\App\Services\NotificationBellService::class)->forWebsiteUser(auth()->user());

    $unreadNotificationCount = (int) ($notificationBell['unread_count'] ?? 0);
    $latestNotifications = $notificationBell['notifications'] ?? collect();
    $notificationFallbackUrl = $notificationBell['fallback_url'] ?? '#';
@endphp

<style>
    .tn-notification-menu .tn-bell-symbol{display:block;flex-shrink:0;transition:transform .2s ease;transform-origin:50% 20%}
    .tn-notification-menu > summary:hover .tn-bell-symbol{transform:rotate(13deg) scale(1.1)}
    .tn-notification-menu[open] > summary{box-shadow:0 0 0 2px rgba(245,158,11,.45)}
    .tn-notification-menu .tn-bell-list{max-height:20rem;max-height:min(20rem,calc(100dvh - 10rem));overflow-y:auto;overscroll-behavior:contain;scrollbar-gutter:stable;scrollbar-width:thin;scrollbar-color:var(--tn-border-strong,#94a3b8) var(--tn-surface,#fff);background:var(--tn-surface,#fff);color-scheme:light dark}
    .tn-notification-menu .tn-bell-list::-webkit-scrollbar{width:8px}
    .tn-notification-menu .tn-bell-list::-webkit-scrollbar-track{background:var(--tn-surface,#fff)}
    .tn-notification-menu .tn-bell-list::-webkit-scrollbar-thumb{background:var(--tn-border-strong,#94a3b8);border-radius:10px}
    .tn-notification-menu .tn-bell-row{border:0;border-bottom:1px solid var(--tn-border,#e2e8f0)!important;background:var(--tn-surface,#fff)}
    .tn-notification-menu .tn-bell-row:last-child{border-bottom:0!important}
    .tn-notification-menu .tn-bell-row[data-read="false"]{background:var(--tn-surface-soft,#f1f5f9)}
    .tn-notification-menu .tn-bell-row .tn-bell-delete-form{border:0!important;padding:0 12px 6px;display:flex;justify-content:flex-end;align-items:center;margin:0}
    .tn-notification-menu .tn-bell-state{font-size:10px;font-weight:700;color:var(--tn-text-muted,#64748b)}
    .tn-notification-menu .tn-bell-state-new{color:var(--tn-accent-text,#1d4ed8)}
    .tn-notification-menu .tn-bell-action{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;border:1px solid var(--tn-border,#e2e8f0);background:var(--tn-surface,#fff);color:var(--tn-accent-text,#2563eb);cursor:pointer;transition:background .16s,transform .16s}
    .tn-notification-menu .tn-bell-action:hover{background:var(--tn-surface-soft,#f1f5f9);transform:translateY(-1px)}
    .tn-notification-menu .tn-bell-action:active{transform:scale(.94)}
    .tn-notification-menu .tn-bell-action:disabled{opacity:.4;cursor:not-allowed;transform:none}
    .tn-notification-menu .tn-bell-action:focus-visible{outline:2px solid var(--tn-accent,#2563eb);outline-offset:2px}
    .tn-notification-menu .tn-bell-action-danger{color:#dc2626}
    html[data-theme='dark'] .tn-notification-menu .tn-bell-action-danger{color:#f87171}
    @media(prefers-color-scheme:dark){html[data-theme='system'] .tn-notification-menu .tn-bell-action-danger{color:#f87171}}
    @media(prefers-reduced-motion:reduce){.tn-notification-menu .tn-bell-symbol,.tn-notification-menu .tn-bell-action{transition:none;transform:none!important}}
    @media(max-width:640px){.tn-notification-menu .tn-bell-panel{right:1rem}}
</style>
<details class="tn-notification-menu relative z-[110]" @if(session('tn_notification_bell_open')) open @endif>
    <summary class="relative inline-flex h-10 w-10 cursor-pointer list-none items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-700 shadow-sm transition hover:bg-slate-100 hover:text-slate-950 focus:outline-none focus:ring-2 focus:ring-blue-200"
             title="Notifications"
             aria-label="Notifications">
        <svg class="tn-bell-symbol" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 28 28" width="25" height="25" fill="none" aria-hidden="true" focusable="false">
            <path d="M14 3.5v2" stroke="#b45309" stroke-width="2.1" stroke-linecap="round"/>
            <path d="M7 12a7 7 0 0 1 14 0v3.5c0 2 1.1 3.2 2.4 4.5H4.6C5.9 18.7 7 17.5 7 15.5V12Z" fill="#fbbf24" stroke="#b45309" stroke-width="1.4" stroke-linejoin="round"/>
            <path d="M10 12a4 4 0 0 1 4-4" stroke="#fff3bd" stroke-width="2" stroke-linecap="round"/>
            <path d="M11 22h6a3 3 0 0 1-6 0Z" fill="#f97316"/>
            <path d="M4 9 2.5 7M24 9l1.5-2" stroke="#14b8a6" stroke-width="1.8" stroke-linecap="round"/>
        </svg>

        @if ($unreadNotificationCount > 0)
            <span data-tn-bell-count class="absolute -right-2 -top-2 flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-red-500 px-1 text-xs font-bold text-white">
                {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
            </span>
        @endif
    </summary>

    <div id="notificationBackdrop"
         class="fixed bottom-0 left-72 right-0 top-16 z-[100] bg-slate-950/20 backdrop-blur-[1px] transition-[left] duration-300 ease-in-out"
         onclick="this.closest('details').removeAttribute('open')"
         aria-hidden="true">
    </div>

    <div class="tn-bell-panel fixed right-8 top-[4.5rem] z-[120] flex w-96 max-w-[calc(100vw-2rem)] flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl ring-1 ring-slate-900/10">
        <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
            <div>
                <p class="text-sm font-bold text-slate-900">
                    Notifications
                </p>

                <p class="text-xs text-slate-500">
                    Read and unread updates
                </p>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" class="tn-bell-action" data-tn-audio-preview title="Test Code Red sound" aria-label="Test Code Red sound">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4V5zM15 9a4 4 0 0 1 0 6m3-9a8 8 0 0 1 0 12"/></svg>
                </button>
                <form method="POST" action="{{ route('notifications.read-all') }}" data-tn-bell-all class="m-0">
                    @csrf
                    <button type="submit" class="tn-bell-action" title="Mark all as read" aria-label="Mark all as read" @disabled($unreadNotificationCount === 0)>
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 12 4 4 9-9m-4 8 2 2 8-9"/></svg>
                    </button>
                </form>
                <form method="POST" action="{{ route('notifications.destroy-all') }}" data-tn-bell-all class="m-0">
                    @csrf
                    <button type="submit" class="tn-bell-action tn-bell-action-danger" title="Delete all notifications" aria-label="Delete all notifications" @disabled($latestNotifications->isEmpty())>
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M9 6V4h6v2M5 6l1 14h12l1-14M9 10l6 6m0-6-6 6"/></svg>
                    </button>
                </form>

                <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700">
                    {{ $unreadNotificationCount }}
                </span>
            </div>
        </div>

        <div class="tn-bell-list">
            @forelse ($latestNotifications as $notification)
                @php
                    $notificationId = $notification['id'] ?? null;
                    $typeLabel = str_replace(['Tanod Task', 'Tanod Alert'], ['Legacy Assignment', 'Operational Alert'], $notification['type_label'] ?? 'Notification');
                    $notificationMessage = $notification['message'] ?? 'No notification message provided.';
                    $notificationAge = $notification['age'] ?? 'No date';
                    $fallbackUrl = $notification['fallback_url'] ?? $notificationFallbackUrl;
                    $canOpenNotification = (bool) ($notification['openable'] ?? false);
                    $notificationIsRead = (bool) ($notification['is_read'] ?? false);
                @endphp

                <article class="tn-bell-row" data-tn-notice-id="{{ $notificationId }}" data-read="{{ $notificationIsRead ? 'true' : 'false' }}">
                @if ($canOpenNotification && $notificationId)
                    <form method="POST"
                          action="{{ route('notifications.open', $notificationId) }}"
                          class="m-0">
                        @csrf

                        <button type="submit"
                                class="block w-full px-4 py-3 text-left transition hover:bg-slate-50">
                            <span class="rounded-full bg-blue-100 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-blue-700">
                                {{ $typeLabel }}
                            </span>
                            <span class="tn-bell-state {{ $notificationIsRead ? '' : 'tn-bell-state-new' }}" style="margin-left:8px">{{ $notificationIsRead ? 'Read' : 'New' }}</span>

                            <p class="mt-2 text-xs leading-5 text-slate-600">
                                {{ $notificationMessage }}
                            </p>

                            <div class="mt-2 flex items-center justify-between gap-3">
                                <p class="text-[11px] text-slate-400">
                                    {{ $notificationAge }}
                                </p>

                                <span class="text-[11px] font-bold text-blue-700">
                                    Open
                                </span>
                            </div>
                        </button>
                    </form>
                @else
                    <a href="{{ $fallbackUrl }}"
                       class="block px-4 py-3 transition hover:bg-slate-50">
                        <span class="rounded-full bg-blue-100 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-blue-700">
                            {{ $typeLabel }}
                        </span>
                        <span class="tn-bell-state {{ $notificationIsRead ? '' : 'tn-bell-state-new' }}" style="margin-left:8px">{{ $notificationIsRead ? 'Read' : 'New' }}</span>

                        <p class="mt-2 text-xs leading-5 text-slate-600">
                            {{ $notificationMessage }}
                        </p>

                        <div class="mt-2 flex items-center justify-between gap-3">
                            <p class="text-[11px] text-slate-400">
                                {{ $notificationAge }}
                            </p>

                            <span class="text-[11px] font-bold text-blue-700">
                                Open
                            </span>
                        </div>
                    </a>
                @endif

                @if ($notificationId)
                    <form method="POST"
                          action="{{ route('notifications.destroy', $notificationId) }}"
                          class="tn-bell-delete-form">
                        @csrf
                        @method('DELETE')

                        <button type="submit"
                                title="Delete from my notifications"
                                aria-label="Delete from my notifications"
                                class="tn-bell-action tn-bell-action-danger">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                <path d="M3 6h18M9 6V4h6v2M5 6l1 14h12l1-14M10 10v6M14 10v6"/>
                            </svg>
                        </button>
                    </form>
                @endif
                </article>
            @empty
                <div class="px-4 py-8 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-xl">
                        🔔
                    </div>

                    <p class="mt-3 text-sm font-bold text-slate-900">
                        No notifications.
                    </p>

                    <p class="mt-1 text-xs text-slate-500">
                        New updates will appear here.
                    </p>
                </div>
            @endforelse
        </div>
    </div>
</details>

@include('components.distress-signal-nav')
@include('components.system-branding-browser-sync')
