<?php

namespace Tests\Feature;

use App\Models\MobileEmergencyAlert;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class WebsiteDistressNotificationTargetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reporter_lifecycle_notifications_open_exact_owned_receipt(): void
    {
        $owner = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $other = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        foreach (['website','mobile'] as $source) {
            $alert = MobileEmergencyAlert::query()->create([
                'user_id'=>$owner->id, 'source'=>$source, 'status'=>'active', 'alert_code'=>'SOS-P39-'.$source,
                'installation_id'=>$source === 'website' ? 'website-user-'.$owner->id : 'mobile-p39',
                'request_id'=>'p39-'.$source, 'triggered_at'=>now(), 'emergency_details'=>'Test distress signal',
            ]);
            $url = route('distress-signal.create', ['receipt'=>1,'receipt_id'=>$alert->id]);
            foreach (['received','acknowledged','resolved'] as $event) {
                $notification = UserNotification::query()->updateOrCreate(['user_id'=>$owner->id,'source_id'=>$alert->id,'type'=>'mobile_emergency_'.$event], ['title'=>'Test','message'=>'Updated','is_read'=>false]);
                $this->actingAs($owner)->post(route('notifications.open',$notification))->assertRedirect($url);
                $this->assertTrue($notification->fresh()->is_read);
                $this->getJson(route('notifications.pulse', ['bell'=>1]))->assertOk()->assertJsonPath('user_id', $owner->id)->assertJsonStructure(['bell_html']);
                $this->get($url)->assertOk()->assertSee('SOS-'.$alert->id);
                $this->actingAs($other)->post(route('notifications.open',$notification))->assertForbidden();
                $this->get($url)->assertNotFound();
            }
        }
    }

    public function test_web_distress_filters_all_pages_and_preserves_resident_scope(): void
    {
        $owner = User::factory()->create(['name'=>'Maria Filter', 'role'=>'resident','is_active'=>true,'status'=>true]);
        $other = User::factory()->create(['name'=>'Other Filter', 'role'=>'resident','is_active'=>true,'status'=>true]);
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        foreach ([[$owner,'resolved','OWNER RESOLVED'], [$owner,'acknowledged','OWNER OPEN'], [$other,'active','OTHER PRIVATE']] as $i => [$user,$status,$details]) {
            MobileEmergencyAlert::query()->create([
                'user_id'=>$user->id, 'source'=>'website', 'status'=>$status, 'alert_code'=>'SOS-P43-'.$i,
                'installation_id'=>'website-user-'.$user->id, 'request_id'=>'p43-filter-'.$i,
                'triggered_at'=>now(), 'emergency_details'=>$details,
            ]);
        }
        $this->actingAs($owner)->get(route('resident.mobile-sos.index',['q'=>'maria','status'=>'active']))
            ->assertOk()->assertSee('OWNER OPEN')->assertDontSee('OWNER RESOLVED')->assertDontSee('OTHER PRIVATE');
        $this->get(route('resident.mobile-sos.index',['q'=>'Other']))->assertOk()->assertSee('No matching distress signals.');
        $this->actingAs($admin)->get(route('admin.mobile-sos.index',['q'=>'Maria','status'=>'resolved']))
            ->assertOk()->assertSee('OWNER RESOLVED')->assertDontSee('OWNER OPEN')->assertDontSee('OTHER PRIVATE')->assertDontSee('Delete All');
    }

    public function test_website_audio_silences_own_receipt_but_delivers_responder_updates(): void
    {
        $resident = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $this->actingAs($resident)->post(route('distress-signal.store'), ['emergency_type'=>'medical','emergency_details'=>'Patch 43 test'])->assertSessionHas('success');
        $alert = MobileEmergencyAlert::query()->where('user_id',$resident->id)->sole();
        $receipt = UserNotification::query()->where('user_id',$resident->id)->where('type','mobile_emergency_received')->where('source_id',$alert->id)->sole();
        $this->getJson(route('notifications.pulse'))->assertOk()->assertJsonCount(0,'data.audio_delivery_events')
            ->assertJsonPath('data.audio_events.0.tier','silent');
        // A stale queue item left by an older release must also remain silent.
        \Illuminate\Support\Facades\DB::table('website_audio_deliveries')->insertOrIgnore([
            'user_id'=>$resident->id,'event'=>(string) \Illuminate\Support\Str::uuid(),'tier'=>'low','channel'=>'ordinary',
            'issued_at_ms'=>now()->getTimestampMs(),'subject_id'=>$receipt->id,
        ]);
        $this->getJson(route('notifications.pulse'))->assertOk()->assertJsonCount(0,'data.audio_delivery_events');
        $this->actingAs($admin)->getJson(route('notifications.pulse'))->assertOk()->assertJsonCount(1,'data.audio_delivery_events');
        $this->patch(route('emergency-alerts.acknowledge',$alert))->assertRedirect();
        $this->patch(route('emergency-alerts.resolve',$alert))->assertRedirect();
        $this->actingAs($resident)->getJson(route('notifications.pulse'))->assertOk()->assertJsonCount(2,'data.audio_delivery_events');
        $this->assertDatabaseHas('notifications',['id'=>$receipt->id,'user_id'=>$resident->id]);
    }
}
