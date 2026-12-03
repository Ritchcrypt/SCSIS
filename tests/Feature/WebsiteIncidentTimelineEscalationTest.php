<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\Status;
use App\Models\User;
use App\Support\WebsiteEscalationAgencies;
use App\Support\WebsiteIncidentActionState;
use Database\Seeders\FoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class WebsiteIncidentTimelineEscalationTest extends TestCase
{
    use RefreshDatabase;

    public function test_escalation_uses_dedicated_action_and_resident_history_is_owned(): void
    {
        $this->seed(FoundationSeeder::class);
        $resident = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $other = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $official = User::factory()->create(['role'=>'official','is_active'=>true,'status'=>true]);
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $this->actingAs($resident)->post(route('resident.incidents.store'), [
            'incident_description'=>'Timeline ownership fixture.',
            'category_id'=>IncidentCategory::active()->orderBy('id')->value('id'),
            'barangay_id'=>DB::table('barangays')->orderBy('id')->value('id'),
            'location_address'=>'Dao test location','latitude'=>11.3889,'longitude'=>122.6850,
        ])->assertSessionHasNoErrors();
        $incident = Incident::where('incident_description','Timeline ownership fixture.')->firstOrFail();
        $escalated = Status::where('status_name','Escalated')->firstOrFail();
        $this->actingAs($official);
        $update = route('official.incidents.update-status',$incident);
        $this->patch($update,['status_id'=>$escalated->id])->assertSessionHasErrors('status_id');
        $this->assertNotSame((int)$escalated->id,(int)$incident->fresh()->status_id);
        $reason = WebsiteEscalationAgencies::agencyReasonValues()['BFP'];
        $payload = ['agencies'=>['BFP'],'reason'=>$reason,'tn_incident_revision'=>WebsiteIncidentActionState::revision($incident->fresh())];
        $escalate = route('official.incidents.escalate',$incident);
        $this->post($escalate,$payload)->assertSessionHasNoErrors();
        $this->assertSame(1,$incident->escalations()->count());
        $revision = WebsiteIncidentActionState::revision($incident->fresh());
        $before = $incident->fresh();
        $this->patch($update,['status_id'=>'keep','priority'=>'high','tn_incident_revision'=>$revision])->assertSessionHasErrors('priority');
        $this->assertSame($before->priority,$incident->fresh()->priority);
        $this->assertTrue((bool) $incident->fresh()->severity_needs_assessment);
        $this->patch($update,['status_id'=>'keep','tn_incident_revision'=>$revision])->assertSessionHasNoErrors();
        $this->assertSame((int)$escalated->id,(int)$incident->fresh()->status_id);
        $this->actingAs($admin)->patch(route('admin.incidents.update-status',$incident),[
            'status_id'=>'keep','priority'=>'high','tn_incident_revision'=>WebsiteIncidentActionState::revision($incident->fresh()),
        ])->assertSessionHasNoErrors();
        $this->assertSame('High',$incident->fresh()->severity_label);
        $this->assertSame((int)$admin->id,(int)$incident->fresh()->severity_assessed_by);
        $this->assertSame((int)$escalated->id,(int)$incident->fresh()->status_id);
        $this->assertStringContainsString('Assessed severity: High',(string) $incident->statusHistory()->orderByDesc('id')->firstOrFail()->remarks);
        $this->actingAs($official);
        $payload['tn_incident_revision']=WebsiteIncidentActionState::revision($incident->fresh());
        $this->post($escalate,$payload)->assertSessionHasNoErrors();
        $this->assertSame(1,$incident->escalations()->count());
        $this->actingAs($resident)->get(route('resident.incidents.show',$incident))->assertOk()->assertSee('Status History')->assertSee('Assessed severity')->assertSee('Assessed severity: High')->assertDontSee('[Website response snapshot]');
        $this->actingAs($other)->get(route('resident.incidents.show',$incident))->assertForbidden();
    }

    public function test_snapshot_display_keeps_actual_response_data_and_original_remark(): void
    {
        $stored = "Original remark\n\n[Website response snapshot]\nResponse official: Unassigned\nAssessed severity: High";
        $this->assertSame("Original remark\n\nResponse official: Unassigned\nAssessed severity: High", WebsiteIncidentActionState::displayRemarks($stored));
        $this->assertTrue(WebsiteIncidentActionState::sameRemark('Original remark',$stored));
    }
}
