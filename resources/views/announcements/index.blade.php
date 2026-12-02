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
    | Admin, Official, and Dao can post/delete announcements.
    | Residents can only view announcements.
    */
    $canManageAnnouncements = in_array($role, ['admin', 'official', 'dao'], true);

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

            <p class="mt-1 text-sm text-slate-500">
                Advisories and emergency notifications
            </p>
        </div>

        @if ($canManageAnnouncements && $storeRouteName)
            <button type="button"
                    onclick="openAnnouncementModal()"
                    class="inline-flex items-center justify-center rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white shadow-sm hover:bg-blue-900">
                + Post Announcement
            </button>
        @endif
    </div>

    {{-- Flash Messages --}}
    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if ($canManageAnnouncements && $errors->any())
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

                $targetBarangayNames = (
                    $barangayTargetingReady
                    && $announcement->relationLoaded('targetBarangays')
                )
                    ? $announcement->targetBarangays
                        ->pluck('barangay_name')
                        ->values()
                    : collect();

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

                                <span class="rounded-full border px-3 py-1 text-xs font-bold {{ $categoryClass }}">
                                    {{ $announcement->display_category }}
                                </span>

                                <span class="rounded-full border px-3 py-1 text-xs font-bold {{ $priorityClass }}">
                                    {{ $announcement->display_priority }}
                                </span>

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

                                @if ($announcement->activate_calamity_mode)
                                    <span class="rounded-full border border-red-200 bg-red-100 px-3 py-1 text-xs font-bold text-red-700">
                                        Calamity Mode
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

                                @if ($barangayTargetingReady)
                                    <span>•</span>
                                    <span>
                                        Barangay:
                                        {{ $targetBarangayNames->isNotEmpty()
                                            ? $targetBarangayNames->join(', ')
                                            : 'Legacy / Unscoped' }}
                                    </span>
                                @endif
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
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-14 text-center shadow-sm">
                <h3 class="text-base font-bold text-slate-900">
                    No announcements yet
                </h3>

                <p class="mt-2 text-sm text-slate-500">
                    {{ $canManageAnnouncements
                        ? 'Post the first community announcement, advisory, or emergency notice.'
                        : 'No community announcements, advisories, or emergency notices are available yet.' }}
                </p>

                @if ($canManageAnnouncements && $storeRouteName)
                    <button type="button"
                            onclick="openAnnouncementModal()"
                            class="mt-5 inline-flex items-center justify-center rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white shadow-sm hover:bg-blue-900">
                        + Post Announcement
                    </button>
                @endif
            </div>
        @endforelse
    </div>

    @if ($announcements->hasPages())
        <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-sm">
            {{ $announcements->links() }}
        </div>
    @endif
</div>

@if ($canManageAnnouncements && $storeRouteName)
    {{-- Post Announcement Modal --}}
    <div id="announcementModal" class="fixed inset-0 z-50 {{ $errors->any() && old('title') !== null ? 'flex' : 'hidden' }} items-center justify-center bg-black/40 p-4">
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

            <form method="POST" action="{{ $storeAction }}" enctype="multipart/form-data" data-tn-draft class="space-y-5">
                @csrf

                <div>
                    <label for="title" class="mb-2 block text-sm font-semibold text-slate-700">
                        Title *
                    </label>

                    <input id="title"
                           type="text"
                           name="title"
                           value="{{ old('title') }}"
                           required

                           class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">

                    @error('title')
                        <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="content" class="mb-2 block text-sm font-semibold text-slate-700">
                        Content *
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

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label for="category" class="mb-2 block text-sm font-semibold text-slate-700">
                            Category
                        </label>

                        <select id="category"
                                name="category"
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                            @foreach ($categories as $value => $label)
                                <option value="{{ $value }}" @selected(old('category', 'general') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="priority" class="mb-2 block text-sm font-semibold text-slate-700">
                            Priority
                        </label>

                        <select id="priority"
                                name="priority"
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                            @foreach ($priorities as $value => $label)
                                <option value="{{ $value }}" @selected(old('priority', 'normal') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="audience" class="mb-2 block text-sm font-semibold text-slate-700">
                            Audience
                        </label>

                        <select id="audience"
                                name="audience"
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                            @foreach ($audiences as $value => $label)
                                <option value="{{ $value }}" @selected(old('audience', 'everyone') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>


                <div class="rounded-2xl border border-blue-200 bg-blue-50/50 p-5">
                    <div class="flex flex-col gap-1">
                        <label class="text-sm font-bold text-slate-800">
                            Target Barangays *
                        </label>

                        <p class="text-sm leading-6 text-slate-600">
                            Only users assigned to the selected barangays and matching the chosen audience will receive and see this announcement.
                        </p>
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
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                            <span class="text-xs font-semibold text-slate-600">Choose the barangays to receive this announcement</span>
                            <div class="flex items-center gap-2" aria-label="Barangay selection actions">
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
                <label class="flex cursor-pointer items-center justify-between rounded-xl border border-red-200 bg-red-50 p-4">
                    <div>
                        <p class="text-sm font-bold text-red-700">
                            🚨 Activate Calamity Mode
                        </p>

                        <p class="mt-1 text-sm text-red-600">
                            Sends an emergency-priority alert only to matching users in the selected barangays and automatically shows this announcement in the Weather & Disaster Feed.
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
                            Show in Weather & Disaster Feed
                        </p>

                        <p class="mt-1 text-sm leading-5 text-blue-700">
                            Use this for PAGASA, MDRRMO, flood, typhoon, evacuation, weather, emergency, or disaster advisories.
                            Normal announcements should stay unchecked.
                        </p>
                    </div>

                    <input type="checkbox"
                           name="show_in_weather_feed"
                           value="1"
                           {{ old('show_in_weather_feed') ? 'checked' : '' }}
                           class="h-5 w-5 rounded border-blue-300 text-blue-600 focus:ring-blue-500">
                </label>

                @if ($role === 'admin')
                    @include('components.announcement-photo-input', ['announcement' => null])
                @endif

                <div class="flex justify-end gap-3 border-t border-slate-200 pt-5">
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
            </form>
        </div>
    </div>

    <script>
        // Presentation-only helper. Never submits the announcement form or
        // touches calamity, weather-feed, audience or notification settings.
        function setAnnouncementBarangaySelection(checked) {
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
        }

        function openAnnouncementModal() {
            const modal = document.getElementById('announcementModal');

            if (!modal) {
                return;
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeAnnouncementModal() {
            const modal = document.getElementById('announcementModal');

            if (!modal) {
                return;
            }

            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
@endif
@endsection