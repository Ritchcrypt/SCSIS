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

final class WebsiteOfficialIncidentAgencyPresetTest extends TestCase
{
    use RefreshDatabase;

    public function test_official_can_save_update_and_manage_agency_preset_without_changing_old_records(): void
    {
        $this->seed(FoundationSeeder::class);
        $official = User::factory()->create(['role'=>'official','is_active'=>true,'status'=>true]);
        $this->actingAs($official)->post(route('official.incidents.store'), [
            'incident_description'=>'Official agency preset regression fixture.',
            'category_id'=>IncidentCategory::active()->orderBy('id')->value('id'),
            'barangay_id'=>DB::table('barangays')->orderBy('id')->value('id'),
            'location_address'=>'Dao, Capiz test location',
            'latitude'=>11.3889,'longitude'=>122.6850,
        ])->assertSessionHasNoErrors();
        $incident = Incident::where('incident_description','Official agency preset regression fixture.')->firstOrFail();
        $next = Status::active()->where('id','!=',$incident->status_id)->where('status_name','!=','Escalated')->firstOrFail();
        $payload = ['status_id'=>$next->id,'assigned_to'=>'keep','tn_incident_revision'=>WebsiteIncidentActionState::revision($incident)];
        $this->patch(route('official.incidents.update-status',$incident),$payload)->assertSessionHasNoErrors();
        $latest = $incident->statusHistory()->orderByDesc('id')->firstOrFail();
        $this->assertStringContainsString('Assessed severity: Pending Assessment', $latest->remarks);
        $this->assertStringContainsString('Response official:', $latest->remarks);
        $count = $incident->statusHistory()->count();
        $this->patch(route('official.incidents.update-status',$incident),$payload)->assertSessionHasNoErrors();
        $this->assertSame($count,$incident->statusHistory()->count());
        $directory = route('official.incidents.agencies.update',$incident);
        $this->post($directory,['agency_action'=>'add','agency_name'=>'Test Rescue','reason_title'=>'Rescue support','reason_description'=>'Additional rescue personnel needed.'])->assertSessionHasNoErrors();
        $this->assertSame('Additional rescue personnel needed.',WebsiteEscalationAgencies::reasonOptions()['Test Rescue — Rescue support']);
        $incident->refresh();
        $reason = 'Test Rescue — Rescue support: Additional rescue personnel needed.';
        $this->post(route('official.incidents.escalate',$incident),['agencies'=>['Test Rescue'],'reason'=>$reason,'tn_incident_revision'=>WebsiteIncidentActionState::revision($incident)])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('incident_escalations',['incident_id'=>$incident->id,'agency'=>'Test Rescue','reason'=>$reason]);
        $this->post($directory,['agency_action'=>'remove','agency_name'=>'Test Rescue'])->assertSessionHasNoErrors();
        $this->assertArrayNotHasKey('Test Rescue — Rescue support',WebsiteEscalationAgencies::reasonOptions());
        $this->assertDatabaseHas('incident_escalations',['incident_id'=>$incident->id,'agency'=>'Test Rescue','reason'=>$reason]);
    }
}
