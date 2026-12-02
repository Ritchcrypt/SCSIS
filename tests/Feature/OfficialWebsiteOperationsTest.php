<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\OfficialWorkService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class OfficialWebsiteOperationsTest extends TestCase
{
    private User $official;
    private User $peer;
    private User $other;
    private User $legacy;
    private User $admin;
    private User $resident;

    protected function setUp(): void
    {
        parent::setUp();
        // Isolated SQLite connection: never migrate or refresh the real application database.
        config(['database.default' => 'official_website_test', 'database.connections.official_website_test' => [
            'driver' => 'sqlite', 'url' => null, 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ], 'session.driver' => 'array', 'cache.default' => 'array', 'mail.default' => 'array', 'services.firebase.push_enabled' => false]);
        DB::purge('official_website_test');
        Schema::clearResolvedInstance('db.schema');
        Schema::create('barangays', function (Blueprint $t): void { $t->id(); $t->string('barangay_name'); });
        Schema::create('users', function (Blueprint $t): void {
            $t->id(); $t->string('name'); $t->string('email')->unique(); $t->string('password'); $t->string('role');
            $t->boolean('is_active')->default(true); $t->boolean('status')->default(true); $t->unsignedBigInteger('barangay_id')->nullable(); $t->rememberToken(); $t->timestamps();
        });
        Schema::create('employees', function (Blueprint $t): void { $t->id(); $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('barangay_id')->nullable(); });
        Schema::create('notifications', function (Blueprint $t): void {
            $t->id(); $t->unsignedBigInteger('user_id'); $t->string('type'); $t->string('title'); $t->text('message'); $t->unsignedBigInteger('source_id')->nullable();
            $t->boolean('is_read')->default(false); $t->timestamp('read_at')->nullable(); $t->unsignedBigInteger('acknowledged_by')->nullable(); $t->timestamp('acknowledged_at')->nullable(); $t->timestamps();
        });
        (require database_path('migrations/2026_12_02_120000_create_official_website_operations_tables.php'))->up();
        DB::table('barangays')->insert([['id'=>1,'barangay_name'=>'Aganan'],['id'=>2,'barangay_name'=>'Centro'],['id'=>3,'barangay_name'=>'Duyoc']]);
        $this->official = $this->account('official', 'official', 1);
        $this->peer = $this->account('official', 'peer', 1);
        $this->other = $this->account('official', 'other', 2);
        $this->legacy = $this->account('tanod', 'legacy', 1);
        $this->admin = $this->account('admin', 'admin', 1);
        $this->resident = $this->account('resident', 'resident', 1);
        $this->account('official', 'inactive', 1, false);
    }

    private function account(string $role, string $name, int $barangay, bool $active = true): User
    {
        $id = DB::table('users')->insertGetId(['role'=>$role,'name'=>$name,'email'=>$name.'@example.test','password'=>'unused','barangay_id'=>$barangay,'is_active'=>$active]);
        if ($role === 'official') { DB::table('employees')->insert(['user_id'=>$id,'barangay_id'=>$barangay]); }
        return User::query()->findOrFail($id);
    }

    public function test_retired_browser_routes_and_roles_are_denied(): void
    {
        foreach (['admin.tanod-alerts.index','admin.tanods.index','admin.tanod-tasks.index','official.tanods.index','tanod.dashboard','tanod.tanod-tasks.index'] as $route) {
            $this->assertFalse(Route::has($route));
        }
        foreach ([$this->admin, $this->resident, $this->legacy] as $actor) {
            $this->actingAs($actor)->getJson(route('official.tasks.index'))->assertForbidden();
            $this->getJson(route('official.roster.index'))->assertForbidden();
            $this->getJson(route('official.alerts.index'))->assertForbidden();
        }
        $this->actingAs($this->legacy)->getJson(route('dashboard'))->assertForbidden();
        $this->assertDatabaseHas('users', ['id'=>$this->legacy->id,'role'=>'tanod','is_active'=>true]);
    }

    public function test_barangay_assignment_and_response_ownership(): void
    {
        $data = ['title'=>'Coordinate response','barangay_id'=>1,'priority'=>'normal'];
        $this->actingAs($this->official)->post(route('official.tasks.store'), $data)->assertRedirect(route('official.tasks.index'));
        $task = DB::table('official_work_tasks')->first();
        $this->assertEqualsCanonicalizing([$this->official->id,$this->peer->id], DB::table('official_work_responses')->pluck('user_id')->all());
        $this->actingAs($this->other)->patchJson(route('official.tasks.respond', $task->id), ['response_status'=>'accepted'])->assertForbidden();
        $this->actingAs($this->peer)->patch(route('official.tasks.respond', $task->id), ['response_status'=>'accepted'])->assertRedirect();
        $this->patchJson(route('official.tasks.respond', $task->id), ['response_status'=>'declined'])->assertUnprocessable();
        $this->patchJson(route('official.tasks.status', $task->id), ['status'=>'closed'])->assertForbidden();
        $this->actingAs($this->official)->patch(route('official.tasks.status', $task->id), ['status'=>'closed'])->assertRedirect();
        $this->assertDatabaseHas('official_work_tasks', ['id'=>$task->id,'status'=>'closed']);
        $this->assertDatabaseHas('official_work_responses', ['task_id'=>$task->id,'user_id'=>$this->peer->id,'response_status'=>'accepted']);
    }

    public function test_fallback_and_self_managed_duty(): void
    {
        $task = app(OfficialWorkService::class)->create($this->official, ['title'=>'Fallback','barangay_id'=>3,'priority'=>'high']);
        $this->assertDatabaseHas('official_work_tasks', ['id'=>$task,'fallback_used'=>true]);
        $this->assertSame(3, DB::table('official_work_responses')->where('task_id',$task)->count());
        $this->actingAs($this->official)->patch(route('official.roster.duty'), ['on_duty'=>1,'user_id'=>$this->peer->id])->assertRedirect();
        $this->assertDatabaseHas('official_work_duty', ['user_id'=>$this->official->id,'on_duty'=>true]);
        $this->assertDatabaseMissing('official_work_duty', ['user_id'=>$this->peer->id]);
        $this->assertSame(1, OfficialWorkService::onDutyCount());
    }

    public function test_operational_alerts_are_recipient_owned_and_exclude_announcements(): void
    {
        $ids = [];
        foreach ([[$this->official,'incident_reported'],[$this->peer,'incident_reported'],[$this->official,'announcement']] as [$user,$type]) {
            $ids[] = DB::table('notifications')->insertGetId(['user_id'=>$user->id,'type'=>$type,'title'=>'Notice','message'=>'Test','created_at'=>now(),'updated_at'=>now()]);
        }
        $this->actingAs($this->official)->patchJson(route('official.alerts.acknowledge',$ids[1]))->assertForbidden();
        $this->patchJson(route('official.alerts.acknowledge',$ids[2]))->assertNotFound();
        $this->patch(route('official.alerts.acknowledge',$ids[0]))->assertRedirect();
        $this->assertDatabaseHas('notifications', ['id'=>$ids[0],'acknowledged_by'=>$this->official->id]);
        $this->assertDatabaseHas('notifications', ['id'=>$ids[1],'is_read'=>false]);
        $this->assertDatabaseHas('notifications', ['id'=>$ids[2],'is_read'=>false]);
    }
}
