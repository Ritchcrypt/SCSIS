<?php

namespace Tests\Feature\Api;

use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\MobileEmergencyAlert;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class MobileDecemberReportConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_sos_name_location_trigger_and_severity_match_live_report_and_export(): void
    {
        $this->withoutVite();
        $admin=User::factory()->create(['role'=>'admin','is_active'=>true]);
        $this->travelTo(now()->setTime(12, 0));
        $resident=User::factory()->create(['role'=>'resident','is_active'=>true,'name'=>'Actual Reporter']);
        $alert=MobileEmergencyAlert::withoutEvents(fn()=>MobileEmergencyAlert::query()->create([
            'alert_code'=>'SOS-20261205-000011','user_id'=>$resident->id,'reporter_name'=>'Stale Alias','source'=>'mobile',
            'installation_id'=>'report-consistency','request_id'=>'report-consistency','status'=>'acknowledged',
            'triggered_at'=>now()->addMinute(),'acknowledged_at'=>now(),'created_at'=>now()->subMinutes(5),
            'latitude'=>11.4,'longitude'=>122.7,'emergency_details'=>'Fire rescue',
        ]));
        $alert->forceFill(['created_at'=>now()->subMinutes(5),'reported_location_address'=>'Confirmed Test Barangay, Dao'])->saveQuietly();
        $params=['period'=>'today','categories'=>['distress'],'search_field'=>'name','q'=>'Actual Reporter'];
        $web=$this->actingAs($admin)->get(route('admin.reports.index',$params))->assertOk()->assertSee('Actual Reporter')->assertSee('Confirmed Test Barangay, Dao')->assertDontSee('SOS-20261205-000011')->assertDontSee('<th>Severity</th>',false);
        $row=$web->viewData('records')->sole();
        $html=view('reports.live-pdf', array_merge($web->original->getData(), ['exportScope'=>'All matching records']))->render();
        $this->assertStringNotContainsString('<td>Severity</td>', $html);
        $this->assertStringNotContainsString('SOS-20261205-000011', $html);
        $this->assertStringContainsString('Confirmed Test Barangay, Dao', $html);
        $this->assertSame('Actual Reporter',$row['name']);
        $this->assertNull($row['severity']);
        $this->assertFalse($row['has_severity']);
        $this->assertSame('Confirmed Test Barangay, Dao',$row['display_location']);
        $this->assertSame($alert->fresh()->website_reported_at->format('M d, Y h:i A'),$row['datetime']);
        Sanctum::actingAs($admin,['mobile']);
        $this->getJson('/api/v1/reports/live?'.http_build_query($params))->assertOk()->assertJsonPath('data.records.0.name','Actual Reporter')->assertJsonPath('data.records.0.severity',null)->assertJsonPath('data.records.0.display_location','Confirmed Test Barangay, Dao');
        foreach (['location'=>'Confirmed Test Barangay','status'=>'Acknowledged','category'=>'SOS','datetime'=>$row['datetime']] as $field=>$term) {
            $this->getJson('/api/v1/reports/live?'.http_build_query(['period'=>'today','categories'=>['distress'],'search_field'=>$field,'q'=>$term]))->assertOk()->assertJsonCount(1,'data.records');
        }
        $this->getJson('/api/v1/reports/live?period=today&categories%5B%5D=distress&search_field=severity&q=Critical')->assertOk()->assertJsonCount(0,'data.records');
        $this->postJson('/api/v1/reports/live/pdf?'.http_build_query($params),['mode'=>'preview_all'])->assertOk()->assertHeader('Content-Type','application/pdf');
    }

    public function test_incident_report_uses_plain_title_without_generic_category_or_reference(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true]);
        $category = IncidentCategory::query()->firstOrCreate(['category_name'=>'Other'], ['is_active'=>true]);
        $status = Status::query()->firstOrCreate(['status_name'=>'Reported'], ['is_active'=>true,'description'=>'Reported','sort_order'=>1]);
        $incident = Incident::query()->create([
            'category_id'=>$category->id,'status_id'=>$status->id,'title'=>'Medical Emergency',
            'incident_title'=>'Medical Emergency','incident_description'=>'Patient requires assistance',
            'priority'=>'high','incident_datetime'=>now(),'reported_at'=>now(), 'reporter_id'=>$admin->id,
        ]);
        $key = 'incident:'.$incident->id;
        $reference = $incident->fresh()->incident_code;
        $params = ['period'=>'today','categories'=>['incidents'],'search_field'=>'name','q'=>'Medical Emergency'];
        $web = $this->actingAs($admin)->get(route('admin.reports.index', $params))->assertOk()
            ->assertSee('<td><strong>Medical Emergency</strong></td>', false)->assertDontSee($reference)
            ->assertDontSee('<div class="lr-muted">Other</div>', false);
        $row = $web->viewData('records')->sole();
        $this->assertSame($key, $row['record_key']);
        $this->assertSame('Medical Emergency', $row['record_label']);
        $this->assertSame('Medical Emergency', $row['title']);
        $this->assertSame('', $row['type']);
        $this->assertSame('', $row['preview_category']);
        $this->assertSame($reference, $row['preview_reference']);
        $html = view('reports.live-pdf', array_merge($web->original->getData(), ['exportScope'=>'All matching records']))->render();
        $this->assertStringContainsString('Medical Emergency', $html);
        $this->assertStringNotContainsString($reference, $html);
        $this->assertStringNotContainsString('<td>Other</td>', $html);
        Sanctum::actingAs($admin, ['mobile']);
        $this->getJson('/api/v1/reports/live?'.http_build_query($params))->assertOk()
            ->assertJsonCount(1, 'data.records')->assertJsonPath('data.records.0.record_label', 'Medical Emergency')
            ->assertJsonPath('data.records.0.type', '')->assertJsonPath('data.records.0.preview_category', '')
            ->assertJsonPath('data.records.0.record_key', $key);
        $this->postJson('/api/v1/reports/live/pdf?'.http_build_query($params), ['mode'=>'preview_selected','selected'=>[$key]])
            ->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->assertSame($reference, $incident->fresh()->incident_code);
    }

    public function test_other_incident_type_is_blank_without_changing_stored_record(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true]);
        $category = IncidentCategory::query()->firstOrCreate(['category_name'=>'Other'], ['is_active'=>true]);
        $status = Status::query()->firstOrCreate(['status_name'=>'Reported'], ['is_active'=>true,'description'=>'Reported','sort_order'=>1]);
        $incident = Incident::query()->create([
            'category_id'=>$category->id,'status_id'=>$status->id,'title'=>'Other',
            'incident_title'=>'Other','incident_description'=>'Recorded incident',
            'priority'=>'high','incident_datetime'=>now(),'reported_at'=>now(),'reporter_id'=>$admin->id,
        ]);
        $params = ['period'=>'today','categories'=>['incidents']];
        $web = $this->actingAs($admin)->get(route('admin.reports.index', $params))->assertOk()
            ->assertSee('<td><strong></strong></td>', false)->assertDontSee('<strong>Other</strong>', false)
            ->assertDontSee('<div class="lr-muted">Other</div>', false)
            ->assertSee('>Preview</button>', false)->assertSee('>Download</button>', false);
        $row = $web->viewData('records')->sole();
        $this->assertSame('', $row['record_label']);
        $this->assertSame('', $row['title']);
        $this->assertSame('', $row['type']);
        $this->assertSame('', $row['preview_category']);
        $this->assertSame('Other', $incident->fresh()->incident_title);
        $html = view('reports.live-pdf', array_merge($web->original->getData(), ['exportScope'=>'All matching records']))->render();
        $this->assertStringNotContainsString('Other', $html);
        $this->assertStringNotContainsString('Untitled Incident', $html);
        Sanctum::actingAs($admin, ['mobile']);
        $this->getJson('/api/v1/reports/live?'.http_build_query($params))->assertOk()
            ->assertJsonCount(1, 'data.records')->assertJsonPath('data.records.0.record_label', '')
            ->assertJsonPath('data.records.0.type', '')->assertJsonPath('data.records.0.incident_title', '')
            ->assertJsonPath('data.records.0.record_key', 'incident:'.$incident->id);
        $this->postJson('/api/v1/reports/live/pdf?'.http_build_query($params), ['mode'=>'download_all'])
            ->assertOk()->assertHeader('Content-Type','application/pdf');
    }

    public function test_closed_is_a_resolved_alias_and_dashboard_counts_only_active_critical(): void
    {
        $this->withoutVite();
        $admin=User::factory()->create(['role'=>'admin','is_active'=>true]);
        $category=IncidentCategory::query()->firstOrCreate(['category_name'=>'Status parity'],['is_active'=>true]);
        $states=[]; $incidents=[];
        foreach (['Reported','Resolved','Closed','Cancelled'] as $label) {
            $states[$label]=Status::query()->firstOrCreate(['status_name'=>$label],['is_active'=>true,'description'=>$label,'sort_order'=>1]);
            $incidents[$label]=Incident::query()->create(['category_id'=>$category->id,'status_id'=>$states[$label]->id,'title'=>$label.' critical','incident_title'=>$label.' critical','incident_description'=>'Status parity','priority'=>'critical','incident_datetime'=>now(),'reported_at'=>now()]);
        }
        $history=$incidents['Closed']->statusHistory()->create(['status_id'=>$states['Closed']->id,'updated_by'=>$admin->id,'remarks'=>'Historical resolution','status_changed_at'=>now()]);
        $this->assertSame('Resolved',$states['Closed']->fresh()->status_name);
        $this->assertSame('Closed',$states['Closed']->fresh()->getRawOriginal('status_name'));
        $this->assertContains($states['Closed']->id,Status::filterIds($states['Resolved']->id));
        $this->assertNotContains($states['Closed']->id,Status::query()->selectable()->pluck('id')->all());
        $this->assertSame(1,Incident::query()->activeCritical()->count());
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertViewHas('criticalIncidents',1)->assertSee('Active Critical Incidents');
        $this->get(route('admin.reports.index',['period'=>'today','categories'=>['resolved'],'search_field'=>'status','q'=>'Resolved']))->assertOk()->assertViewHas('records',fn($records)=>$records->count()===2 && $records->every(fn($r)=>$r['status']==='Resolved'));
        Sanctum::actingAs($admin,['mobile']);
        $this->getJson(route('api.v1.incidents.show',$incidents['Closed']))->assertOk()->assertJsonPath('data.status','Resolved')->assertJsonPath('data.status_history.0.status','Resolved');
        $this->assertSame((int)$states['Closed']->id,(int)$history->fresh()->status_id);
        $this->getJson(route('api.v1.incidents.index',['status_id'=>$states['Resolved']->id]))->assertOk()->assertJsonPath('pagination.total',2);
        $this->patchJson(route('api.v1.incidents.status.update',$incidents['Reported']),['status_id'=>$states['Closed']->id])->assertUnprocessable()->assertJsonValidationErrors('status_id');
        $this->getJson(route('api.v1.dashboard'))->assertOk()->assertJsonPath('data.summary.critical_incidents',1);
        $official=User::factory()->create(['role'=>'official','is_active'=>true]);
        Sanctum::actingAs($official,['mobile']);
        $this->getJson(route('api.v1.dashboard'))->assertOk()->assertJsonPath('data.summary.critical_incidents',1);
    }
}
