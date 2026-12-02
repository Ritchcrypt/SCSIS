<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class DeruOfficialsOnDutyTest extends TestCase
{
    use RefreshDatabase;

    public function test_deru_dashboard_counts_only_active_officials_marked_on_duty(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'status' => true]);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertViewHas('officialsOnDuty', 0);

        $onDuty = User::factory()->create(['role' => 'official', 'is_active' => true, 'status' => true]);
        $offDuty = User::factory()->create(['role' => 'official', 'is_active' => true, 'status' => true]);
        $inactive = User::factory()->create(['role' => 'official', 'is_active' => false, 'status' => false]);
        $legacy = User::factory()->create(['role' => 'tanod', 'is_active' => true, 'status' => true]);
        $resident = User::factory()->create(['role' => 'resident', 'is_active' => true, 'status' => true]);
        User::factory()->create(['role' => 'official', 'is_active' => true, 'status' => true]);

        foreach ([[$onDuty, true], [$offDuty, false], [$inactive, true], [$legacy, true], [$resident, true], [$admin, true]] as [$user, $duty]) {
            DB::table('official_work_duty')->insert(['user_id' => $user->id, 'on_duty' => $duty, 'created_at' => now(), 'updated_at' => now()]);
        }

        $this->get(route('admin.dashboard'))->assertOk()->assertViewHas('officialsOnDuty', 1)
            ->assertSeeInOrder(['Total Incidents', 'Active Incidents', 'Critical', 'Resolved', 'Officials On Duty']);

        DB::table('official_work_duty')->where('user_id', $onDuty->id)->update(['on_duty' => false]);
        $this->get(route('admin.dashboard'))->assertOk()->assertViewHas('officialsOnDuty', 0);
    }
}
