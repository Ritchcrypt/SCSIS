<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class LiveWebsiteReportsTest extends TestCase
{
    use RefreshDatabase;

    private function incident(string $name, string $priority, string $status, $date): Incident
    {
        $category = IncidentCategory::query()->firstOrCreate(['category_name'=>'Live reports test'],['is_active'=>true]);
        $state = Status::query()->firstOrCreate(['status_name'=>$status],['is_active'=>true,'description'=>$status,'sort_order'=>1]);
        return Incident::query()->create(['category_id'=>$category->id,'status_id'=>$state->id,'title'=>$name,'incident_title'=>$name,'incident_description'=>'Test description','priority'=>$priority,'incident_datetime'=>$date,'reported_at'=>$date]);
    }

    public function test_combined_category_filters_do_not_duplicate_records_and_respect_dates(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true]);
        $critical = $this->incident('Critical current','critical','Reported',now());
        $active = $this->incident('Active current','high','Reported',now());
        $resolved = $this->incident('Resolved current','critical','Resolved',now());
        $old = $this->incident('Historical critical','critical','Reported',now()->subDays(20));
        $response = $this->actingAs($admin)->get(route('admin.reports.index',['period'=>'today','categories'=>['active','critical']]))->assertOk();
        $this->assertEqualsCanonicalizing(['incident:'.$critical->id,'incident:'.$active->id],$response->viewData('records')->pluck('record_key')->all());
        $response = $this->get(route('admin.reports.index',['period'=>'custom','date_from'=>now()->subDays(21)->toDateString(),'date_to'=>now()->subDays(19)->toDateString(),'categories'=>['critical']]))->assertOk();
        $this->assertSame(['incident:'.$old->id],$response->viewData('records')->pluck('record_key')->all());
        $this->get(route('admin.reports.index',['period'=>'today','categories'=>['resolved']]))->assertViewHas('records',fn($rows)=>$rows->pluck('record_key')->all()===['incident:'.$resolved->id]);
    }

    public function test_deleted_records_disappear_and_stale_selected_ids_cannot_be_exported(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true]);
        $record = $this->incident('Delete me','critical','Reported',now());
        $url = route('admin.reports.live.pdf',['period'=>'today','categories'=>['incidents']]);
        $this->actingAs($admin)->get(route('admin.reports.index',['period'=>'today','q'=>'Delete me']))->assertOk()->assertSee('Delete me');
        DB::table('incidents')->where('id',$record->id)->delete();
        $this->get(route('admin.reports.index',['period'=>'today','q'=>'Delete me']))->assertViewHas('records',fn($rows)=>$rows->isEmpty());
        $this->postJson($url,['mode'=>'download_selected','selected'=>['incident:'.$record->id]])->assertUnprocessable()->assertJsonValidationErrors('selected');
        $this->postJson($url,['mode'=>'preview_all'])->assertUnprocessable();
        $official=User::factory()->create(['role'=>'official','is_active'=>true]);
        $this->actingAs($official)->postJson($url,['mode'=>'download_all'])->assertForbidden();
    }

    public function test_current_duty_count_excludes_retired_and_off_duty_accounts_and_is_not_historical(): void
    {
        $this->withoutVite();
        $admin=User::factory()->create(['role'=>'admin','is_active'=>true,'name'=>'Report generator']);
        $official=User::factory()->create(['role'=>'official','is_active'=>true]);
        $off=User::factory()->create(['role'=>'official','is_active'=>true]);
        $legacy=User::factory()->create(['role'=>'tanod','is_active'=>true]);
        foreach([[$official,true],[$off,false],[$legacy,true]] as [$person,$duty]) DB::table('official_work_duty')->insert(['user_id'=>$person->id,'on_duty'=>$duty,'created_at'=>now(),'updated_at'=>now()]);
        $params=['period'=>'today','categories'=>['duty']];
        $this->actingAs($admin)->get(route('admin.reports.index',$params))->assertOk()->assertViewHas('generatedBy','Report generator')->assertViewHas('records',fn($rows)=>$rows->pluck('record_key')->all()===['duty:'.$official->id]);
        $preview=$this->post(route('admin.reports.live.pdf',$params),['preview_record'=>'duty:'.$official->id])->assertOk()->assertHeader('Content-Type','application/pdf');
         $this->assertStringStartsWith('%PDF-', $preview->getContent());
        $this->assertStringContainsString('%%EOF', substr($preview->getContent(), -2048));
        $this->assertStringContainsString('inline',$preview->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store',$preview->headers->get('Cache-Control'));
        $download=$this->post(route('admin.reports.live.pdf',$params),['mode'=>'download_all'])->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->assertStringStartsWith('%PDF-', $download->getContent());
        $this->assertStringContainsString('attachment',$download->headers->get('Content-Disposition'));
        $this->get(route('admin.reports.index',['period'=>'custom','date_from'=>now()->subDays(2)->toDateString(),'date_to'=>now()->subDay()->toDateString(),'categories'=>['duty']]))->assertViewHas('records',fn($rows)=>$rows->isEmpty())->assertViewHas('dutyAvailable',false);
    }
    public function test_official_can_generate_the_same_live_reports_and_resident_cannot(): void
    {
        $this->withoutVite();
        $official = User::factory()->create(['role'=>'official','is_active'=>true,'name'=>'Official Report Author']);
        $record = $this->incident('Single report PDF','high','Reported',now());
        $filters = ['period'=>'today','categories'=>['incidents']];
        $index = route('official.reports.index',$filters);
        $export = route('official.reports.live.pdf',$filters);
        $this->actingAs($official)->get($index)->assertOk()->assertViewHas('generatedBy','Official Report Author')
            ->assertSee('Single report PDF')->assertDontSee('Officials On Duty shows the current roster, not historical attendance.');
        $pdf = $this->post($export,['preview_record'=>'incident:'.$record->id])->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertStringContainsString('%%EOF', substr($pdf->getContent(), -2048));
        $this->assertStringContainsString('inline', $pdf->headers->get('Content-Disposition'));
        $pdf = $this->post($export,['mode'=>'download_selected','selected'=>['incident:'.$record->id]])->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->assertStringContainsString('attachment', $pdf->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $resident = User::factory()->create(['role'=>'resident','is_active'=>true]);
        $this->actingAs($resident)->get($index)->assertForbidden();
        $this->postJson($export,['mode'=>'preview_all'])->assertForbidden();
    }

    public function test_two_export_actions_use_checked_records_or_all_matches_and_reject_stale_selection(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true]);
        $a = $this->incident('First unified action record', 'high', 'Reported', now());
        $b = $this->incident('Second unified action record', 'high', 'Reported', now());
        $filters = ['period'=>'today','categories'=>['incidents']];
        $url = route('admin.reports.live.pdf', $filters);
        $this->actingAs($admin);
        $page = $this->get(route('admin.reports.index', $filters))->assertOk()->assertViewHas('records', fn($rows)=>$rows->count()===2);
        $html = $page->getContent();
        $this->assertSame(1, substr_count($html, 'name="mode" value="preview"'));
        $this->assertSame(1, substr_count($html, 'name="mode" value="download"'));
        $this->assertStringNotContainsString('name="preview_record"', $html);
        $this->assertStringNotContainsString('name="download_record"', $html);

        $preview = $this->post($url, ['mode'=>'preview','selected'=>['incident:'.$a->id]])->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->assertStringContainsString('inline', $preview->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $preview->getContent());
        $download = $this->post($url, ['mode'=>'download'])->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->assertStringContainsString('attachment', $download->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $download->getContent());
        DB::table('incidents')->where('id',$b->id)->delete();
        $this->postJson($url, ['mode'=>'download','selected'=>['incident:'.$b->id]])->assertUnprocessable()->assertJsonValidationErrors('selected');
        $this->postJson(route('admin.reports.live.pdf', ['period'=>"week' OR 1=1 --"]), ['mode'=>'download'])->assertUnprocessable()->assertJsonValidationErrors('period');
    }

}
