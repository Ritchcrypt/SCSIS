<?php

namespace Tests\Feature;

use Tests\TestCase;

class WebsiteRenderStabilityTest extends TestCase
{
    public function test_shared_first_paint_and_sidebar_state_are_initialized_before_assets(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/admin.blade.php'));
        $head = file_get_contents(resource_path('views/partials/head.blade.php'));
        $shared = file_get_contents(resource_path('views/components/website-render-stability.blade.php'));
        $this->assertLessThan(strpos($layout, '@vite('), strpos($layout, "@include('components.website-render-stability')"));
        $this->assertLessThan(strpos($head, '@vite('), strpos($head, "@include('components.website-render-stability')"));
        $this->assertStringContainsString('data-tn-sidebar-boot', $shared);
        $this->assertStringContainsString('prefers-reduced-motion', $shared);
        $this->assertStringContainsString("root.classList.toggle('dark'", $shared);
        $this->assertStringContainsString("removeAttribute('data-tn-sidebar-boot')", $layout);
    }

    public function test_scroll_keeper_leaves_reload_to_browser_and_restores_same_path_only_once(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString("window.history.scrollRestoration = 'auto'", $js);
        $this->assertStringContainsString("navigationType() !== 'navigate'", $js);
        $this->assertStringContainsString('entry.account !== account()', $js);
        $this->assertStringContainsString('entry.path !== window.location.pathname', $js);
        $this->assertStringNotContainsString('setTimeout(scrollNow', $js);
        $this->assertStringNotContainsString('requestAnimationFrame(scrollNow)', $js);
    }

    public function test_cached_protected_page_still_requires_authentication_revalidation(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/admin.blade.php'));
        $this->assertMatchesRegularExpression("/'pagehide',\s*function \(event\) \{.*?if \(event.persisted\) \{\s*concealAuthenticatedDocument\(\);/s", $layout);
        $this->assertMatchesRegularExpression("/'pageshow',\s*function \(event\) \{\s*if \(event.persisted\) \{\s*refreshThroughLaravel\(\);/s", $layout);
        $this->assertStringContainsString('window.location.reload();', $layout);
    }
}
