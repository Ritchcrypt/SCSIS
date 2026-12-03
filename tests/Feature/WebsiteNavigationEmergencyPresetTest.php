<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class WebsiteNavigationEmergencyPresetTest extends TestCase
{
    public function test_sidebar_reorders_existing_links_without_a_separate_editor(): void
    {
        $source = file_get_contents(resource_path('views/components/sidebar-module-order.blade.php'));
        $this->assertStringContainsString('data-tn-reordering', $source);
        $this->assertStringContainsString('pointerdown', $source);
        $this->assertStringContainsString('pointermove', $source);
        $this->assertStringContainsString('pointercancel', $source);
        $this->assertStringContainsString('nav.insertBefore', $source);
        $this->assertStringContainsString('tabangnow.sidebar.order.v1:', $source);
        $this->assertStringContainsString('Done editing', $source);
        $this->assertStringNotContainsString('tn-order-panel', $source);
        $this->assertStringNotContainsString('data-tn-order-list', $source);
    }

    public function test_navigation_and_presets_contract(): void
    {
        $this->assertFalse(Route::has('admin.roster.index'));
        $this->assertTrue(Route::has('official.roster.index'));
        $layout = file_get_contents(resource_path('views/layouts/admin.blade.php'));
        $this->assertStringNotContainsString("'admin.roster.index'", $layout);
        $this->assertStringContainsString('data-tn-module-order', $layout);
        $this->assertStringContainsString("components.sidebar-module-order", $layout);
        $this->assertGreaterThanOrEqual(8, count(config('website_response_presets.announcements')));
        $this->assertGreaterThanOrEqual(8, count(config('website_response_presets.incidents')));
        $view = file_get_contents(resource_path('views/announcements/index.blade.php'));
        $this->assertStringContainsString('name="resident_emergency_broadcast"', $view);
        $this->assertStringContainsString("@if (\$role === 'admin' && \$barangayTargetingReady && \$barangays->isNotEmpty())", $view);
        $this->assertMatchesRegularExpression('/<button\b[^>]*type="submit"[^>]*name="resident_emergency_broadcast"[^>]*value="1"[^>]*>/s', $view);
        $this->assertStringNotContainsString('data-confirm=', $view);
        $this->assertStringContainsString("@include('components.announcement-picker')", $view);
        $incident = file_get_contents(resource_path('views/incidents/create.blade.php'));
        $this->assertStringContainsString('tnIncidentPreset', $incident);
        $this->assertStringContainsString('name="incident_description"', $incident);
        foreach (['admin/activity-logs/recovery', 'announcements/edit', 'distress-signal/create'] as $page) {
            $source = file_get_contents(resource_path('views/'.$page.'.blade.php'));
            $this->assertStringContainsString('tn-module-title-row', $source);
            $this->assertStringContainsString("@include('components.module-back-button'", $source);
        }
        $back = file_get_contents(resource_path('views/components/module-back-button.blade.php'));
        $this->assertStringContainsString('data-tn-module-back', $back);
        $this->assertStringContainsString('aria-label="{{ $label }}"', $back);
        $this->assertStringContainsString('href="{{ $href }}"', $back);
    }
}
