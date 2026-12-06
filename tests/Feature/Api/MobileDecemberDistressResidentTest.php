<?php

namespace Tests\Feature\Api;

use App\Models\MobileEmergencyAlert;
use App\Models\User;
use App\Support\WebsiteEmergencyTypes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileDecemberDistressResidentTest extends TestCase
{
    use RefreshDatabase;

    public function test_resident_history_is_owner_scoped_and_read_only(): void
    {
        $a = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $b = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $make = fn ($user) => MobileEmergencyAlert::withoutEvents(fn () => MobileEmergencyAlert::query()->create([
            'alert_code'=>'SOS-OWNER-'.$user->id, 'user_id'=>$user->id,
            'installation_id'=>'owner-'.$user->id, 'request_id'=>'owner-'.$user->id,
            'status'=>'active','emergency_details'=>'Test emergency','contact_number'=>'09171234567',
            'latitude'=>11.39,'longitude'=>122.68,'location_source'=>'current','source'=>'mobile','triggered_at'=>now(),
        ]));
        $own = $make($a); $other = $make($b);
        $this->getJson('/api/v1/emergency-alerts/mine')->assertUnauthorized();
        Sanctum::actingAs($a, ['mobile']);
        $this->getJson('/api/v1/emergency-alerts/mine?page=1')->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.id',$own->id);
        $this->getJson('/api/v1/emergency-alerts/mine/'.$own->id)->assertOk()->assertJsonPath('data.id',$own->id);
        $this->getJson('/api/v1/emergency-alerts/mine/'.$other->id)->assertNotFound();
        $this->getJson('/api/v1/emergency-alerts/'.$own->id)->assertForbidden();
        $this->patchJson('/api/v1/emergency-alerts/'.$own->id.'/resolve')->assertForbidden();
        $this->deleteJson('/api/v1/emergency-alerts/'.$own->id)->assertForbidden();
        $this->assertSame('active', $own->fresh()->status);
    }

    public function test_only_deru_can_manage_shared_emergency_types(): void
    {
        $body = ['type_action'=>'add','type_label'=>'Water rescue'];
        $url = '/api/v1/emergency/types/manage';
        $this->postJson($url,$body)->assertUnauthorized();
        foreach (['resident','official'] as $role) {
            Sanctum::actingAs(User::factory()->create(['role'=>$role,'is_active'=>true,'status'=>true]), ['mobile']);
            $this->postJson($url,$body)->assertForbidden();
        }
        Sanctum::actingAs(User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]), ['mobile']);
        $this->postJson($url,$body)->assertOk();
        $key = array_search('Water rescue', WebsiteEmergencyTypes::options(), true);
        $this->assertIsString($key);
        $this->getJson('/api/v1/emergency/types')->assertOk()->assertJsonPath('data.'.$key,'Water rescue');
        $this->postJson($url,['type_action'=>'remove','type_key'=>$key])->assertOk()->assertJsonMissingPath('data.'.$key);
        $this->assertArrayNotHasKey($key, WebsiteEmergencyTypes::options());
    }
}
