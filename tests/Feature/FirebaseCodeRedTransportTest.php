<?php

namespace Tests\Feature;

use App\Models\MobilePushToken;
use App\Models\UserNotification;
use App\Services\FirebasePushService;
use Illuminate\Support\Facades\Http;
use ReflectionMethod;
use Tests\TestCase;

class FirebaseCodeRedTransportTest extends TestCase
{
    public function test_code_red_events_use_data_only_high_priority_delivery_for_repeating_alarm(): void
    {
        foreach ([
            'announcement', 'calamity', 'mobile_emergency', 'emergency',
            'incident', 'incident_reported', 'incident_message',
            'incident_update', 'incident_updated', 'incident_status_update',
            'assigned_incident', 'incident_assigned', 'new_assigned_incident',
            'dispatch', 'escalation', 'tanod_alert', 'tanod_task',
            'tanod_task_assigned', 'task_assigned', 'tanod_task_update',
            'tanod_task_response', 'task_update',
        ] as $type) {
            // Data-only reaches Flutter's Android background handler; an
            // auto-rendered notification would bypass repeating Code Red.
            $message = $this->sendMessage($type, 'critical');
            self::assertArrayNotHasKey('notification', $message, $type);
            self::assertArrayNotHasKey('notification', $message['android'], $type);
            self::assertSame('high', $message['android']['priority'], $type);
            self::assertSame('900s', $message['android']['ttl'], $type);
            self::assertSame($type, $message['data']['type'], $type);
            self::assertSame('777', $message['data']['notification_id'], $type);
            self::assertSame('Sample Code Red', $message['data']['title'], $type);
            self::assertSame('critical', $message['data']['alert_tier'], $type);
            self::assertSame('0', $message['data']['audio_suppressed'], $type);
        }
    }

    public function test_audible_normal_tiers_use_data_only_for_app_audio_arbitration(): void
    {
        foreach ([
            ['resident_complaint', 'moderate', '3600s'],
            ['account_activated', 'low', '86400s'],
            ['staff_chat', 'low', '86400s'],
        ] as [$type, $tier, $ttl]) {
            $message = $this->sendMessage($type, $tier);
            $this->assertAudibleDataOnly($message, $type, $tier, $ttl);
        }
    }

    public function test_silent_delivery_keeps_android_managed_notification_without_sound(): void
    {
        foreach (['system', 'incident_message', 'mobile_emergency_received'] as $type) {
            $silent = $this->sendMessage($type, 'silent');
            self::assertSame('Sample Code Red', $silent['notification']['title']);
            self::assertSame('Test notification only', $silent['notification']['body']);
            self::assertSame('tabangnow_silent_v1', $silent['android']['notification']['channel_id']);
            self::assertArrayNotHasKey('sound', $silent['android']['notification']);
            self::assertSame('normal', $silent['android']['priority']);
            self::assertSame('86400s', $silent['android']['ttl']);
            self::assertSame($type, $silent['data']['type']);
            self::assertSame('silent', $silent['data']['alert_tier']);
            self::assertSame('1', $silent['data']['audio_suppressed']);
            self::assertSame('777', $silent['data']['notification_id']);
        }
    }

    public function test_legacy_critical_field_does_not_escalate_a_non_red_event(): void
    {
        $message = $this->sendMessage('resident_complaint', 'critical');

        // The moderate TTL and channel classification must be preserved even
        // though the legacy tier travels in the data for Flutter to normalize.
        $this->assertAudibleDataOnly($message, 'resident_complaint', 'critical', '3600s');
        $method = new ReflectionMethod(FirebasePushService::class, 'deliveryPresentation');
        $method->setAccessible(true);
        self::assertSame([
            'channel_id' => 'tabangnow_moderate_v2',
            'sound' => 'tabangnow_moderate_v1',
        ], $method->invoke(new FirebasePushService(), 'resident_complaint', 'critical'));
    }

    private function assertAudibleDataOnly(array $message, string $type, string $tier, string $ttl): void
    {
        self::assertArrayNotHasKey('notification', $message, $type);
        self::assertArrayNotHasKey('notification', $message['android'], $type);
        self::assertSame('high', $message['android']['priority'], $type);
        self::assertSame($ttl, $message['android']['ttl'], $type);
        self::assertSame($type, $message['data']['type'], $type);
        self::assertSame($tier, $message['data']['alert_tier'], $type);
        self::assertSame('0', $message['data']['audio_suppressed'], $type);
        self::assertSame('777', $message['data']['notification_id'], $type);
        self::assertSame('10', $message['data']['source_id'], $type);
        self::assertSame('Sample Code Red', $message['data']['title'], $type);
        self::assertSame('Test notification only', $message['data']['body'], $type);
    }

    private function sendMessage(string $type, string $tier): array
    {
        Http::fake([
            'fcm.googleapis.com/*' => Http::response(['name' => 'projects/example/messages/1'], 200),
        ]);

        $pushToken = new MobilePushToken();
        $pushToken->forceFill(['fcm_token' => 'fake-local-test-token']);

        $notification = new UserNotification();
        $notification->forceFill([
            'id' => 777,
            'type' => $type,
            'source_id' => 10,
            'title' => 'Sample Code Red',
            'message' => 'Test notification only',
        ]);

        $method = new ReflectionMethod(FirebasePushService::class, 'sendToToken');
        $method->setAccessible(true);

        $response = $method->invoke(
            new FirebasePushService(),
            'tabangnow-mobile-2026',
            'test-access-token',
            $pushToken,
            $notification,
            $tier
        );

        self::assertTrue($response->successful());
        $records = Http::recorded();
        self::assertCount(1, $records);
        [$request] = $records->first();
        self::assertSame(
            'https://fcm.googleapis.com/v1/projects/tabangnow-mobile-2026/messages:send',
            $request->url()
        );

        return $request->data()['message'];
    }
}
