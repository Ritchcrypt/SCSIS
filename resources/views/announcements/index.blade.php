@extends('layouts.admin')

@section('title', 'Announcements | DaoSystem')

@section('content')
@php
    $authUser = auth()->user();
    $role = strtolower(trim($authUser?->role ?? ''));

    /*
    |--------------------------------------------------------------------------
    | Announcement Permission Rule
    |--------------------------------------------------------------------------
    | Admin alone can publish and manage announcements.
    | Other roles are read only.
    */
    $canManageAnnouncements = \Illuminate\Support\Facades\Gate::allows('create', \App\Models\Announcement::class);
    $canPostAnnouncements = $canManageAnnouncements;

    $categoryStyles = [
        'advisory' => 'bg-blue-100 text-blue-700 border-blue-200',
        'emergency' => 'bg-red-100 text-red-700 border-red-200',
        'calamity' => 'bg-red-100 text-red-700 border-red-200',
        'community' => 'bg-green-100 text-green-700 border-green-200',
        'health' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
        'general' => 'bg-slate-100 text-slate-700 border-slate-200',
    ];

    $priorityStyles = [
        'normal' => 'bg-slate-100 text-slate-700 border-slate-200',
        'important' => 'bg-blue-100 text-blue-700 border-blue-200',
        'urgent' => 'bg-orange-100 text-orange-700 border-orange-200',
        'emergency' => 'bg-red-100 text-red-700 border-red-200',
    ];

    $cardStyles = [
        'normal' => 'border-slate-200 bg-white',
        'important' => 'border-blue-200 bg-blue-50/30',
        'urgent' => 'border-orange-200 bg-orange-50/30',
        'emergency' => 'border-red-200 bg-red-50/40',
    ];

    $storeRouteName = match ($role) {
        'admin' => \Illuminate\Support\Facades\Route::has('admin.announcements.store')
            ? 'admin.announcements.store'
            : null,
        'official', 'dao' => \Illuminate\Support\Facades\Route::has('official.announcements.store')
            ? 'official.announcements.store'
            : null,
        default => null,
    };

    $storeAction = $storeRouteName ? route($storeRouteName) : '#';
@endphp

