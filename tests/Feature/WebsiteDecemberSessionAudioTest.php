<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class WebsiteDecemberSessionAudioTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_pulse_has_account_identity_and_mobile_sound_tier(): void
    {
        $user = User::factory()->create(['role' => 'official', 'is_active' => true, 'status' => true]);
        $other = User::factory()->create(['role' => 'resident', 'is_active' => true, 'status' => true]);
        $own = UserNotification::query()->create(['user_id' => $user->id, 'type' => 'announcement', 'title' => 'Own', 'message' => 'Test', 'is_read' => false]);
        UserNotification::query()->create(['user_id' => $other->id, 'type' => 'incident', 'title' => 'Other', 'message' => 'Test', 'is_read' => false]);
        $this->actingAs($user)->getJson(route('notifications.pulse'))->assertOk()
            ->assertJsonPath('user_id', $user->id)->assertJsonPath('data.latest_notification_id', $own->id)
            ->assertJsonPath('data.notification.alert_tier', 'critical');
    }

    public function test_no_retired_web_route_is_registered(): void
    {
        foreach (Route::getRoutes() as $route) {
            if (in_array('web', $route->gatherMiddleware(), true)) {
                $this->assertDoesNotMatchRegularExpression('/(^|[.\/])tanods?([.\/]|$)|(^|[.\/])tanod-(alerts|tasks)([.\/]|$)/i', ($route->getName() ?? '').' '.$route->uri());
            }
        }
        $user = User::factory()->create(['role' => 'tanod', 'is_active' => true, 'status' => true]);
        $this->actingAs($user)->getJson(route('dashboard'))->assertForbidden();
        $this->getJson(route('notifications.pulse'))->assertForbidden();
    }
    public function test_sender_receipt_is_silent_and_recipient_uses_existing_tier_even_on_reused_record(): void
    {
        $sender=User::factory()->create(['role'=>'admin','is_active'=>true]);
        $recipient=User::factory()->create(['role'=>'official','is_active'=>true]);
        Route::middleware(['web','auth'])->post('/_test/website-audio-emission', function () use ($sender,$recipient) {
            foreach ([$sender,$recipient] as $person) {
                UserNotification::query()->updateOrCreate(['user_id'=>$person->id,'type'=>'announcement','source_id'=>123],
                    ['title'=>'Notification','message'=>'Test incoming notification','is_read'=>false]);
            }
            return response()->json(['ok'=>true]);
        });
        $this->actingAs($sender)->postJson('/_test/website-audio-emission')->assertOk();
        $sent = $this->getJson(route('notifications.pulse'))->assertOk()->assertJsonPath('data.audio_events.0.tier','silent');
        $senderEvent = $sent->json('data.audio_events.0.event');
        $this->assertNotEmpty($senderEvent);
        $received = $this->actingAs($recipient)->getJson(route('notifications.pulse'))->assertOk()->assertJsonPath('data.audio_events.0.tier','critical');
        $recipientEvent = $received->json('data.audio_events.0.event');
        $this->assertNotSame($senderEvent,$recipientEvent);
        $recipientId = $received->json('data.audio_events.0.id');
        $this->actingAs($sender)->postJson('/_test/website-audio-emission')->assertOk();
        $next = $this->actingAs($recipient)->getJson(route('notifications.pulse'))->assertOk()->assertJsonPath('data.audio_events.0.tier','critical')->assertJsonPath('data.audio_events.0.id',$recipientId);
        $this->assertNotSame($recipientEvent,$next->json('data.audio_events.0.event'));
    }
}
