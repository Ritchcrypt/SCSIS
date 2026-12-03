<?php

namespace Tests\Feature;

use Tests\TestCase;

final class WebsiteModuleBackButtonTest extends TestCase
{
    public function test_shared_back_link_renders_an_explicit_destination_and_accessible_label(): void
    {
        $html = view('components.module-back-button', [
            'href' => '/example-parent?filter=active',
            'label' => 'Back to records',
        ])->render();
        $this->assertStringContainsString('href="/example-parent?filter=active"', $html);
        $this->assertStringContainsString('aria-label="Back to records"', $html);
        $this->assertStringContainsString('data-tn-module-back', $html);
        $this->assertMatchesRegularExpression('/<\/svg>\s*<\/a>/', $html);
    }

    public function test_secondary_views_use_the_shared_component(): void
    {
        foreach ([
            'views/admin/activity-logs/recovery',
            'views/admin/activity-logs/show',
            'views/admin/system-branding/edit',
            'views/admin/users/form',
            'views/admin/users/show',
            'views/announcements/edit',
            'views/distress-signal/create',
            'views/emergency-alerts/show',
            'views/incidents/create',
            'views/incidents/show',
            'views/profile/edit',
            'views/reports/download-selection',
            'views/resident-complaints/create',
            'views/resident-complaints/show',
            'views/security/admin-mfa',
        ] as $path) {
            $source = file_get_contents(resource_path($path.'.blade.php'));
            $this->assertStringContainsString("@include('components.module-back-button'", $source, $path);
        }
        $layout = file_get_contents(resource_path('views/layouts/admin.blade.php'));
        $this->assertStringNotContainsString("@include('components.module-back-button'", $layout);
    }
}
