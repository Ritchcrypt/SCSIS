<?php

namespace Tests\Feature\Api;

use App\Models\MobileEmergencyAlert;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\FirebasePushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use ReflectionMethod;
use Tests\TestCase;

class MobileDecemberNotificationAudioTest extends TestCase
{
    use RefreshDatabase;

    public function test_sender_is_silent_and_recipient_still_rings(): void
    {
        $actor = User::factory()->create(['role'=>'admin', 'is_active'=>true, 'status'=>true]);
        $recipient = User::factory()->create(['role'=>'official', 'is_active'=>true, 'status'=>true]);
        $service = app(FirebasePushService::class);
        $self = new UserNotification();
        $self->forceFill(['user_id'=>$actor->id,'web_audio_actor_id'=>$actor->id,'type'=>'incident_message']);
        $other = new UserNotification();
        $other->forceFill(['user_id'=>$recipient->id,'web_audio_actor_id'=>$actor->id,'type'=>'incident_message']);
        $this->assertSame('silent', $service->resolveDeliveryTier($self));
        $this->assertSame('critical', $service->resolveDeliveryTier($other));
        $self->forceFill(['type'=>'mobile_emergency_received','web_audio_actor_id'=>null]);
        $this->assertSame('silent', $service->resolveDeliveryTier($self));
        $presentation = new ReflectionMethod(FirebasePushService::class, 'deliveryPresentation');
        $this->assertSame(['channel_id'=>'tabangnow_silent_v1'], $presentation->invoke($service, 'incident_message', 'silent'));
        $this->assertSame('tabangnow_notifications_v4', $presentation->invoke($service, 'incident_message', 'critical')['channel_id']);
    }

    public function test_own_sos_lifecycle_notifications_open_detail_without_exposing_other_records(): void
    {
        $resident = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $other = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $alert = MobileEmergencyAlert::query()->create([
            'alert_code'=>'SOS-NOTIFICATION-TEST', 'installation_id'=>'notification-test-device',
            'request_id'=>'notification-test-request', 'user_id'=>$resident->id,
            'status'=>'active', 'emergency_details'=>'Emergency', 'contact_number'=>'09170000001',
            'latitude'=>11.39,'longitude'=>122.68,'location_source'=>'current','source'=>'mobile','triggered_at'=>now(),
        ]);
        $make = static fn ($user, $type) => UserNotification::query()->create([
            'user_id'=>$user->id,'type'=>$type,'source_id'=>$alert->id,
            'title'=>'SOS','message'=>'Test status','is_read'=>false,
        ]);
        Sanctum::actingAs($resident, ['mobile']);
        foreach (['mobile_emergency_received','mobile_emergency_acknowledged','mobile_emergency_resolved'] as $type) {
            $notification = $make($resident, $type);
            $this->postJson("/api/v1/notifications/{$notification->id}/open")
                ->assertOk()->assertJsonPath('data.target.module','distressSignal')
                ->assertJsonPath('data.target.source_id',$alert->id);
            $this->assertTrue((bool) $notification->fresh()->is_read);
        }
        $foreign = $make($other, 'mobile_emergency_acknowledged');
        $this->postJson("/api/v1/notifications/{$foreign->id}/open")->assertForbidden();
        Sanctum::actingAs($other, ['mobile']);
        $this->postJson("/api/v1/notifications/{$foreign->id}/open")
            ->assertOk()->assertJsonPath('data.target.module','dashboard')
            ->assertJsonPath('data.target.source_id',null);
    }

    public function test_mobile_audio_poll_exposes_only_fresh_owned_audible_events_and_preserves_event_keys(): void
    {
        $recipient = User::factory()->create(['role'=>'official','is_active'=>true,'status'=>true]);
        $actor = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $make = static function ($owner, $type, $audioActor, $age = 0, $read = false) {
            $n = UserNotification::query()->create([
                'user_id'=>$owner->id,'type'=>$type,'title'=>'Test','message'=>'Test message','is_read'=>false,
            ]);
            \Illuminate\Support\Facades\DB::table('notifications')->where('id', $n->id)->update([
                'web_audio_actor_id'=>$audioActor->id,'web_audio_event_at'=>now()->subMinutes($age), 'is_read'=>$read,
            ]);
            return $n->fresh();
        };
        $message = $make($recipient, 'incident_message', $actor);
        $chat = $make($recipient, 'staff_chat', $actor);
        $make($recipient, 'incident_message', $recipient);
        $make($recipient, 'mobile_emergency_received', $actor);
        $make($recipient, 'incident_message', $actor, 10);
        $read = $make($recipient, 'incident_message', $actor, 0, true);
        $make($actor, 'incident_message', $recipient);
        Sanctum::actingAs($recipient, ['mobile']);
        $this->getJson('/api/v1/notifications/pulse')->assertOk()->assertJsonMissingPath('data.mobile_audio_events');
        $response = $this->getJson('/api/v1/notifications/pulse?audio=1')->assertOk();
        $events = collect($response->json('data.mobile_audio_events'))->keyBy('notification_id');
        $this->assertCount(2, $events);
        $this->assertSame($message->web_audio_event, $events[$message->id]['audio_event']);
        $this->assertSame('critical', $events[$message->id]['alert_tier']);
        $this->assertSame($chat->web_audio_event, $events[$chat->id]['audio_event']);
        $this->assertSame('low', $events[$chat->id]['alert_tier']);
        $this->assertGreaterThan(0, $response->json('data.audio_server_time_ms'));
        $legacy = collect($this->getJson('/api/v1/notifications')->assertOk()->json('data.notifications'));
        $this->assertFalse($legacy->contains('id', $read->id));
        $history = collect($this->getJson('/api/v1/notifications?history=1')->assertOk()->json('data.notifications'));
        $this->assertTrue($history->contains(fn ($item) => $item['id'] === $read->id && $item['is_read'] === true));
        $this->assertTrue($history->contains(fn ($item) => $item['id'] === $chat->id && $item['is_read'] === false));
    }

}
