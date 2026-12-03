<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class WebsiteIncidentPersistenceContractTest extends TestCase
{
    public function test_website_controller_keeps_no_op_and_stale_guards_before_writes(): void
    {
        $source = file_get_contents(dirname(__DIR__,2).'/app/Http/Controllers/IncidentController.php');
        $update = substr($source, strpos($source,'public function updateStatus('), strpos($source,'public function escalate(')-strpos($source,'public function updateStatus('));
        $this->assertStringContainsString('if (! $stateChanged', $update);
        $this->assertLessThan(strpos($update,'$lockedIncident->update('), strpos($update,'WebsiteIncidentActionState::assertCurrent'));
        $this->assertStringContainsString('if ($severityChanged)', $update);
        $this->assertStringContainsString('No changes needed.', $update);
        $escalate = substr($source,strpos($source,'public function escalate('));
        $this->assertLessThan(strpos($escalate,'IncidentEscalation::create('),strpos($escalate,'WebsiteIncidentActionState::assertCurrent'));
        $this->assertStringContainsString('This escalation is already recorded.', $escalate);
    }
}
