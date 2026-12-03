@php
    $tnAnnouncementPresets = \App\Support\WebsiteAnnouncementPresets::options();
    $tnPickedAnnouncement = (string) old('announcement_preset_key', session('tn_announcement_picked', old('title') ? 'custom' : ''));
@endphp
<div class="rounded-xl border border-slate-200 bg-white p-4">
    <label for="tnAnnouncementPreset" class="sr-only">Select announcement</label>
    <select id="tnAnnouncementPreset" name="announcement_preset_key" required data-tn-deru="{{ $role === 'admin' ? '1' : '0' }}" data-tn-preset-pick="{{ session('tn_announcement_picked', '') }}" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700" onchange="applyWebsiteAnnouncementPreset(this)">
        <option value="">Announcement</option>
        @foreach ($tnAnnouncementPresets as $key => $preset)
            <option value="{{ $key }}" data-title="{{ $preset['title'] }}" data-content="{{ $preset['content'] }}" @selected($tnPickedAnnouncement === $key)>{{ $preset['title'] }}</option>
        @endforeach
        <option value="custom" @selected($tnPickedAnnouncement === 'custom')>Write your own</option>
    </select>
    @error('announcement_preset_key') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
<div id="tnAnnouncementCustomName" @if ($tnPickedAnnouncement !== 'custom') hidden @endif>
    <label for="title" class="mb-2 block text-sm font-semibold text-slate-700">Announcement name</label>
    <input id="title" name="title" type="text" maxlength="255" value="{{ old('title') }}" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-700">
    @error('title') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
