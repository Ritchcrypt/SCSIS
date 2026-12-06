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

    public function test_persisted_announcement_and_incident_use_code_red_independent_of_severity(): void
    {
        $this->seed(\Database\Seeders\FoundationSeeder::class);
        $actor = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $recipient = User::factory()->create(['role'=>'official','is_active'=>true,'status'=>true]);
        $service = app(FirebasePushService::class);
        foreach (['normal'=>'critical', 'important'=>'critical', 'emergency'=>'critical'] as $priority => $expected) {
            $announcement = \App\Models\Announcement::query()->create([
                'title'=>'Audio test', 'content'=>'Audio test', 'category'=>'general', 'priority'=>$priority,
                'audience'=>'everyone', 'is_active'=>true, 'activate_calamity_mode'=>false, 'posted_by'=>$actor->id, 'published_at'=>now(),
            ]);
            $notification = UserNotification::query()->create([
                'user_id'=>$recipient->id,'type'=>'announcement','source_id'=>$announcement->id,
                'title'=>'Announcement','message'=>'Audio test','is_read'=>false,
            ]);
            $this->assertSame($expected, $service->resolveDeliveryTier($notification));
            $web = collect(\App\Services\WebsiteAudioDelivery::recent($recipient->id))->keyBy('event');
            $this->assertSame($expected, $web[$notification->web_audio_event]['tier']);
            $phone = collect(app(\App\Services\NotificationBellService::class)->mobileAudioEvents($recipient, true))->keyBy('audio_event');
            $this->assertSame($expected, $phone[$notification->web_audio_event]['alert_tier']);
            $this->assertSame('2', $phone[$notification->web_audio_event]['audio_policy']);
        }
        $category = \App\Models\IncidentCategory::query()->firstOrFail();
        $status = \App\Models\Status::query()->firstOrFail();
        foreach (['low'=>'critical','moderate'=>'critical','critical'=>'critical'] as $priority => $expected) {
            $incident = \App\Models\Incident::query()->create([
                'category_id'=>$category->id,'status_id'=>$status->id,'title'=>'Audio test', 'incident_title'=>'Audio test',
                'description'=>'Audio test','priority'=>$priority,'severity_needs_assessment'=>false,'reporter_id'=>$recipient->id,
            ]);
            $notification = new UserNotification();
            $notification->forceFill(['type'=>'incident_message','source_id'=>$incident->id,'user_id'=>$recipient->id,'web_audio_actor_id'=>$actor->id]);
            $this->assertSame($expected,$service->resolveDeliveryTier($notification));
            $incident->update(['severity_needs_assessment'=>true]);
            $this->assertSame('critical', $service->resolveDeliveryTier($notification));
            $notification->type = 'incident_status_update';
            $this->assertSame('moderate', $service->resolveDeliveryTier($notification));
        }
    }

    public function test_reused_notification_row_preserves_two_mobile_event_keys(): void
    {
        $recipient = User::factory()->create(['role'=>'official','is_active'=>true,'status'=>true]);
        $notification = UserNotification::query()->create([
            'user_id'=>$recipient->id,'type'=>'announcement','source_id'=>123456,
            'title'=>'First','message'=>'First event','is_read'=>false,
        ]);
        $first = $notification->web_audio_event;
        $notification->update(['type'=>'incident_status_update','title'=>'Second','message'=>'Second event']);
        $second = $notification->web_audio_event;
        $this->assertNotSame($first,$second);
        $events = collect(app(\App\Services\NotificationBellService::class)->mobileAudioEvents($recipient, true))->keyBy('audio_event');
        $this->assertTrue($events->has($first));
        $this->assertTrue($events->has($second));
        $this->assertSame('1', $events[$first]['audio_retained']);
        $this->assertSame('critical', $events[$first]['alert_tier']);
        $this->assertArrayNotHasKey('audio_retained', $events[$second]);
        $this->assertSame('moderate', $events[$second]['alert_tier']);
    }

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
        $this->assertSame('moderate', $events[$chat->id]['alert_tier']);
        $this->assertGreaterThan(0, $response->json('data.audio_server_time_ms'));
        // A website read must not erase a new ordinary phone delivery. Legacy clients retain the unread contract.
        $readChat = $make($recipient, 'staff_chat', $actor, 0, true);
        $independent = collect($this->getJson('/api/v1/notifications/pulse?audio=1&independent_read=1')
            ->assertOk()->json('data.mobile_audio_events'))->keyBy('notification_id');
        $this->assertCount(3, $independent);
        $this->assertSame($read->web_audio_event, $independent[$read->id]['audio_event']);
        $this->assertFalse($independent->has($readChat->id));
        $this->assertTrue($independent->has($message->id));
        $this->assertTrue($independent->has($chat->id));
        $legacy = collect($this->getJson('/api/v1/notifications')->assertOk()->json('data.notifications'));
        $this->assertFalse($legacy->contains('id', $read->id));
        $history = collect($this->getJson('/api/v1/notifications?history=1')->assertOk()->json('data.notifications'));
        $this->assertTrue($history->contains(fn ($item) => $item['id'] === $read->id && $item['is_read'] === true));
        $this->assertTrue($history->contains(fn ($item) => $item['id'] === $chat->id && $item['is_read'] === false));
    }


    public function test_deferred_recipient_audio_survives_remote_read_but_not_replacement_or_sender_receipt(): void
    {
        $actor = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $recipient = User::factory()->create(['role'=>'official','is_active'=>true,'status'=>true]);
        $notification = new UserNotification();
        $notification->forceFill(['user_id'=>$recipient->id,'type'=>'incident_message','web_audio_actor_id'=>$actor->id,'web_audio_event'=>'same-event','is_read'=>true]);
        $this->assertTrue(\App\Observers\UserNotificationPushObserver::shouldDeliver($notification, 'same-event'));
        $this->assertFalse(\App\Observers\UserNotificationPushObserver::shouldDeliver($notification, 'replaced-event'));
        $notification->type = 'staff_chat';
        $this->assertFalse(\App\Observers\UserNotificationPushObserver::shouldDeliver($notification, 'same-event'));
        $notification->type = 'incident_message';
        $notification->web_audio_actor_id = $recipient->id;
        $this->assertFalse(\App\Observers\UserNotificationPushObserver::shouldDeliver($notification, 'same-event'));
    }

}
