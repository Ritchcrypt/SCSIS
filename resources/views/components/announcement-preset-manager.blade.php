@if ($role === 'admin' && \Illuminate\Support\Facades\Schema::hasTable('website_announcement_presets'))
    <details id="tnAnnouncementPresetManager" class="mb-5 rounded-xl border border-slate-200 bg-white p-4" @if(session('tn_announcement_manage') && !session('tn_announcement_picked')) open @endif>
        <summary class="cursor-pointer text-sm font-bold text-slate-700">Add / Remove</summary>
        <form method="POST" action="{{ route('admin.announcements.presets.manage') }}" data-tn-no-draft class="mt-4 space-y-3">
            @csrf
            <input type="hidden" name="preset_action" value="save">
            <label for="tnPresetName" class="block text-sm font-semibold">Announcement name</label>
            <input id="tnPresetName" name="preset_title" value="{{ old('preset_title') }}" required maxlength="255" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
            <label for="tnPresetContent" class="block text-sm font-semibold">Premade description</label>
            <textarea id="tnPresetContent" name="preset_content" required maxlength="5000" rows="4" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ old('preset_content') }}</textarea>
            @error('preset_title') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            @error('preset_content') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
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
