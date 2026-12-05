<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class WebsiteFinalizationContractTest extends TestCase
{
    private function source(string $path): string
    {
        return file_get_contents(dirname(__DIR__, 2).'/'.$path);
    }

    public function test_sidebar_uses_one_width_and_explicit_hidden_state_wins(): void
    {
        $shell = $this->source('resources/views/components/website-render-stability.blade.php');
        $layout = $this->source('resources/views/layouts/admin.blade.php');
        $style = $this->source('resources/views/components/global-ui-consistency.blade.php');
        $this->assertStringContainsString('--tn-sidebar-width: 16rem;', $shell);
        $this->assertStringNotContainsString('--tn-sidebar-width: 18rem;', $shell);
        $this->assertStringNotContainsString('tn-sidebar-compact', $layout);
        $this->assertStringContainsString('[hidden]:not([hidden="until-found"])', $style);
        $this->assertStringContainsString('[x-cloak] { display: none !important; }', $style);
    }

    public function test_dashboard_updates_have_lifecycle_guards(): void
    {
        $welcome = $this->source('resources/views/components/dashboard/welcome-banner.blade.php');
        $news = $this->source('resources/views/components/dashboard/dao-news-carousel.blade.php');
        $this->assertStringContainsString('document.hidden || request', $welcome);
        $this->assertStringContainsString('image.decode()', $welcome);
        $this->assertStringContainsString('request?.abort()', $welcome);
        foreach ([$welcome, $news] as $view) {
            $this->assertStringContainsString("document.addEventListener('livewire:navigating', dispose", $view);
            $this->assertStringContainsString("document.removeEventListener('visibilitychange'", $view);
        }
        $this->assertStringContainsString('releaseDetachedImagePreviews', $this->source('resources/js/app.js'));
    }
}
