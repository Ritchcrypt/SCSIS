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
use Tests\TestCase;

final class WebsiteIncidentRepeatSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_saved_update_and_escalation_do_not_create_duplicate_history(): void
    {
        $this->seed(FoundationSeeder::class);
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $this->actingAs($admin)->post(route('admin.incidents.store'), [
            'incident_description'=>'Repeat submission regression fixture.',
            'category_id'=>IncidentCategory::active()->orderBy('id')->value('id'),
            'barangay_id'=>DB::table('barangays')->orderBy('id')->value('id'),
            'priority'=>'low','location_address'=>'Dao, Capiz test location',
            'latitude'=>11.3889,'longitude'=>122.6850,
        ])->assertSessionHasNoErrors();
        $incident = Incident::where('incident_description','Repeat submission regression fixture.')->firstOrFail();
        $history = $incident->statusHistory()->count();
        $oldRevision = WebsiteIncidentActionState::revision($incident);
        $url = route('admin.incidents.update-status',$incident);
        $same = ['status_id'=>$incident->status_id,'priority'=>'low','assigned_to'=>'keep','tn_incident_revision'=>$oldRevision];
        $this->patch($url,$same)->assertSessionHasNoErrors();
        $this->assertSame($history,$incident->statusHistory()->count());
        $next = Status::active()->where('id','!=',$incident->status_id)->where('status_name','!=','Escalated')->firstOrFail();
        $change = array_replace($same,['status_id'=>$next->id,'priority'=>'high']);
        $this->patch($url,$change)->assertSessionHasNoErrors();
        $this->assertSame($history+1,$incident->statusHistory()->count());
        $this->assertSame('high',$incident->fresh()->priority);
        $this->patch($url,$change)->assertSessionHasNoErrors();
        $this->assertSame($history+1,$incident->statusHistory()->count());
        $this->patch($url,$same)->assertSessionHasErrors('tn_incident_revision');
        $this->assertSame((int)$next->id,(int)$incident->fresh()->status_id);
        $incident->refresh();
        $escalation = ['agencies'=>['PNP','BFP'],'reason'=>'Additional response resources: Test fixture.', 'tn_incident_revision'=>WebsiteIncidentActionState::revision($incident)];
        $escalateUrl = route('admin.incidents.escalate',$incident);
        $this->post($escalateUrl,$escalation)->assertSessionHasNoErrors();
        $this->assertSame(2,$incident->escalations()->count());
        $this->post($escalateUrl,array_replace($escalation,['agencies'=>['BFP','PNP']]))->assertSessionHasNoErrors();
        $this->assertSame(2,$incident->escalations()->count());
        $this->assertSame($history+2,$incident->statusHistory()->count());
    }
}
