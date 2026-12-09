<?php

namespace Tests\Feature;

use App\Models\MobileEmergencyAlert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebsiteDistressLiveResponderTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role): User
    {
        return User::factory()->create(['role'=>$role,'is_active'=>true,'status'=>true]);
    }

    private function alert(User $owner, User $responder, string $status = 'acknowledged'): MobileEmergencyAlert
    {
        return MobileEmergencyAlert::query()->create([
            'alert_code'=>'SOS-'.Str::random(18), 'request_id'=>(string) Str::uuid(),
            'installation_id'=>'website-user-'.$owner->id, 'user_id'=>$owner->id, 'source'=>'website',
            'status'=>$status, 'triggered_at'=>now()->subMinute(), 'latitude'=>11.4, 'longitude'=>122.7,
            'acknowledged_by'=>$status === 'acknowledged' ? $responder->id : null,
            'acknowledged_at'=>$status === 'acknowledged' ? now() : null,
        ]);
    }

    private function location(string $session, array $extra = []): array
    {
        return array_replace(['action'=>'position','session'=>$session,'latitude'=>11.41,'longitude'=>122.71,
            'accuracy'=>25,'captured_at'=>now()->timestamp],$extra);
    }

    public function test_both_roles_can_share_independently_only_with_owner_and_stop(): void
    {
        $owner = $this->account('resident'); $other = $this->account('resident');
        $responder = $this->account('official'); $unassigned = $this->account('admin');
        $alert = $this->alert($owner,$responder); $session = (string) Str::uuid();
        $read = route('emergency-alerts.live-responder.show',$alert);
        $write = route('emergency-alerts.live-responder.update',$alert);
        $this->actingAs($other)->getJson($read)->assertForbidden();
        $deruSession = (string) Str::uuid();
        $this->actingAs($unassigned)->postJson($write,['action'=>'start','session'=>$deruSession])->assertOk();
        $this->postJson($write,$this->location($deruSession,['latitude'=>11.42]))->assertOk();
        $this->getJson($read)->assertOk()->assertJsonCount(0,'responders');
        $this->actingAs($owner)->postJson($write,['action'=>'start','session'=>$session])->assertForbidden();
        $this->actingAs($owner)->getJson($read)->assertOk()->assertJsonPath('state','live')->assertJsonCount(1,'responders');
        $this->actingAs($responder)->postJson($write,['action'=>'start','session'=>$session])->assertOk();
        $this->actingAs($owner)->getJson($read)->assertOk()->assertJsonPath('state','live')->assertJsonCount(1,'responders');
        $this->actingAs($responder)->postJson($write,$this->location($session))->assertOk();
        $this->actingAs($owner)->getJson($read)->assertOk()->assertJsonPath('state','live')->assertJsonCount(2,'responders')->assertJsonFragment(['latitude'=>11.41,'role'=>'Official'])->assertJsonFragment(['latitude'=>11.42,'role'=>'Admin'])->assertJsonMissingPath('responders.0.session');
        $this->actingAs($other)->getJson($read)->assertForbidden();
        $this->actingAs($responder)->postJson($write,['action'=>'stop','session'=>$session])->assertOk();
        $this->actingAs($responder)->postJson($write,$this->location($session))->assertStatus(409);
        $this->actingAs($owner)->getJson($read)->assertOk()->assertJsonPath('state','live')->assertJsonCount(1,'responders')->assertJsonPath('responders.0.role','Admin');
        $this->actingAs($unassigned)->postJson($write,['action'=>'stop','session'=>$deruSession])->assertOk();
        $this->actingAs($owner)->getJson($read)->assertOk()->assertJsonPath('state','not_sharing')->assertJsonCount(0,'responders');
        $this->assertEquals(11.4,$alert->fresh()->latitude);
    }

    public function test_expired_invalid_and_replaced_fixes_never_appear_live(): void
    {
        $owner = $this->account('resident'); $responder = $this->account('admin'); $alert = $this->alert($owner,$responder);
        $write = route('emergency-alerts.live-responder.update',$alert); $read = route('emergency-alerts.live-responder.show',$alert);
        $first = (string) Str::uuid(); $second = (string) Str::uuid();
        $this->actingAs($responder)->postJson($write,['action'=>'start','session'=>$first])->assertOk();
        $this->postJson($write,$this->location($first,['latitude'=>91]))->assertStatus(422);
        $this->postJson($write,$this->location($first,['captured_at'=>now()->subMinute()->timestamp]))->assertStatus(422);
        $this->postJson($write,$this->location($first))->assertOk();
        $this->postJson($write,['action'=>'start','session'=>$second])->assertOk();
        $this->postJson($write,$this->location($first))->assertStatus(409);
        $this->postJson($write,['action'=>'stop','session'=>$first])->assertStatus(409);
        $this->postJson($write,$this->location($second))->assertOk();
        $this->travel(31)->seconds();
        $this->actingAs($owner)->getJson($read)->assertOk()->assertJsonPath('state','stale')->assertJsonCount(0,'responders');
        $this->travel(31)->seconds();
        $this->getJson($read)->assertOk()->assertJsonPath('state','not_sharing');
        $this->travelBack();
    }

    public function test_resolved_report_cannot_publish_or_expose_coordinates(): void
    {
        $owner = $this->account('resident'); $responder = $this->account('official'); $alert = $this->alert($owner,$responder);
        $write = route('emergency-alerts.live-responder.update',$alert); $read = route('emergency-alerts.live-responder.show',$alert);
        $session = (string) Str::uuid();
        $this->actingAs($responder)->postJson($write,['action'=>'start','session'=>$session])->assertOk();
        $this->postJson($write,$this->location($session))->assertOk();
        $this->patch(route('emergency-alerts.resolve',$alert))->assertRedirect();
        $this->postJson($write,$this->location($session))->assertStatus(409);
        $this->actingAs($owner)->getJson($read)->assertOk()->assertJsonPath('state','resolved')->assertJsonCount(0,'responders');
        $this->assertNull(Cache::store('database')->get('sos-live-responder-v2:'.$alert->id));
    }
    public function test_active_report_allows_both_roles_without_changing_acknowledgment(): void
    {
        $owner = $this->account('resident'); $deru = $this->account('admin'); $official = $this->account('official');
        $alert = $this->alert($owner,$deru,'active');
        $write = route('emergency-alerts.live-responder.update',$alert); $read = route('emergency-alerts.live-responder.show',$alert);
        foreach ([$deru,$official] as $staff) {
            $session = (string) Str::uuid();
            $this->actingAs($staff)->postJson($write,['action'=>'start','session'=>$session])->assertOk();
            $this->postJson($write,$this->location($session))->assertOk();
        }
        $this->actingAs($owner)->getJson($read)->assertOk()->assertJsonCount(2,'responders');
        $this->assertSame('active',$alert->fresh()->status);
        $this->assertNull($alert->fresh()->acknowledged_by);
    }
    public function test_expiring_one_responder_does_not_hide_the_other(): void
    {
        $owner = $this->account('resident'); $deru = $this->account('admin'); $official = $this->account('official');
        $alert = $this->alert($owner,$official);
        $write = route('emergency-alerts.live-responder.update',$alert); $read = route('emergency-alerts.live-responder.show',$alert);
        $d = (string) Str::uuid(); $o = (string) Str::uuid();
        $this->actingAs($deru)->postJson($write,['action'=>'start','session'=>$d])->assertOk();
        $this->postJson($write,$this->location($d))->assertOk();
        $this->travel(20)->seconds();
        $this->actingAs($official)->postJson($write,['action'=>'start','session'=>$o])->assertOk();
        $this->postJson($write,$this->location($o))->assertOk();
        $this->travel(12)->seconds();
        $this->actingAs($owner)->getJson($read)->assertOk()->assertJsonCount(1,'responders')->assertJsonPath('responders.0.role','Official');
        $this->actingAs($deru)->getJson($read)->assertOk()->assertJsonPath('own_state','stale')->assertJsonCount(0,'responders');
        $this->actingAs($official)->postJson($write,['action'=>'stop','session'=>$d])->assertStatus(409);
        $this->travelBack();
    }
    public function test_browser_resident_share_is_private_and_visible_to_responders(): void
    {
        $owner = $this->account('resident'); $other = $this->account('resident'); $staff = $this->account('official');
        $alert = $this->alert($owner, $staff); $session = (string) Str::uuid();
        $write = route('emergency-alerts.live-reporter.update', $alert);
        $read = route('emergency-alerts.live-responder.show', $alert);
        $start = ['action'=>'start','session'=>$session];
        $this->actingAs($other)->postJson($write, $start)->assertForbidden();
        $this->actingAs($staff)->postJson($write, $start)->assertForbidden();
        $this->actingAs($owner)->postJson($write, $start)->assertOk();
        $this->postJson($write, $this->location($session))->assertOk();
        $this->actingAs($staff)->getJson($read)->assertOk()->assertJsonPath('reporter.role','Resident')->assertJsonPath('reporter.latitude',11.41);
        $this->actingAs($other)->getJson($read)->assertForbidden();
        $this->actingAs($owner)->postJson($write, ['action'=>'stop','session'=>$session])->assertOk();
        $this->actingAs($staff)->getJson($read)->assertOk()->assertJsonPath('reporter',null);
        $this->assertEquals(11.4, $alert->fresh()->latitude);
    }

    public function test_browser_viewer_has_distinct_write_endpoint_and_reporter_watch_mode(): void
    {
        $owner = $this->account('resident'); $staff = $this->account('official'); $alert = $this->alert($owner, $staff);
        $data = ['viewerId'=>'live-test', 'viewerLatitude'=>11.4, 'viewerLongitude'=>122.7,
            'viewerAccuracy'=>20, 'viewerLiveAlertId'=>$alert->id];
        $resident = view('distress-signal.location-viewer', $data + ['viewerShareReporter'=>true,'viewerWatchResponder'=>true])->render();
        $this->assertStringContainsString('data-share-reporter="true"', $resident);
        $this->assertStringContainsString(route('emergency-alerts.live-reporter.update', $alert), $resident);
        $staffView = view('distress-signal.location-viewer', $data + ['viewerWatchReporter'=>true,'viewerShareResponder'=>true])->render();
        $this->assertStringContainsString('data-watch-reporter="true"', $staffView);
        $this->assertStringContainsString(route('emergency-alerts.live-responder.update', $alert), $staffView);
    }

    public function test_resident_website_list_includes_own_mobile_reports_only(): void
    {
        $owner = $this->account('resident'); $other = $this->account('resident'); $staff = $this->account('official');
        $own = $this->alert($owner, $staff); $own->forceFill(['source'=>'mobile','emergency_details'=>'OWN MOBILE SOS TEST'])->save();
        $foreign = $this->alert($other, $staff); $foreign->forceFill(['source'=>'mobile','emergency_details'=>'FOREIGN MOBILE SOS TEST'])->save();
        $this->actingAs($owner)->get(route('resident.mobile-sos.index'))->assertOk()->assertSee('OWN MOBILE SOS TEST')->assertDontSee('FOREIGN MOBILE SOS TEST');
        $this->get(route('distress-signal.create', ['receipt'=>1, 'receipt_id'=>$foreign->id]))->assertNotFound();
    }
}
