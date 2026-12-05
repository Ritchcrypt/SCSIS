<?php

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

final class WebsiteGlobalUiConsistencyTest extends TestCase
{
    private function source(string $path): string
    {
        $content = file_get_contents(dirname(__DIR__, 2).'/'.$path);
        $this->assertIsString($content);

        return $content;
    }

    public function test_shared_authenticated_layout_loads_the_screen_only_presentation_once(): void
    {
        $layout = $this->source('resources/views/layouts/admin.blade.php');
        $include = "@include('components.global-ui-consistency')";
        $this->assertSame(1, substr_count($layout, $include));
        $this->assertGreaterThan(strpos($layout, "@include('components.theme-coverage')"), strpos($layout, $include));
        $style = $this->source('resources/views/components/global-ui-consistency.blade.php');
        $this->assertStringContainsString('@media screen', $style);
        $this->assertStringNotContainsString('<script', $style);
        $this->assertStringNotContainsString('data-theme-role', $style);
        $this->assertStringContainsString('var(--tn-surface)', $style);
        $this->assertStringContainsString('var(--tn-border)', $style);
        $this->assertStringContainsString('var(--tn-accent)', $style);
    }

    public function test_all_active_role_dashboards_opt_into_the_same_metric_style(): void
    {
        foreach (['admin/dashboard', 'official/dashboard', 'dashboards/resident'] as $dashboard) {
            $view = $this->source('resources/views/'.$dashboard.'.blade.php');
            $this->assertStringContainsString("@extends('layouts.admin')", $view);
            $this->assertSame(1, substr_count($view, 'data-tn-dashboard-metrics'));
        }
    }

    public function test_shared_picker_and_report_range_keep_native_controls(): void
    {
        $picker = $this->source('resources/views/components/website-rounded-selects.blade.php');
        $reports = $this->source('resources/views/reports/index.blade.php');
        $this->assertStringContainsString('::picker-icon', $picker);
        $this->assertStringContainsString(':open::picker-icon', $picker);
        $this->assertStringContainsString('transform:rotate(180deg)', $picker);
        $this->assertStringContainsString('prefers-reduced-motion', $picker);
        $this->assertStringContainsString('name="period"', $reports);
        $this->assertStringContainsString('handleReportsTimelineChange(this)', $reports);
        $this->assertStringContainsString('top: calc(100% + 8px)', $reports);
        $live = $this->source('resources/views/reports/live.blade.php');
        $this->assertSame(2, substr_count($live, 'class="tn-dropdown-triangle"'));
        $this->assertStringNotContainsString('⌄', $live);
    }

    public function test_shared_shell_preserves_existing_control_hooks(): void
    {
        $style = $this->source('resources/views/components/global-ui-consistency.blade.php');
        foreach (['#sidebarToggleButton', '#themePreferenceTriggerButton', '.tn-bell-panel', '#tn-staff-chat', '#tn-header-account', ':focus-visible', 'max-width: 767px'] as $hook) {
            $this->assertStringContainsString($hook, $style);
        }
        $layout = $this->source('resources/views/layouts/admin.blade.php');
        $this->assertStringContainsString("classList.toggle('pl-72', !isCollapsed)", $layout);
        $this->assertStringContainsString("@include('components.staff-chat')", $layout);
    }
}
