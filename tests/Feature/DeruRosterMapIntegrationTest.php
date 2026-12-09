<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Employee;
use App\Services\OfficialRosterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class DeruRosterMapIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_deru_roster_is_role_scoped_and_duty_is_shared_across_clients(): void
    {
        $this->withoutVite();
        $deru = User::factory()->create(['role'=>'deru','is_active'=>true,'status'=>true]);
        $peer = User::factory()->create(['role'=>'deru','is_active'=>true,'status'=>true]);
        $official = User::factory()->create(['role'=>'official','is_active'=>true,'status'=>true]);
        $inactive = User::factory()->create(['role'=>'deru','is_active'=>false,'status'=>false]);
        $this->actingAs($deru)->get(route('deru.roster.index'))->assertOk()->assertSee('DERU Roster');
        $this->getJson(route('official.roster.index'))->assertForbidden();
        $this->patch(route('deru.roster.duty'), ['on_duty'=>true,'user_id'=>$peer->id])->assertRedirect();
        $this->assertDatabaseHas('official_work_duty',['user_id'=>$deru->id,'on_duty'=>true]);
        $this->assertDatabaseMissing('official_work_duty',['user_id'=>$peer->id]);
        $this->assertDatabaseHas('employees',['user_id'=>$deru->id,'employee_type'=>'personnel','is_active'=>true]);
        $this->assertTrue(OfficialRosterService::assignableResponders(true)->where('user_id',$deru->id)->exists());
        $this->assertFalse(OfficialRosterService::assignableResponders()->where('user_id',$deru->id)->exists());
        $this->assertSame(1, OfficialRosterService::onDutyCount(true));
        $this->assertSame(0, OfficialRosterService::onDutyCount());
        $this->get(route('deru.map.index'))->assertOk();
        Sanctum::actingAs($deru, ['mobile']);
        $response = $this->getJson('/api/v1/official-roster')->assertOk()->assertJsonPath('data.mine.on_duty',true);
        $ids = collect($response->json('data.officials'))->pluck('id')->all();
        $this->assertContains($deru->id,$ids);
        $this->assertContains($peer->id,$ids);
        $this->assertNotContains($official->id,$ids);
        $this->assertNotContains($inactive->id,$ids);
        $this->getJson('/api/v1/official-roster/'.$official->id.'/photo')->assertNotFound();
        $this->getJson('/api/v1/barangay-map')->assertOk();
        $this->patchJson('/api/v1/official-roster/duty',['on_duty'=>false])->assertOk();
        $this->assertDatabaseHas('official_work_duty',['user_id'=>$deru->id,'on_duty'=>false]);
        Sanctum::actingAs($official, ['mobile']);
        $ids = collect($this->getJson('/api/v1/official-roster')->assertOk()->json('data.officials'))->pluck('id')->all();
        $this->assertContains($official->id,$ids);
        $this->assertNotContains($deru->id,$ids);
    }
}
