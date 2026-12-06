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

class MobileDecemberDashboardSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_sos_columns_search_before_pagination_with_owner_and_status_scope(): void
    {
        $admin=User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $one=User::factory()->create(['name'=>'Ana Sample','role'=>'resident','is_active'=>true,'status'=>true]);
        $two=User::factory()->create(['name'=>'Fire Sample','role'=>'resident','is_active'=>true,'status'=>true]);
        $a=MobileEmergencyAlert::withoutEvents(fn()=>MobileEmergencyAlert::query()->create([
            'alert_code'=>'SOS-SEARCH-A','user_id'=>$one->id,'installation_id'=>'search-a','request_id'=>'search-a',
            'status'=>'acknowledged','emergency_details'=>'Fire rescue 50%','contact_number'=>'09171112222','source'=>'mobile',
            'triggered_at'=>'2026-12-05 16:55:00','acknowledged_at'=>'2026-12-05 17:00:00',
        ]));
        $b=MobileEmergencyAlert::withoutEvents(fn()=>MobileEmergencyAlert::query()->create([
            'alert_code'=>'SOS-SEARCH-B','user_id'=>$two->id,'installation_id'=>'search-b','request_id'=>'search-b',
            'status'=>'resolved','emergency_details'=>'Other rescue','contact_number'=>'09173334444','source'=>'mobile',
            'triggered_at'=>'2026-12-05 15:00:00',
        ]));
        Sanctum::actingAs($admin,['mobile']);
        foreach(['name'=>'Ana','emergency'=>'Fire','number'=>'0917111','status'=>'acknowledged','triggered'=>'Dec 05, 2026 04:55 PM'] as $field=>$q) {
            $this->getJson('/api/v1/emergency-alerts?'.http_build_query(['page'=>1,'search_field'=>$field,'q'=>$q]))->assertOk()->assertJsonPath('meta.total',1)->assertJsonPath('data.0.id',$a->id);
        }
        $this->getJson('/api/v1/emergency-alerts?page=1&search_field=all&q=Fire')->assertOk()->assertJsonPath('meta.total',2);
        $this->getJson('/api/v1/emergency-alerts?page=1&search_field=emergency&q=%25')->assertOk()->assertJsonPath('meta.total',1)->assertJsonPath('data.0.id',$a->id);
        $this->getJson('/api/v1/emergency-alerts?page=1&search_field=all&q=Fire&status=resolved')->assertOk()->assertJsonPath('meta.total',1)->assertJsonPath('data.0.id',$b->id);
        $this->getJson('/api/v1/emergency-alerts?page=1&search_field=invalid&q=Fire')->assertUnprocessable();
        Sanctum::actingAs($one,['mobile']);
        $this->getJson('/api/v1/emergency-alerts/mine?page=1&search_field=all&q=Fire')->assertOk()->assertJsonPath('meta.total',1)->assertJsonPath('data.0.id',$a->id);
        $this->getJson('/api/v1/emergency-alerts/mine?page=1&search_field=number&q=0917333')->assertOk()->assertJsonPath('meta.total',0);
    }

    public function test_resident_website_search_matches_only_own_records(): void
    {
        $this->withoutVite();
        $one=User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $two=User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        foreach ([$one,$two] as $index=>$user) MobileEmergencyAlert::withoutEvents(fn()=>MobileEmergencyAlert::query()->create([
            'alert_code'=>'SOS-WEB-SEARCH-'.$index, 'user_id'=>$user->id, 'installation_id'=>'web-search-'.$index,
            'request_id'=>'web-search-'.$index, 'status'=>'active','emergency_details'=>'Shared search term',
            'contact_number'=>$index===0 ? '09171112222' : '09173334444','source'=>'mobile','triggered_at'=>now(),
        ]));
        $this->actingAs($one)->get(route('resident.mobile-sos.index',['search_field'=>'emergency','q'=>'Shared search term']))
            ->assertOk()->assertViewHas('alerts',fn($page)=>$page->total()===1 && (int)$page->items()[0]->user_id===(int)$one->id);
        $this->get(route('resident.mobile-sos.index',['search_field'=>'number','q'=>'09173334444']))
            ->assertOk()->assertViewHas('alerts',fn($page)=>$page->total()===0);
    }

    public function test_live_reports_search_and_pdf_use_same_website_dataset_and_filters(): void
    {
        $this->withoutVite();
        $admin=User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $resident=User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $cat=IncidentCategory::query()->firstOrCreate(['category_name'=>'Search category'],['is_active'=>true]);
        $status=Status::query()->firstOrCreate(['status_name'=>'Reported'],['is_active'=>true,'description'=>'Reported','sort_order'=>1]);
        $make=fn($title,$priority)=>Incident::query()->create(['category_id'=>$cat->id,'status_id'=>$status->id,'title'=>$title,'incident_title'=>$title,'incident_description'=>'Search details','priority'=>$priority,'incident_datetime'=>now(),'reported_at'=>now()]);
        $a=$make('Unique search target','critical'); $b=$make('Unrelated report','high');
        $a->forceFill(['map_location_name'=>'Unique test barangay location'])->save();
        $params=['period'=>'today','categories'=>['incidents'],'search_field'=>'details','q'=>'Unique search target'];
        $web=$this->actingAs($admin)->get(route('admin.reports.index',$params))->assertOk();
        $this->assertSame(['incident:'.$a->id],$web->viewData('records')->pluck('record_key')->all());
        $this->assertSame('details',$web->viewData('navigation')['search_field']);
        Sanctum::actingAs($admin,['mobile']);
        $url='/api/v1/reports/live?'.http_build_query($params);
        $this->getJson($url)->assertOk()->assertJsonCount(1,'data.records')->assertJsonPath('data.records.0.record_key','incident:'.$a->id);
        $this->getJson('/api/v1/reports/live?period=today&search_field=severity&q=critical')->assertOk()->assertJsonCount(1,'data.records')->assertJsonPath('data.records.0.record_key','incident:'.$a->id);
        $this->getJson('/api/v1/reports/live?period=today&search_field=status&q=Unique%20search%20target')->assertOk()->assertJsonCount(0,'data.records');
        foreach (['category'=>'Incident','status'=>'Reported','datetime'=>now()->format('Y-m-d')] as $field=>$term) {
            $this->getJson('/api/v1/reports/live?'.http_build_query(['period'=>'today','categories'=>['incidents'],'search_field'=>$field,'q'=>$term]))->assertOk()->assertJsonCount(2,'data.records');
        }
        $this->getJson('/api/v1/reports/live?period=today&search_field=location&q=Unique%20test%20barangay%20location')->assertOk()->assertJsonCount(1,'data.records')->assertJsonPath('data.records.0.record_key','incident:'.$a->id);
        $pdf='/api/v1/reports/live/pdf?'.http_build_query($params);
        $this->postJson($pdf,['mode'=>'download_selected','selected'=>['incident:'.$b->id]])->assertUnprocessable();
        $this->postJson($pdf,['mode'=>'preview_all'])->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->getJson('/api/v1/reports/live?search_field=invalid')->assertUnprocessable();
        Sanctum::actingAs($resident,['mobile']);
        $this->getJson($url)->assertForbidden();
        $this->postJson($pdf,['mode'=>'download_all'])->assertForbidden();
    }
}
