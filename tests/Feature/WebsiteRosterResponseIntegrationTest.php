<?php

namespace Tests\Feature;

use App\Services\OfficialRosterService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class WebsiteRosterResponseIntegrationTest extends TestCase
{
    public function test_roster_activity_tracks_actual_response_records_and_duty(): void
    {
        config(['database.default'=>'roster_isolated','database.connections.roster_isolated'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true]]);
        DB::purge('roster_isolated');
        Schema::clearResolvedInstance('db.schema');
        Schema::create('official_work_duty', fn(Blueprint $t) => [$t->unsignedBigInteger('user_id'),$t->boolean('on_duty')]);
        Schema::create('employees', fn(Blueprint $t) => [$t->id(),$t->unsignedBigInteger('user_id')]);
        Schema::create('statuses', fn(Blueprint $t) => [$t->id(),$t->string('status_name')]);
        Schema::create('incidents', fn(Blueprint $t) => [$t->id(),$t->unsignedBigInteger('assigned_to'),$t->unsignedBigInteger('status_id')]);
        Schema::create('mobile_emergency_alerts', fn(Blueprint $t) => [$t->id(),$t->unsignedBigInteger('acknowledged_by'),$t->string('status')]);
        DB::table('official_work_duty')->insert(['user_id'=>42,'on_duty'=>true]);
        DB::table('employees')->insert(['id'=>7,'user_id'=>42]);
        DB::table('statuses')->insert([['id'=>1,'status_name'=>'Pending'],['id'=>2,'status_name'=>'Resolved']]);
        DB::table('incidents')->insert([['id'=>10,'assigned_to'=>7,'status_id'=>1],['id'=>11,'assigned_to'=>7,'status_id'=>2]]);
        DB::table('mobile_emergency_alerts')->insert([['id'=>20,'acknowledged_by'=>42,'status'=>'acknowledged'],['id'=>21,'acknowledged_by'=>42,'status'=>'resolved']]);
        $service = app(OfficialRosterService::class);
        $this->assertTrue((bool) $service->dutyMap([42])->get(42));
        $activity = $service->activity([42]);
        $this->assertSame(1,(int) $activity['incidents']->get(42)->total);
        $this->assertSame(10,(int) $activity['incidents']->get(42)->latest_id);
        $this->assertSame(1,(int) $activity['sos']->get(42)->total);
        $this->assertSame(20,(int) $activity['sos']->get(42)->latest_id);
        DB::table('incidents')->where('id',10)->update(['status_id'=>2]);
        DB::table('mobile_emergency_alerts')->where('id',20)->update(['status'=>'resolved']);
        $activity = $service->activity([42]);
        $this->assertFalse($activity['incidents']->has(42));
        $this->assertFalse($activity['sos']->has(42));
    }

    public function test_roster_routes_and_outside_dismiss_contract(): void
    {
        $this->assertFalse(Route::has('admin.roster.index'));
        $this->assertTrue(Route::has('official.roster.index'));
        $this->assertFalse(Route::has('admin.roster.duty'));
        $this->assertFalse(Route::has('official.alerts.index'));
        $layout = file_get_contents(resource_path('views/layouts/admin.blade.php'));
        $this->assertStringContainsString("@include('components.global-ui-consistency')", $layout);
        $this->assertStringContainsString("@include('components.website-outside-dismiss')", $layout);
        $script = file_get_contents(resource_path('views/components/website-outside-dismiss.blade.php'));
        $this->assertStringContainsString('target === down', $script);
        $this->assertStringContainsString('closeAnnouncementModal', $script);
        $this->assertStringNotContainsString('form.reset(', $script);
    }
}
