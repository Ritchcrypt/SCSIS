<?php

namespace Tests\Unit;

use App\Services\FirebasePushService;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class NotificationAndroidPresentationTest extends TestCase
{
    public function test_all_existing_flutter_code_red_events_use_exact_critical_channel(): void
    {
        foreach ([
            'announcement',
            'calamity',
            'mobile_emergency',
            'emergency',
            'incident',
            'incident_reported',
            'incident_message',
            'assigned_incident',
            'incident_assigned',
            'new_assigned_incident',
            'dispatch',
            'escalation',
        ] as $type) {
            self::assertSame(
                ['channel_id' => 'tabangnow_notifications_v4', 'sound' => 'tabangnow_notification_v4'],
                $this->presentation($type, 'low'),
                "Expected Code Red for {$type}"
            );
        }
    }

    public function test_non_code_red_types_never_trigger_code_red_by_critical_field_alone(): void
    {
        foreach ([
            'resident_complaint', 'future_emergency', 'staff_chat',
            'incident_status_update', 'incident_update', 'mobile_emergency_acknowledged',
        ] as $type) {
            self::assertSame(
                ['channel_id' => 'tabangnow_moderate_v2', 'sound' => 'tabangnow_moderate_v1'],
                $this->presentation($type, 'critical'),
                "Non-Code-Red event {$type} must not ring Code Red"
            );
        }
    }

    public function test_status_and_silent_types_override_stale_red_tier(): void
    {
        foreach (['status_update', 'resolved', 'mobile_emergency_resolved'] as $type) {
            self::assertSame(['channel_id' => 'tabangnow_low_v2', 'sound' => 'tabangnow_low_v1'], $this->presentation($type, 'critical'));
        }
        foreach (['system', 'case_created', 'mobile_emergency_received'] as $type) {
            self::assertSame(['channel_id' => 'tabangnow_silent_v1'], $this->presentation($type, 'critical'));
        }
        self::assertSame(['channel_id' => 'tabangnow_silent_v1'], $this->presentation('incident_reported', 'silent'));
    }

    public function test_existing_moderate_low_and_silent_channels_are_preserved(): void
    {
        self::assertSame(
            ['channel_id' => 'tabangnow_moderate_v2', 'sound' => 'tabangnow_moderate_v1'],
            $this->presentation('resident_complaint', 'moderate')
        );
        self::assertSame(
            ['channel_id' => 'tabangnow_low_v2', 'sound' => 'tabangnow_low_v1'],
            $this->presentation('account_activated', 'low')
        );
        self::assertSame(
            ['channel_id' => 'tabangnow_silent_v1'],
            $this->presentation('system', 'silent')
        );
    }

    public function test_moderate_transport_priority_uses_existing_v2_channel(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2).'/app/Services/FirebasePushService.php');

        self::assertIsString($source);
        self::assertStringContainsString("'tabangnow_moderate_v2' => 'moderate'", $source);
        self::assertStringNotContainsString("'tabangnow_moderate_v1' => 'moderate'", $source);
    }

    private function presentation(string $type, string $tier): array
    {
        $method = new ReflectionMethod(FirebasePushService::class, 'androidPresentation');
        $method->setAccessible(true);

        return $method->invoke(new FirebasePushService(), $type, $tier);
    }
}
