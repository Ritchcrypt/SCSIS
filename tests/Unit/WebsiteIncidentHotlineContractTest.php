<?php
namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class WebsiteIncidentHotlineContractTest extends TestCase
{
    public function test_website_escalation_and_search_contract(): void
    {
        $root = dirname(__DIR__, 2);
        $controller = file_get_contents($root.'/app/Http/Controllers/IncidentController.php');
        $view = file_get_contents($root.'/resources/views/incidents/show.blade.php');
        $search = file_get_contents($root.'/app/Support/WebsiteIncidentSearch.php');
        $hotline = file_get_contents($root.'/resources/views/components/hotline-call-links.blade.php');
        $this->assertStringContainsString('WebsiteIncidentSearch::addColumns', $controller);
        $this->assertStringContainsString("'agencies.*'", $controller);
        $this->assertStringContainsString('name="agencies[]"', $view);
        $this->assertStringContainsString('tn-incident-group', $view);
        $this->assertStringNotContainsString('Evidence / Attachments', $view);
        $this->assertStringContainsString('CAST(incidents.id AS CHAR)', $search);
        $this->assertStringContainsString('location_address', $search);
        $this->assertStringContainsString('href="tel:', $hotline);
        $this->assertStringContainsString('navigator.clipboard', $hotline);
    }
}
