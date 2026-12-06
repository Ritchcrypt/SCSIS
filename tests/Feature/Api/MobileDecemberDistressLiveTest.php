<?php

namespace Tests\Feature\Api;

use App\Models\MobileEmergencyAlert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileDecemberDistressLiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_linked_report_is_shareable_but_anonymous_report_is_not(): void
    {
        $owner = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $staff = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $device = \App\Models\MobileEmergencyDevice::query()->create([
            'user_id'=>$owner->id,'installation_id'=>'live-test-device','token_hash'=>hash('sha256','test-token'),
            'platform'=>'android','device_name'=>'Test device',
        ]);
        $make = fn ($identified) => MobileEmergencyAlert::query()->create([
            'alert_code'=>'SOS-'.Str::random(18),'request_id'=>(string) Str::uuid(),
            'installation_id'=>'live-test-device','user_id'=>$identified ? $owner->id : null,
            'device_id'=>$identified ? $device->id : null,'source'=>'mobile',
            'status'=>'active','triggered_at'=>now(),'latitude'=>11.4,'longitude'=>122.7,
        ]);
        $linked = $make(true); $anonymous = $make(false);
        $url = fn ($alert) => '/api/v1/emergency-alerts/'.$alert->id.'/live-location';
        $session = (string) Str::uuid();
        Sanctum::actingAs($owner, ['mobile']);
        $this->getJson($url($linked))->assertOk()->assertJsonPath('can_share',true);
        $this->postJson($url($linked).'/reporter',['action'=>'start','session'=>$session])->assertOk();
        $this->postJson($url($anonymous).'/reporter',['action'=>'start','session'=>$session])->assertForbidden();
        Sanctum::actingAs($staff, ['mobile']);
        $this->postJson($url($linked),['action'=>'start','session'=>$session])->assertOk();
        $this->postJson($url($anonymous),['action'=>'start','session'=>$session])->assertForbidden();
    }

    public function test_owner_and_responder_share_independently_and_expire(): void
    {
        $account = fn ($role) => User::factory()->create(['role'=>$role,'is_active'=>true,'status'=>true]);
        $owner = $account('resident'); $other = $account('resident'); $staff = $account('official');
        $alert = MobileEmergencyAlert::query()->create([
            'alert_code'=>'SOS-'.Str::random(18),'request_id'=>(string) Str::uuid(),
            'installation_id'=>'website-user-'.$owner->id,'user_id'=>$owner->id,'source'=>'website',
            'status'=>'active','triggered_at'=>now(),'latitude'=>11.4,'longitude'=>122.7,
        ]);
        $url = '/api/v1/emergency-alerts/'.$alert->id.'/live-location';
        $r = (string) Str::uuid(); $s = (string) Str::uuid();
        $fix = fn ($session) => ['action'=>'position','session'=>$session,'latitude'=>11.41,'longitude'=>122.71,'accuracy'=>15,'captured_at'=>now()->timestamp];
        $this->getJson($url)->assertUnauthorized();
        Sanctum::actingAs($other, ['mobile']);
        $this->getJson($url)->assertForbidden();
        $this->postJson($url.'/reporter',['action'=>'start','session'=>$r])->assertForbidden();
        Sanctum::actingAs($owner, ['mobile']);
        $this->postJson($url,['action'=>'start','session'=>$r])->assertForbidden();
        $this->postJson($url.'/reporter',['action'=>'start','session'=>$r])->assertOk();
        $this->postJson($url.'/reporter',$fix($r))->assertOk();
        Sanctum::actingAs($staff, ['mobile']);
        $this->getJson($url)->assertOk()->assertJsonPath('reporter.id',$owner->id)->assertJsonCount(0,'responders');
        $this->postJson($url,['action'=>'start','session'=>$s])->assertOk();
        $this->postJson($url,$fix($s))->assertOk();
        Sanctum::actingAs($owner, ['mobile']);
        $this->getJson($url)->assertOk()->assertJsonPath('responders.0.id',$staff->id)->assertJsonMissingPath('responders.0.session');
        $this->postJson($url.'/reporter',['action'=>'stop','session'=>$r])->assertOk();
        $this->postJson($url.'/reporter',$fix($r))->assertStatus(409);
        Sanctum::actingAs($staff, ['mobile']);
        $this->getJson($url)->assertOk()->assertJsonPath('reporter',null);
        $this->travel(31)->seconds();
        Sanctum::actingAs($owner, ['mobile']);
        $this->getJson($url)->assertOk()->assertJsonCount(0,'responders');
        $this->travelBack();
        $this->assertEquals(11.4,$alert->fresh()->latitude);
    }
}
