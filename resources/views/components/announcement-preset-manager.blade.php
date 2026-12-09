@if ($role === 'admin' && \Illuminate\Support\Facades\Schema::hasTable('website_announcement_presets'))
    <details id="tnAnnouncementPresetManager" class="mb-5 rounded-xl border border-slate-200 bg-white p-4" @if(session('tn_announcement_manage') && !session('tn_announcement_picked')) open @endif>
        <summary class="cursor-pointer text-sm font-bold text-slate-700">Add / Remove</summary>
        <form method="POST" action="{{ route('admin.announcements.presets.manage') }}" data-tn-no-draft class="mt-4 space-y-3">
            @csrf
            <input type="hidden" name="preset_action" value="save">
            <label for="tnPresetEdit" class="block text-sm font-semibold">Load existing custom template (optional)</label>
            <select id="tnPresetEdit" class="w-full rounded-xl border px-3 py-2" onchange="const o=this.selectedOptions[0];if(!o?.dataset.title)return;const f=this.form;f.elements.preset_title.value=o.dataset.title;f.elements.preset_content.value=o.dataset.content;f.querySelector('input[type=checkbox][name=quick_enabled]').checked=o.dataset.quick==='1';f.elements.quick_icon.value=o.dataset.icon;f.elements.quick_icon.dispatchEvent(new Event('change'));">
                <option value="">New template</option>
                @foreach (\App\Support\WebsiteAnnouncementPresets::options() as $key => $preset)
                    @continue(!str_starts_with($key, 'custom-'))
                    <option value="{{ $key }}" data-title="{{ $preset['title'] }}" data-content="{{ $preset['content'] }}" data-quick="{{ !empty($preset['quick_enabled']) ? '1' : '0' }}" data-icon="{{ $preset['quick_icon'] ?? 'warning' }}">{{ $preset['title'] }}</option>
                @endforeach
            </select>
            <label for="tnPresetName" class="block text-sm font-semibold">Announcement name</label>
            <input id="tnPresetName" name="preset_title" value="{{ old('preset_title') }}" required maxlength="255" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
            <label for="tnPresetContent" class="block text-sm font-semibold">Premade description</label>
            <textarea id="tnPresetContent" name="preset_content" required maxlength="5000" rows="4" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ old('preset_content') }}</textarea>
            @error('preset_title') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            @error('preset_content') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <input type="hidden" name="quick_enabled" value="0">
            <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="quick_enabled" value="1" @checked(old('quick_enabled'))> Include in Quick Announcements</label>
            <label for="tnQuickIcon" class="block text-sm font-semibold">Icon</label>
            <select id="tnQuickIcon" name="quick_icon" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                @foreach (\App\Support\QuickEmergencyAnnouncements::ICONS as $icon => $label)
                    <option value="{{ $icon }}" @selected(old('quick_icon', 'warning') === $icon)>{{ $label }}</option>
                @endforeach
            </select>
            <div class="flex flex-wrap gap-2" aria-label="Icon choices">
                @foreach (\App\Support\QuickEmergencyAnnouncements::ICONS as $icon => $label)
                    <button type="button" title="{{ $label }}" aria-label="{{ $label }}" data-tn-icon-choice="{{ $icon }}" onclick="document.getElementById('tnQuickIcon').value=this.dataset.tnIconChoice;document.getElementById('tnQuickIcon').dispatchEvent(new Event('change'))" class="rounded-lg border p-2">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ \App\Support\QuickEmergencyAnnouncements::ICON_PATHS[$icon] }}"/></svg>
                    </button>
                @endforeach
            </div>
            @error('quick_icon') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <p class="text-xs">Quick templates: up to 80 title characters and 650 message characters.</p>
            <button type="submit" class="rounded-xl bg-blue-700 px-4 py-2 text-sm font-semibold text-white">Add / Update</button>
        </form>
        <form method="POST" action="{{ route('admin.announcements.presets.manage') }}" data-tn-no-draft class="mt-4 space-y-3 border-t border-slate-200 pt-4">
            @csrf
            <input type="hidden" name="preset_action" value="remove">
            <label for="tnRemovePreset" class="block text-sm font-semibold">Existing announcement</label>
            <select id="tnRemovePreset" name="preset_key" required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                <option value="">Announcement</option>
                @foreach (\App\Support\WebsiteAnnouncementPresets::options() as $key => $preset)
                    <option value="{{ $key }}">{{ $preset['title'] }}</option>
                @endforeach
            </select>
            @error('preset_key') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <button type="submit" data-confirm="Remove this template from future selection? Published announcements remain unchanged." class="rounded-xl border border-red-300 px-4 py-2 text-sm font-semibold text-red-700">Remove</button>
        </form>
    </details>
@endif
