<?php

namespace Tests\Feature;

use App\Support\WebsiteRoleLabel;
use Tests\TestCase;

final class WebsiteDecemberThemeLabelsTest extends TestCase
{
    public function test_deru_duty_card_links_to_user_management_and_official_cards_remain_display_only(): void
    {
        foreach (['admin/dashboard', 'official/dashboard', 'dashboards/official'] as $path) {
            $view = file_get_contents(resource_path('views/'.$path.'.blade.php'));
            $this->assertStringNotContainsString('Community Safety Overview', $view);
            $this->assertStringNotContainsString('DERU Dashboard', $view);
            $this->assertStringNotContainsString('Official Dashboard', $view);
            if ($path === 'admin/dashboard') {
                $this->assertStringContainsString("<a href=\"{{ route('admin.users.index') }}\"", $view);
                $this->assertStringNotContainsString('<div class="tn-duty-monitor ', $view);
                $this->assertMatchesRegularExpression('/<a[^>]+admin\.users\.index[^>]*>.*?Officials On Duty.*?<\/a>/s', $view);
            } else {
                $this->assertStringContainsString('<div class="tn-duty-monitor ', $view);
                $this->assertStringNotContainsString("route('admin.users.index')", $view);
            }
            $this->assertStringNotContainsString("route('official.roster.index')", $view);
        }
        $branding = file_get_contents(resource_path('views/admin/system-branding/edit.blade.php'));
        $this->assertMatchesRegularExpression('/id="sidebar_background"[^>]*file:rounded-lg[^>]*file:bg-blue-50/', $branding);
    }

    public function test_shared_hotline_and_weather_presentation(): void
    {
        $hotline = file_get_contents(resource_path('views/emergency-mode/index.blade.php'));
        $this->assertStringNotContainsString('tn-hotline-guidance', $hotline);
        $this->assertStringContainsString('Emergency hotlines added by Admin or Official will appear here.', $hotline);
        foreach (['components/dashboard', 'dashboards'] as $directory) {
            $weather = file_get_contents(resource_path('views/'.$directory.'/weather-disaster-feed.blade.php'));
            $this->assertStringNotContainsString('Automatic Weather Advisory', $weather);
            $this->assertStringContainsString('Weather Advisory', $weather);
            $this->assertStringContainsString('data-risk=', $weather);
        }
        $theme = file_get_contents(resource_path('views/components/theme-coverage.blade.php'));
        $this->assertStringContainsString('box-shadow:inset 3px 0 var(--tn-accent,#2563eb)!important', $theme);
        $this->assertStringNotContainsString('.tn-weather-advisory[data-risk=', $theme);
        $this->assertStringContainsString(':is(a,.tn-duty-monitor,.reports-metric-card):is(:hover,:focus-visible)', $theme);
        $dashboard = file_get_contents(resource_path('views/admin/dashboard.blade.php'));
        $this->assertStringContainsString("route('admin.users.index')", $dashboard);
        $this->assertStringContainsString('Officials On Duty', $dashboard);
        $this->assertSame('Admin', WebsiteRoleLabel::format('admin'));
    }
}
