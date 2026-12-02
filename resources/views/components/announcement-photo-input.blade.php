<div>
    @if (!empty($announcement?->photo_path))
        <p class="mb-2 text-sm font-semibold text-slate-700">Current photo</p>
        <a href="{{ route('announcements.photo', $announcement) }}" target="_blank" rel="noopener">
            <img src="{{ route('announcements.photo', $announcement) }}" alt="Current announcement photo" class="mb-3 max-h-64 w-auto rounded-xl object-contain">
        </a>
    @endif
    <label for="announcement_photo" class="mb-2 block text-sm font-semibold text-slate-700">{{ !empty($announcement?->photo_path) ? 'Replace photo (optional)' : 'Photo (optional)' }}</label>
    <input id="announcement_photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-image-preview="true"
           class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:font-semibold file:text-blue-700">
    <p class="mt-1 text-xs text-slate-500">JPG, PNG or WEBP · Max 10 MB.</p>
    @error('photo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
