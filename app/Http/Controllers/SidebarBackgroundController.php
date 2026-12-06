<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RecordsOperationalActivity;
use App\Models\SystemSetting;
use App\Rules\SecureUploadedFile;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

final class SidebarBackgroundController extends Controller
{
    use RecordsOperationalActivity;

    private static function safePath(mixed $path): ?string
    {
        return is_string($path) && preg_match('/\Asidebar-background\/[a-f0-9-]{36}\.(?:jpg|jpeg|png|webp)\z/D', $path) === 1 ? $path : null;
    }
    public static function uploadedUrl(?SystemSetting $setting): ?string
    {
        $path = self::safePath($setting?->sidebar_background_path);
        return $path && Storage::disk('local')->exists($path) ? route('sidebar-background.image', ['v'=>substr(hash('sha256',$path),0,16)], false) : null;
    }
    /** A bounded, first-paint artwork image; never embed private user photos. */
    public static function firstPaintArtwork(?SystemSetting $setting): ?string
    {
        $path = self::safePath($setting?->sidebar_background_path);
        if (!$path) return null;
        try {
            $disk = Storage::disk('local');
            if (!$disk->exists($path)) return null;
            $limit = 256 * 1024;
            $size = $disk->size($path);
            if ($size <= 0 || $size > 5 * 1024 * 1024) return null;
            $key = 'tn-sidebar-first-paint-v1:'.hash('sha256', $path.'|'.$size.'|'.$disk->lastModified($path));
            $make = static function () use ($disk, $path, $size, $limit): ?string {
                $bytes = $disk->get($path);
                if (!is_string($bytes) || strlen($bytes) !== $size) return null;
                $info = @getimagesizefromstring($bytes);
                $mime = $info['mime'] ?? '';
                if (!$info || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) return null;
                if ($size <= $limit) return 'data:'.$mime.';base64,'.base64_encode($bytes);
                // No mandatory dependency: preserve the ordinary image URL if GD is unavailable.
                // Limit decode dimensions and never inline a multi-megabyte image in every page.
                if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg') || $info[0]*$info[1] > 8000000) return null;
                $source = @imagecreatefromstring($bytes);
                if (!$source) return null;
                try {
                    foreach ([1.0, 0.75, 0.5] as $step) {
                        $scale = min(1, 720/$info[0], 2160/$info[1]) * $step;
                        $w = max(1, (int) round($info[0]*$scale));
                        $h = max(1, (int) round($info[1]*$scale));
                        $image = imagecreatetruecolor($w, $h);
                        if (!$image) return null;
                        try {
                            imagefill($image, 0, 0, imagecolorallocate($image, 15, 23, 42));
                            imagecopyresampled($image, $source, 0, 0, 0, 0, $w, $h, $info[0], $info[1]);
                            ob_start();
                            try {
                                $ok = imagejpeg($image, null, 83);
                                $encoded = ob_get_contents();
                            } finally { ob_end_clean(); }
                            if ($ok && is_string($encoded) && $encoded !== '' && strlen($encoded) <= $limit) {
                                return 'data:image/jpeg;base64,'.base64_encode($encoded);
                            }
                        } finally { imagedestroy($image); }
                    }
                } finally { imagedestroy($source); }
                return null;
            };
            if ($size <= $limit) return $make();
            // Cache only the bounded derivative, not the original upload. Version follows the file.
            return Cache::store('file')->remember($key, now()->addDay(), $make);
        } catch (Throwable $e) {
            // Branding failure must never block the authenticated page.
            return null;
        }
    }
    private function authorizeEditor(Request $request): void
    {
        Gate::authorize('manageSystemBranding');
        abort_unless($request->user()?->isActive(), 403);
        abort_unless(Schema::hasColumn('system_settings','sidebar_background_path'),503,'Run the sidebar background migration first.');
    }
    public function show(Request $request): BinaryFileResponse
    {
        abort_unless($request->user()?->isActive(),403);
        abort_unless(Schema::hasColumn('system_settings','sidebar_background_path'),404);
        $path=self::safePath(SystemSetting::query()->first()?->sidebar_background_path);
        abort_unless($path && Storage::disk('local')->exists($path),404);
        $mime=match(pathinfo($path,PATHINFO_EXTENSION)){'png'=>'image/png','webp'=>'image/webp',default=>'image/jpeg'};
        $version = substr(hash('sha256', $path), 0, 16);
        // Artwork is shared branding, not personal data. Cache only a matching immutable version.
        $requested = $request->query('v');
        $versioned = is_string($requested) && hash_equals($version, $requested);
        $response = response()->file(Storage::disk('local')->path($path), ['Content-Type'=>$mime,'X-Content-Type-Options'=>'nosniff']);
        // BinaryFileResponse defaults to public; explicitly override it after construction.
        $response->headers->set('Cache-Control', $versioned ? 'private, max-age=86400, immutable' : 'private, no-store');
        if ($versioned) { $response->setEtag($version); $response->isNotModified($request); }
        return $response;
    }
    public function update(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $this->authorizeEditor($request);
        $request->validate(['sidebar_background'=>['required','image','mimes:jpg,jpeg,png,webp','max:'.SecureUploadedFile::WEBSITE_MAX_KILOBYTES,'dimensions:max_width=4096,max_height=4096',new SecureUploadedFile('sidebar_background', website: true)]]);
        // The field accepts portrait images; use explicit dimension comparison rather than exact aspect ratio.
        $file=$request->file('sidebar_background');
        $size=@getimagesize($file->getRealPath());
        if (!$size || $size[1] <= $size[0]) {
            if ($request->routeIs('api.v1.system-branding.*')) throw \Illuminate\Validation\ValidationException::withMessages(['sidebar_background'=>'Choose a vertical (portrait) image.']);
            return back()->withErrors(['sidebar_background'=>'Choose a vertical (portrait) image.']);
        }
        $ext=strtolower((string)$file->extension());
        abort_unless(in_array($ext,['jpg','jpeg','png','webp'],true),422);
        $path=$file->storeAs('sidebar-background',Str::uuid().'.'.$ext,'local');
        abort_unless(self::safePath($path),500,'Unable to save sidebar image.');
        try { $old=$this->replace($path); } catch(Throwable $e) { Storage::disk('local')->delete($path); throw $e; }
        if ($old && $old!==$path) Storage::disk('local')->delete($old);
        $this->recordOperationalActivity('system_branding.sidebar_updated','configuration','Sidebar background updated.',[], $request);
        if ($request->routeIs('api.v1.system-branding.*')) return response()->json(['message'=>'Sidebar background updated.']);
        return back()->with('success','Sidebar background updated.');
    }
    public function reset(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $this->authorizeEditor($request);
        $old=$this->replace(null);
        if($old)Storage::disk('local')->delete($old);
        $this->recordOperationalActivity('system_branding.sidebar_reset','configuration','Sidebar background reset.',[], $request);
        if ($request->routeIs('api.v1.system-branding.*')) return response()->json(['message'=>'Default sidebar restored.']);
        return back()->with('success','Default sidebar restored.');
    }
    private function replace(?string $path): ?string
    {
        SystemSetting::query()->firstOrCreate([],['system_name'=>'TabangNow','system_subtitle'=>'Dao, Capiz']);
        return DB::transaction(function () use($path) {
            $setting=SystemSetting::query()->lockForUpdate()->firstOrFail();
            $old=self::safePath($setting->sidebar_background_path);
            $setting->sidebar_background_path=$path;
            $setting->save();
            return $old;
        });
    }
}
