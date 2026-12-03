<?php

namespace Tests\Feature;

use App\Http\Controllers\SidebarBackgroundController;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class WebsiteSidebarFirstPaintTest extends TestCase
{
    public function test_small_sidebar_art_is_inline_and_reset_or_missing_art_is_not_reused(): void
    {
        Storage::fake('local');
        $path = 'sidebar-background/12345678-1234-1234-1234-123456789abc.png';
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAABQAAAA8CAIAAADpFA0BAAAALUlEQVR4nO3LMQ0AMAgAsDGtKEEOKvHAR9L+jax+W389ZVmWZVmWZVmW5cN5ALztAgh/uxHeAAAAAElFTkSuQmCC');
        Storage::disk('local')->put($path, $png);
        $setting = new SystemSetting;
        $setting->sidebar_background_path = $path;
        $this->assertSame('data:image/png;base64,'.base64_encode($png), SidebarBackgroundController::firstPaintArtwork($setting));
        $setting->sidebar_background_path = null;
        $this->assertNull(SidebarBackgroundController::firstPaintArtwork($setting));
        $setting->sidebar_background_path = 'sidebar-background/aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa.png';
        $this->assertNull(SidebarBackgroundController::firstPaintArtwork($setting));
        $setting->sidebar_background_path = '../secret.png';
        $this->assertNull(SidebarBackgroundController::firstPaintArtwork($setting));
    }

    public function test_sidebar_uses_one_artwork_source_and_only_explicit_click_animates(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/admin.blade.php'));
        $shared = file_get_contents(resource_path('views/components/website-render-stability.blade.php'));
        $this->assertStringContainsString('$sidebarFirstPaintArtwork ?: $sidebarBackgroundUrl', $layout);
        $this->assertStringContainsString('$sidebarBackgroundUrl && !$sidebarFirstPaintArtwork', $layout);
        $this->assertStringContainsString("setAttribute('data-tn-sidebar-motion', 'user')", $layout);
        $this->assertMatchesRegularExpression("~html\[data-theme\]:not\(\[data-tn-sidebar-boot\]\)\s*:has\(> #adminSidebar\[data-tn-sidebar-motion='user'\] \+ #adminMainContent\)\s*\{\s*transition: --tn-sidebar-reveal~", $shared);
        $this->assertStringContainsString("html[data-tn-sidebar-boot] :is(#adminSidebar, #adminMainContent, #notificationBackdrop) { transition: none !important; }", $shared);
        $this->assertStringContainsString("document.addEventListener('livewire:navigating', prepareSidebar)", $shared);
        $this->assertStringContainsString("sidebar.removeAttribute('data-tn-sidebar-motion')", $layout);
    }
}
