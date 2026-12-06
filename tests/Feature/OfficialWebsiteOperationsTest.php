<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\OfficialRosterService;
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
            $this->actingAs($actor);
            $this->getJson(route('official.roster.index'))->assertForbidden();
        }
        $this->actingAs($this->legacy)->getJson(route('dashboard'))->assertForbidden();
        $this->assertDatabaseHas('users', ['id'=>$this->legacy->id,'role'=>'tanod','is_active'=>true]);
    }

    public function test_retired_task_routes_are_absent_for_active_officials(): void
    {
        foreach (['index', 'store', 'respond', 'status'] as $action) {
            $this->assertFalse(Route::has('official.tasks.'.$action));
        }
        $this->actingAs($this->official)->getJson('/official/tasks')->assertNotFound();
        $this->postJson('/official/tasks', ['title' => 'Retired'])->assertNotFound();
        $this->patchJson('/official/tasks/1/respond', ['response_status' => 'accepted'])->assertNotFound();
        $this->patchJson('/official/tasks/1/status', ['status' => 'closed'])->assertNotFound();
        $this->assertSame(0, DB::table('official_work_tasks')->count());
        $this->assertSame(0, DB::table('official_work_responses')->count());
    }

    public function test_self_managed_duty(): void
    {
        $this->actingAs($this->official)->patch(route('official.roster.duty'), ['on_duty'=>1,'user_id'=>$this->peer->id])->assertRedirect();
        $this->assertDatabaseHas('official_work_duty', ['user_id'=>$this->official->id,'on_duty'=>true]);
        $this->assertDatabaseMissing('official_work_duty', ['user_id'=>$this->peer->id]);
        $this->assertSame(1, OfficialRosterService::onDutyCount());
    }

    public function test_mobile_official_roster_uses_shared_duty_and_role_scope(): void
    {
        foreach ([$this->admin, $this->resident, $this->legacy] as $actor) {
            \Laravel\Sanctum\Sanctum::actingAs($actor, ['mobile']);
            $this->getJson('/api/v1/official-roster')->assertForbidden();
            $this->patchJson('/api/v1/official-roster/duty', ['on_duty'=>true])->assertForbidden();
        }
        \Laravel\Sanctum\Sanctum::actingAs($this->official, ['mobile']);
        $this->patchJson('/api/v1/official-roster/duty', ['on_duty'=>true, 'barangay_id'=>1, 'user_id'=>$this->peer->id])->assertOk();
        $this->assertDatabaseHas('official_work_duty', ['user_id'=>$this->official->id, 'on_duty'=>true]);
        $this->assertDatabaseMissing('official_work_duty', ['user_id'=>$this->peer->id]);
        $this->getJson('/api/v1/official-roster')->assertOk()->assertJsonPath('data.total_officials', 3)
            ->assertJsonPath('data.on_duty_count', 1)->assertJsonPath('data.mine.on_duty', true)
            ->assertJsonCount(3, 'data.officials');
        $this->patchJson('/api/v1/official-roster/duty', ['on_duty'=>false, 'barangay_id'=>9999])->assertUnprocessable();
        $this->assertSame(1, OfficialRosterService::onDutyCount());
        $this->getJson('/api/v1/official-roster/'.$this->resident->id.'/photo')->assertNotFound();
    }

    public function test_retired_alert_module_cannot_modify_existing_notifications(): void
    {
        $id = DB::table('notifications')->insertGetId(['user_id'=>$this->official->id,'type'=>'incident_reported','title'=>'Notice','message'=>'Test','created_at'=>now(),'updated_at'=>now()]);
        foreach (['index','acknowledge','read-all','destroy','destroy-all'] as $action) {
            $this->assertFalse(Route::has('official.alerts.'.$action));
        }
        $this->actingAs($this->official)->patchJson('/official/alerts/'.$id.'/acknowledge')->assertNotFound();
        $this->assertDatabaseHas('notifications', ['id'=>$id,'is_read'=>false]);
    }
}
