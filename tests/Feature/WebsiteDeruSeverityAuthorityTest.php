<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\Status;
use App\Models\User;
use App\Support\WebsiteIncidentActionState;
use Database\Seeders\FoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class WebsiteDeruSeverityAuthorityTest extends TestCase
{
    use RefreshDatabase;

    public function test_deru_severity_persists_and_official_status_updates_cannot_change_it(): void
    {
        $this->seed(FoundationSeeder::class);
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $official = User::factory()->create(['role'=>'official','is_active'=>true,'status'=>true]);
        $payload = $this->payload('Severity authority website fixture');
        unset($payload['priority']);
        $this->actingAs($official)->post(route('official.incidents.store'), $payload)->assertSessionHasNoErrors();
        $incident = Incident::where('incident_description',$payload['incident_description'])->firstOrFail();
        $this->assertTrue((bool) $incident->severity_needs_assessment);
        $this->actingAs($admin)->patch(route('admin.incidents.update-status',$incident),[
            'status_id'=>$incident->status_id,'priority'=>'critical','assigned_to'=>'keep',
            'tn_incident_revision'=>WebsiteIncidentActionState::revision($incident),
        ])->assertSessionHasNoErrors();
        $incident->refresh();
        $this->assertSame('critical',$incident->priority);
        $this->assertFalse((bool) $incident->severity_needs_assessment);
        $this->assertSame('critical',$incident->map_severity);
        $this->assertSame((int) $admin->id,(int) $incident->severity_assessed_by);
        $this->assertSame('Critical',$incident->severity_label);
        $this->get(route('admin.incidents.show',$incident))->assertOk()->assertSee('value="critical" selected',false);
        $next = Status::active()->where('id','!=',$incident->status_id)->where('status_name','!=','Escalated')->firstOrFail();
        $update = ['status_id'=>$next->id,'assigned_to'=>'keep','tn_incident_revision'=>WebsiteIncidentActionState::revision($incident)];
        $this->actingAs($official)->patch(route('official.incidents.update-status',$incident),$update+['priority'=>'low'])->assertSessionHasErrors('priority');
        $this->patch(route('official.incidents.update-status',$incident),$update)->assertSessionHasNoErrors();
        $incident->refresh();
        $this->assertSame('Critical',$incident->severity_label);
        $this->assertSame((int) $next->id,(int) $incident->status_id);
        $this->assertSame((int) $admin->id,(int) $incident->severity_assessed_by);
        $this->get(route('official.incidents.show',$incident))->assertOk()->assertDontSee('name="priority"',false);
        $this->post(route('official.incidents.store'),$payload+['priority'=>'critical'])->assertSessionHasErrors('priority');
    }

    public function test_mobile_reported_priority_cannot_become_a_non_deru_assessment(): void
    {
        $this->seed(FoundationSeeder::class);
        $resident = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        Sanctum::actingAs($resident,['mobile']);
        $payload = $this->payload('Severity authority mobile fixture');
        $this->postJson(route('api.v1.incidents.store'),$payload)->assertCreated();
        $incident = Incident::where('incident_description',$payload['incident_description'])->firstOrFail();
        $this->assertTrue((bool) $incident->severity_needs_assessment);
        $this->assertNull($incident->severity_assessed_by);
        $this->assertSame('Pending Assessment',$incident->severity_label);
        $this->assertSame('unassessed',$incident->map_severity_value);
    }

    private function payload(string $description): array
    {
        return ['incident_title'=>$description,'incident_description'=>$description,
            'category_id'=>IncidentCategory::active()->orderBy('id')->value('id'),
            'barangay_id'=>DB::table('barangays')->orderBy('id')->value('id'),
            'priority'=>'critical','location_address'=>'Dao, Capiz test location',
            'latitude'=>11.3889,'longitude'=>122.6850];
    }
}
