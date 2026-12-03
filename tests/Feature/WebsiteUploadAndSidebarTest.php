<?php

namespace Tests\Feature;

use App\Rules\SecureUploadedFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class WebsiteUploadAndSidebarTest extends TestCase
{
    public function test_website_uploads_accept_twenty_mb_and_reject_larger_files_without_changing_api_defaults(): void
    {
        foreach (config('secure_uploads.policies') as $policy => $configuration) {
            foreach ([20480 => true, 20481 => false] as $kb => $expected) {
                $file = UploadedFile::fake()->image('photo.png', 20, 20)->size($kb);
                $validator = Validator::make(['photo' => $file], ['photo' => [new SecureUploadedFile($policy, website: true)]]);
                $this->assertSame($expected, $validator->passes(), $policy.' '.$kb.' KB');
            }
            $oldLimit = (int) $configuration['max_kilobytes'];
            $file = UploadedFile::fake()->image('photo.png', 20, 20)->size($oldLimit + 1);
            $this->assertTrue(Validator::make(['photo' => $file], ['photo' => [new SecureUploadedFile($policy)]])->fails(), $policy);
        }
    }

    public function test_website_pdf_evidence_and_executable_name_validation(): void
    {
        $pdf = UploadedFile::fake()->createWithContent('evidence.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF")->size(20480);
        $this->assertTrue(Validator::make(['file' => $pdf], ['file' => [new SecureUploadedFile('incident_evidence', website: true)]])->passes());
        $file = UploadedFile::fake()->image('payload.php.png', 20, 20);
        $this->assertTrue(Validator::make(['file' => $file], ['file' => [new SecureUploadedFile('profile_photo', website: true)]])->fails());
    }

    public function test_shared_sidebar_uses_synchronized_geometry_and_link_only_highlight(): void
    {
        $render = file_get_contents(resource_path('views/components/website-render-stability.blade.php'));
        $layout = file_get_contents(resource_path('views/layouts/admin.blade.php'));
        $theme = file_get_contents(resource_path('views/components/theme-coverage.blade.php'));
        $this->assertStringContainsString(':is(#adminSidebar, #adminMainContent, #notificationBackdrop) { transition: none !important; }', $render);
        // The three edges now share a single inherited animated property.
        $this->assertStringContainsString('TN_SIDEBAR_MOTION_V3', $render);
        $this->assertStringContainsString('@property --tn-sidebar-reveal', $render);
        $this->assertStringContainsString('inherits: true', $render);
        $this->assertStringContainsString('transition: --tn-sidebar-reveal var(--tn-sidebar-duration) var(--tn-sidebar-easing)', $render);
        $this->assertStringContainsString('padding-left: var(--tn-sidebar-reveal)', $render);
        $this->assertStringContainsString('#notificationBackdrop { left: var(--tn-sidebar-reveal)', $render);
        $this->assertStringContainsString('translate: calc(var(--tn-sidebar-reveal) - var(--tn-sidebar-width))', $render);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $render);
        $this->assertStringContainsString('prefers-reduced-motion: no-preference', $render);
        $this->assertStringContainsString('tn-sidebar-chevron-float', $render);
        $this->assertStringContainsString('transform: rotate(180deg)', $render);
        $this->assertStringContainsString('clearTimeout(sidebarMotionCleanup)', $layout);
        $this->assertStringContainsString('sidebar.inert = isCollapsed', $layout);
        $this->assertStringContainsString('M15 6l-6 6 6 6', $layout);
        $this->assertStringContainsString("toggleButton.setAttribute('aria-label', toggleButton.title)", $layout);
        $this->assertStringContainsString('a.tn-sidebar-brand[href]:active', $theme);
        $this->assertStringContainsString('$canEditSystemBranding', $layout);
    }
}