<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">
                Community Announcements
            </h1>

        </div>

        @if ($canPostAnnouncements && $storeRouteName)
            <button type="button"
                    onclick="openAnnouncementModal()"
                    class="inline-flex items-center justify-center rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white shadow-sm hover:bg-blue-900">
                Post Announcement
            </button>
        @endif
    </div>

    {{-- Flash Messages --}}
    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if ($canPostAnnouncements && $errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="font-bold">Please fix the following errors:</p>

            <ul class="mt-2 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Announcements List --}}
    <div class="space-y-4">
        @forelse ($announcements as $announcement)
            @php
                $categoryClass = $categoryStyles[$announcement->category] ?? $categoryStyles['general'];
                $priorityClass = $priorityStyles[$announcement->priority] ?? $priorityStyles['normal'];

                $cardClass = $announcement->activate_calamity_mode
                    ? 'border-red-300 bg-red-50/60'
                    : ($cardStyles[$announcement->priority] ?? $cardStyles['normal']);

                $iconClass = match ($announcement->category) {
                    'emergency', 'calamity' => 'bg-red-100 text-red-700',
                    'advisory' => 'bg-blue-100 text-blue-700',
                    'community' => 'bg-green-100 text-green-700',
                    'health' => 'bg-emerald-100 text-emerald-700',
                    default => 'bg-slate-100 text-slate-700',
                };

                $publishedDate = $announcement->published_at
                    ? $announcement->published_at->format('M d, Y h:i A')
                    : $announcement->created_at?->format('M d, Y h:i A');

                $posterName = $announcement->poster?->name ?: 'System';

                $showInWeatherFeed = (bool) ($announcement->show_in_weather_feed ?? false);

                $destroyRouteName = match ($role) {
                    'admin' => \Illuminate\Support\Facades\Route::has('admin.announcements.destroy')
                        ? 'admin.announcements.destroy'
                        : null,
                    'official', 'dao' => \Illuminate\Support\Facades\Route::has('official.announcements.destroy')
                        ? 'official.announcements.destroy'
                        : null,
                    default => null,
                };
            @endphp

            <div class="rounded-2xl border p-6 shadow-sm {{ $cardClass }}">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div class="flex gap-4">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl {{ $iconClass }}">
                            @if (in_array($announcement->category, ['emergency', 'calamity'], true))
                                🚨
                            @elseif ($announcement->category === 'advisory')
                                📢
                            @elseif ($announcement->category === 'health')
                                🩺
                            @else
                                📣
                            @endif
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-bold text-slate-900">
                                    {{ $announcement->title }}
                                </h2>

                                {{-- Display only operationally meaningful badges; never duplicate severity. --}}
                                @if ($announcement->activate_calamity_mode)
                                    <span class="rounded-full border border-red-200 bg-red-100 px-3 py-1 text-xs font-bold text-red-700">
                                        Calamity Mode
                                    </span>
                                @elseif ($announcement->category === 'calamity')
                                    <span class="rounded-full border border-red-200 bg-red-100 px-3 py-1 text-xs font-bold text-red-700">
                                        Calamity
                                    </span>
                                @elseif ($announcement->category === 'emergency' || $announcement->priority === 'emergency')
                                    <span class="rounded-full border border-red-200 bg-red-100 px-3 py-1 text-xs font-bold text-red-700">
                                        Emergency
                                    </span>
                                @elseif ($announcement->priority === 'urgent')
                                    <span class="rounded-full border border-orange-200 bg-orange-100 px-3 py-1 text-xs font-bold text-orange-700">
                                        Urgent
                                    </span>
                                @endif

                                @if ($showInWeatherFeed)
                                    <span class="rounded-full border border-blue-200 bg-blue-100 px-3 py-1 text-xs font-bold text-blue-700">
                                        Weather Feed
                                    </span>
                                @endif

                                @if (! $announcement->is_active)
                                    <span class="rounded-full border border-slate-200 bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">
                                        Inactive
                                    </span>
                                @endif
                            </div>

                            <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">
                                {{ $announcement->content }}
                            </p>
                            @if ($announcement->photo_path)
                                <a class="mt-3 block" href="{{ route('announcements.photo', $announcement) }}" target="_blank" rel="noopener" aria-label="Open announcement photo">
                                    <img src="{{ route('announcements.photo', $announcement) }}" alt="Photo for {{ $announcement->title }}" loading="lazy" class="max-h-80 max-w-full rounded-xl border border-slate-200 object-contain">
                                </a>
                            @endif

                            <div class="mt-4 flex flex-wrap items-center gap-3 text-xs text-slate-500">
                                <span>By {{ $posterName }}</span>
                                <span>•</span>
                                <span>{{ $publishedDate }}</span>
                                <span>•</span>
                                <span>{{ $announcement->display_audience }}</span>

                            </div>
                        </div>
                    </div>

                    @if ($canManageAnnouncements && $destroyRouteName)
    <div class="flex shrink-0 items-center gap-3">
        @if ($role === 'admin')
            <a href="{{ route('admin.announcements.edit', $announcement) }}"
               title="Edit published announcement"
               aria-label="Edit published announcement"
               class="tn-action-icon inline-flex h-10 w-10 items-center justify-center rounded-xl border border-blue-300 bg-blue-50 text-blue-800 shadow-sm transition hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-blue-200">
                <svg xmlns="http://www.w3.org/2000/svg"
                     class="h-5 w-5"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="2"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">
                    <path d="M12 20h9" />
                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L9 17l-4 1 1-4 10.5-10.5z" />
                </svg>
            </a>
        @endif
        <form method="POST"
              action="{{ route($destroyRouteName, $announcement) }}"
              data-tn-no-draft
              class="m-0">
            @csrf
            @method('DELETE')

            <button type="submit"
                    title="Delete announcement"
                    aria-label="Delete announcement"
                    class="tn-action-icon tn-action-icon-delete inline-flex h-10 w-10 items-center justify-center rounded-xl border text-sm font-bold shadow-sm transition focus:outline-none focus:ring-2 focus:ring-red-200">
                <svg xmlns="http://www.w3.org/2000/svg"
                     class="h-5 w-5"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="2"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">
                    <path d="M3 6h18" />
                    <path d="M8 6V4h8v2" />
                    <path d="M19 6l-1 14H6L5 6" />
                    <path d="M10 11v6" />
                    <path d="M14 11v6" />
                </svg>
            </button>
        </form>
    </div>
@endif
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-14 text-center">
                <div class="text-4xl" aria-hidden="true">📢</div>

                <h2 class="mt-4 text-lg font-black text-slate-900">
                    No announcements available
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Community announcements, advisories and emergency notices will appear here.
                </p>
            </div>
        @endforelse
    </div>

    @if ($announcements->hasPages())
        <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-sm">
            {{ $announcements->links() }}
        </div>
    @endif
</div>

@if ($canPostAnnouncements && $storeRouteName)
    {{-- Post Announcement Modal --}}
    <div id="announcementModal" class="fixed inset-0 z-50 {{ session('tn_announcement_manage') || ($errors->any() && in_array(old('_tn_announcement_form'), ['create', 'quick'], true)) ? 'flex' : 'hidden' }} items-center justify-center bg-black/40 p-4">
        <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
            <div class="mb-6 flex items-center justify-between">
                <h2 class="text-xl font-bold text-slate-900">
                    Post Announcement
                </h2>

                <button type="button"
                        onclick="closeAnnouncementModal()"
                        class="text-2xl leading-none text-slate-500 hover:text-slate-900">
                    &times;
                </button>
            </div>

            <div class="mb-4 flex items-center justify-between gap-3">
                <h3 id="tnAnnouncementModeLabel" class="text-sm font-bold">Custom Announcement</h3>
                <button type="button" id="tnAnnouncementModeSwitch" onclick="setAnnouncementMode(!tnQuickMode)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold" aria-label="Switch to quick emergency broadcast">Quick</button>
            </div>
            <div id="tnAnnouncementPresetPanel">
                @include('components.announcement-preset-manager')
            </div>

            <form id="tnCustomAnnouncementForm" method="POST" action="{{ $storeAction }}" enctype="multipart/form-data" data-tn-draft data-tn-draft-quiet class="space-y-5">
                @csrf
                <input type="hidden" name="_tn_announcement_form" value="create">

                <section id="tnQuickAnnouncementPanel" hidden>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach (\App\Support\QuickEmergencyAnnouncements::options() as $quickKey => $quickOption)
                            <div class="relative rounded-xl border border-red-300 bg-red-50" data-tn-quick-card>
                                <input type="checkbox" data-tn-quick-select="{{ $quickKey }}" aria-label="Select {{ $quickOption['label'] }} for combined announcement" class="absolute left-2 top-2 z-10 h-5 w-5 cursor-pointer rounded" onchange="updateQuickSelection(this)">
                                <button type="button" data-tn-quick-emergency="{{ $quickKey }}" onclick="quickCardPressed(this.dataset.tnQuickEmergency)" class="flex min-h-24 w-full flex-col items-center justify-center gap-2 rounded-xl p-4 text-sm font-bold text-red-800 hover:bg-red-100 disabled:opacity-50">
                                    <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ \App\Support\QuickEmergencyAnnouncements::ICON_PATHS[$quickOption['icon']] ?? \App\Support\QuickEmergencyAnnouncements::ICON_PATHS['warning'] }}"/></svg>
                                    {{ $quickOption['label'] }}
                                </button>
                            </div>
                        @endforeach
                    </div>
                    <div id="tnQuickSelectionBar" hidden class="mt-3 flex flex-wrap items-center gap-2">
                        <button type="button" id="tnQuickSendSelected" onclick="sendQuickAnnouncement(selectedQuickKeys())" class="rounded-lg bg-red-700 px-4 py-2 font-bold text-white disabled:opacity-50">Send selected</button>
                        <button type="button" onclick="clearQuickSelection()" class="rounded-lg border px-3 py-2 text-sm">Clear selection</button>
                    </div>
                    @error('quick_announcement_keys') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    @error('announcement_preset_key') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    <p id="tnQuickAnnouncementStatus" role="status" aria-live="polite" class="mt-3 text-sm font-semibold"></p>
                </section>
                <div id="tnCustomAnnouncementFields" class="space-y-5">
                @include('components.announcement-picker')

                <div>
                    <label for="content" class="mb-2 block text-sm font-semibold text-slate-700">
                        Content
                    </label>

                    <textarea id="content"
                              name="content"
                              rows="5"
                              required

                              class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">{{ old('content') }}</textarea>

                    @error('content')
                        <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                </div>
                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label for="audience" class="mb-2 block text-sm font-semibold text-slate-700">
                            Audience
                        </label>

                        <select id="audience"
                                name="audience"
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                            @foreach ($audiences as $value => $label)
                                <option value="{{ $value }}" @selected(old('audience', 'residents') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>


                <div class="rounded-2xl border border-blue-200 bg-blue-50/50 p-5">
                    <div class="flex flex-col gap-1">
                        <label class="text-sm font-bold text-slate-800">
                            Target Barangays
                        </label>
                    </div>

                    @if (! $barangayTargetingReady)
                        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800">
                            Barangay targeting requires the new database migration before announcements can be posted.
                        </div>
                    @elseif ($barangays->isEmpty())
                        <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
                            No official Dao barangays are available in the database.
                        </div>
                    @else
                        <p id="tnAnnouncementTargetSummary" role="status" aria-live="polite" class="mt-2 text-sm font-semibold text-slate-800"></p>
                        <button type="button" id="tnQuickConfirmTargets" hidden onclick="confirmQuickAnnouncementTargets()" class="mt-2 rounded-lg border border-blue-300 px-3 py-2 text-sm font-bold">Confirm selected barangays for quick alerts</button>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <button type="button"
                                        onclick="setAnnouncementBarangaySelection(true)"
                                        class="rounded-lg border border-blue-300 bg-white px-3 py-1.5 text-xs font-bold text-blue-800 transition hover:bg-blue-100">
                                    Select All
                                </button>
                                <button type="button"
                                        onclick="setAnnouncementBarangaySelection(false)"
                                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-100">
                                    Clear
                                </button>
                            </div>
                        <div id="announcementTargetBarangays"
                             class="mt-3 grid max-h-72 gap-2 overflow-y-auto rounded-xl border border-blue-100 bg-white p-4 sm:grid-cols-2">
                            @foreach ($barangays as $barangay)
                                <label class="flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2 hover:bg-blue-50">
                                    <input type="checkbox"
                                           name="barangay_ids[]"
                                           value="{{ $barangay->id }}"
                                           @checked(in_array(
                                               (string) $barangay->id,
                                               array_map(
                                                   'strval',
                                                   (array) old('barangay_ids', [])
                                               ),
                                               true
                                           ))
                                           class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">

                                    <span class="text-sm font-semibold text-slate-700">
                                        {{ $barangay->barangay_name }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif

                    @error('barangay_ids')
                        <p class="mt-3 text-sm font-semibold text-red-600">{{ $message }}</p>
                    @enderror

                    @error('barangay_ids.*')
                        <p class="mt-3 text-sm font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div id="tnCustomAnnouncementSettings" class="space-y-5">
                <label class="flex cursor-pointer items-center justify-between rounded-xl border border-red-200 bg-red-50 p-4">
                    <div>
                        <p class="text-sm font-bold text-red-700">
                            🚨 Activate Calamity Mode
                        </p>
                    </div>

                    <input type="checkbox"
                           name="activate_calamity_mode"
                           value="1"
                           @checked(old('activate_calamity_mode'))
                           class="h-5 w-5 rounded border-red-300 text-red-600 focus:ring-red-500">
                </label>

                <label class="flex cursor-pointer items-center justify-between rounded-xl border border-blue-200 bg-blue-50 p-4">
                    <div>
                        <p class="text-sm font-bold text-blue-900">
                            🌦️ Show in Weather & Disaster Feed
                        </p>
                    </div>

                    <input type="checkbox"
                           name="show_in_weather_feed"
                           value="1"
                           {{ old('show_in_weather_feed') ? 'checked' : '' }}
                           class="h-5 w-5 rounded border-blue-300 text-blue-600 focus:ring-blue-500">
                </label>

                @if (in_array($role, ['admin'], true))
                    @include('components.announcement-photo-input', ['announcement' => null])
                @endif

                <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-200 pt-5">
                    <button type="button"
                            onclick="closeAnnouncementModal()"
                            class="rounded-xl border border-slate-300 px-5 py-2 text-sm font-bold text-slate-700 hover:bg-slate-50">
                        Cancel
                    </button>

                    <button type="submit"
                            class="rounded-xl bg-blue-950 px-5 py-2 text-sm font-bold text-white hover:bg-blue-900">
                        Post Announcement
                    </button>
                </div>
                </div>
            </form>
            <form id="tnQuickAnnouncementForm" method="POST" action="{{ $storeAction }}" data-tn-no-draft hidden>
                @csrf
                <input type="hidden" name="_tn_announcement_form" value="quick">
                <input type="hidden" name="announcement_preset_key" value="quick-combined">
                <input type="hidden" name="audience" value="residents">
                <div id="tnQuickAnnouncementKeys"></div>
                <div id="tnQuickAnnouncementTargets"></div>
            </form>
        </div>
    </div>

    <script>
        let tnQuickMode = false;
        let tnQuickSending = false;
        let tnQuickTargetConfirmed = false;
        function selectedAnnouncementTargets() {
            return announcementTargetBoxes().filter(box => box.checked && !box.disabled);
        }
        function selectedQuickKeys() {
            return [...document.querySelectorAll('[data-tn-quick-select]:checked')].map(box => box.dataset.tnQuickSelect);
        }
        function clearQuickSelection() {
            if (tnQuickSending) return;
            document.querySelectorAll('[data-tn-quick-select]').forEach(box => { box.checked = false; });
            updateQuickAnnouncementAvailability();
        }
        function updateQuickSelection(box) {
            const limitReached = selectedQuickKeys().length > 6;
            if (limitReached) box.checked = false;
            updateQuickAnnouncementAvailability();
            if (limitReached) document.getElementById('tnQuickAnnouncementStatus').textContent = 'Select up to six emergency types per broadcast.';
        }
        function quickCardPressed(key) {
            const selected = selectedQuickKeys();
            if (selected.length) {
                const box = [...document.querySelectorAll('[data-tn-quick-select]')].find(item => item.dataset.tnQuickSelect === key);
                if (box && !tnQuickSending) { box.checked = !box.checked; updateQuickSelection(box); }
                return;
            }
            sendQuickAnnouncement([key]);
        }
        function updateQuickAnnouncementAvailability() {
            const ready = selectedAnnouncementTargets().length > 0 && tnQuickTargetConfirmed && !tnQuickSending;
            const keys = selectedQuickKeys();
            document.querySelectorAll('[data-tn-quick-emergency]').forEach(button => { button.disabled = tnQuickSending || (!ready && !keys.length); });
            document.querySelectorAll('[data-tn-quick-select]').forEach(box => { box.disabled = tnQuickSending; box.closest('[data-tn-quick-card]')?.classList.toggle('ring-2',box.checked); });
            document.getElementById('tnQuickSelectionBar').hidden = !keys.length;
            const send = document.getElementById('tnQuickSendSelected');
            send.disabled = !ready || !keys.length;
            send.textContent = 'Send selected (' + keys.length + ')';
            const confirm = document.getElementById('tnQuickConfirmTargets');
            if (confirm) confirm.hidden = !tnQuickMode || tnQuickTargetConfirmed || !selectedAnnouncementTargets().length || tnQuickSending;
            const status = document.getElementById('tnQuickAnnouncementStatus');
            if (status && !tnQuickSending) status.textContent = !ready ? 'Select the intended barangays before sending.' : '';
        }
        function setAnnouncementMode(quick) {
            if (tnQuickSending) return;
            tnQuickMode = quick;
            const panels = ['tnAnnouncementPresetPanel', 'tnCustomAnnouncementFields', 'tnCustomAnnouncementSettings'];
            panels.forEach(id => { document.getElementById(id).hidden = quick; });
            document.getElementById('tnQuickAnnouncementPanel').hidden = !quick;
            document.getElementById('tnAnnouncementModeLabel').textContent = quick ? 'Quick Emergency Broadcast' : 'Custom Announcement';
            const switchButton = document.getElementById('tnAnnouncementModeSwitch');
            switchButton.textContent = quick ? 'Custom' : 'Quick';
            switchButton.setAttribute('aria-label', quick ? 'Switch to custom announcement' : 'Switch to quick emergency broadcast');
            updateQuickAnnouncementAvailability();
        }
        function confirmQuickAnnouncementTargets() {
            if (tnQuickSending || !selectedAnnouncementTargets().length) return;
            tnQuickTargetConfirmed = true;
            updateQuickAnnouncementAvailability();
        }
        function sendQuickAnnouncement(keys) {
            if (!tnQuickMode || tnQuickSending || !tnQuickTargetConfirmed) return;
            const ids = selectedAnnouncementTargets().map(box => box.value);
            const form = document.getElementById('tnQuickAnnouncementForm');
            const valid = new Set([...document.querySelectorAll('[data-tn-quick-emergency]')].map(button => button.dataset.tnQuickEmergency));
            if (!form || !ids.length || !keys.length || keys.length > 6 || new Set(keys).size !== keys.length || keys.some(key => !valid.has(key))) return;
            const audience = document.getElementById('audience');
            if (!audience?.value) return;
            form.elements.namedItem('audience').value = audience.value;
            const field = (name,value) => { const input = document.createElement('input'); input.type='hidden'; input.name=name; input.value=value; return input; };
            document.getElementById('tnQuickAnnouncementKeys').replaceChildren(...keys.map(key => field('quick_announcement_keys[]', key)));
            document.getElementById('tnQuickAnnouncementTargets').replaceChildren(...ids.map(id => field('barangay_ids[]', id)));
            tnQuickSending = true;
            document.getElementById('tnQuickAnnouncementStatus').textContent = 'Sending emergency announcement…';
            document.getElementById('tnAnnouncementModeSwitch').disabled = true;
            audience.disabled = true;
            announcementTargetBoxes().forEach(box => { box.disabled = true; });
            updateQuickAnnouncementAvailability();
            form.requestSubmit();
        }
        function announcementTargetBoxes() {
            return [...document.querySelectorAll('#announcementTargetBarangays input[name="barangay_ids[]"]')];
        }
        function updateAnnouncementTargetSummary() {
            const summary = document.getElementById('tnAnnouncementTargetSummary');
            if (!summary) return;
            const selected = announcementTargetBoxes().filter(box => box.checked && !box.disabled);
            summary.textContent = selected.length ? 'Recipients: ' + selected.map(box => box.closest('label')?.textContent.trim() || box.value).join(', ') : 'No target barangay selected.';
            updateQuickAnnouncementAvailability();
        }
        document.getElementById('announcementTargetBarangays')?.addEventListener('change', event => {
            if (event.isTrusted) tnQuickTargetConfirmed = selectedAnnouncementTargets().length > 0;
            updateAnnouncementTargetSummary();
        });
        const tnAnnouncementForm = document.getElementById('tnCustomAnnouncementForm');
        tnAnnouncementForm?.addEventListener('submit', event => {
            if (tnQuickMode || tnQuickSending) { event.preventDefault(); return; }
            if (selectedAnnouncementTargets().length) return;
            event.preventDefault();
            const summary = document.getElementById('tnAnnouncementTargetSummary');
            if (summary) summary.textContent = 'Select at least one target barangay before posting.';
            document.getElementById('announcementTargetBarangays')?.scrollIntoView({block:'nearest'});
        }, true);
        tnAnnouncementForm?.addEventListener('tn:draft-restored', () => { tnQuickTargetConfirmed = false; updateAnnouncementTargetSummary(); });
        updateAnnouncementTargetSummary();
        // Presentation-only helper. Never submits the announcement form or
        // touches calamity, weather-feed, audience or notification settings.
        function setAnnouncementBarangaySelection(checked) {
            if (tnQuickSending) return;
            const list = document.getElementById('announcementTargetBarangays');

            if (!list) {
                return;
            }

            list.querySelectorAll('input[type="checkbox"][name="barangay_ids[]"]').forEach((box) => {
                if (!box.disabled) {
                    box.checked = checked;
                    box.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
            tnQuickTargetConfirmed = checked && selectedAnnouncementTargets().length > 0;
            updateQuickAnnouncementAvailability();
        }

        function applyWebsiteAnnouncementPreset(select, automatic = false) {
            const form = select.closest('form');
            const title = form.elements.namedItem('title');
            const content = form.elements.namedItem('content');
            const custom = document.getElementById('tnAnnouncementCustomName');
            if (!title || !content || !custom) return;
            const option = select.selectedOptions[0];
            custom.hidden = select.value !== 'custom';
            title.required = select.value === 'custom';
            if (!option?.dataset.title) {
                if (!automatic && select.value === 'custom') {
                    title.value = '';
                    content.value = '';
                    title.focus();
                }
                return;
            }
            for (const [field, value] of [[title, option.dataset.title], [content, option.dataset.content]]) {
                field.value = value;
                field.dispatchEvent(new Event('input', {bubbles:true}));
                field.dispatchEvent(new Event('change', {bubbles:true}));
            }
            if (select.dataset.tnDeru === '1') {
                const audience = form.elements.namedItem('audience');
                if (audience) {
                    audience.value = 'residents';
                    audience.dispatchEvent(new Event('change', {bubbles:true}));
                }
                // Do not broadcast to every barangay merely by selecting a template.
            }
            // Template selection never changes either independent checkbox.
        }

        (() => {
            const picker = document.getElementById('tnAnnouncementPreset');
            if (!picker) return;
            const form = picker.closest('form');
            const refresh = () => {
                const title = form.elements.namedItem('title');
                if (!picker.value && title.value) picker.value = 'custom';
                const custom = document.getElementById('tnAnnouncementCustomName');
                custom.hidden = picker.value !== 'custom';
                title.required = picker.value === 'custom';
            };
            const pickSaved = () => {
                const key = picker.dataset.tnPresetPick;
                if (key && Array.from(picker.options).some(option => option.value === key)) {
                    picker.value = key;
                    applyWebsiteAnnouncementPreset(picker, true);
                } else refresh();
            };
            pickSaved();
            form.addEventListener('tn:draft-restored', () => {
                // Existing drafts may restore asynchronously; explicitly added presets win only on this redirect.
                queueMicrotask(pickSaved);
            });
        })();

        function openAnnouncementModal() {
            const modal = document.getElementById('announcementModal');

            if (!modal) {
                return;
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            tnQuickTargetConfirmed = false;
            setAnnouncementMode(true);
            updateAnnouncementTargetSummary();
        }

        function closeAnnouncementModal() {
            const modal = document.getElementById('announcementModal');

            if (!modal) {
                return;
            }

            if (tnQuickSending) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
        setAnnouncementMode(@json(!session('tn_announcement_manage') && !($errors->any() && old('_tn_announcement_form') === 'create')));
    </script>
@endif
@endsection