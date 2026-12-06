<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\Status;
use App\Models\User;
use Database\Seeders\FoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class MobileDecemberOfficialIncidentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_mobile_workflow_uses_officials_without_creating_retired_tasks(): void
    {
        $this->seed(FoundationSeeder::class);
        $barangay = DB::table('barangays')->orderBy('id')->value('id');
        $resident = User::factory()->create(['role' => 'resident', 'is_active' => true, 'status' => true]);
        $official = User::factory()->create(['role' => 'official', 'is_active' => true, 'status' => true]);
        $employee = Employee::query()->updateOrCreate(['user_id' => $official->id], [
            'employee_type' => 'official', 'barangay_id' => $barangay, 'is_active' => true,
        ]);
        $tanod = User::factory()->create(['role' => 'tanod', 'is_active' => true, 'status' => true]);
        $legacy = Employee::query()->updateOrCreate(['user_id' => $tanod->id], [
            'employee_type' => 'tanod', 'barangay_id' => $barangay, 'is_active' => true,
        ]);
        $headers = ['X-TabangNow-Workflow' => 'official-v1'];
        Sanctum::actingAs($resident, ['mobile']);
        $this->getJson(route('api.v1.incidents.options'), $headers)
            ->assertOk()->assertJsonPath('data.evidence.max_kilobytes_each', 20480)
            ->assertJsonPath('data.evidence.max_files', 5);
        $this->getJson(route('api.v1.incidents.options'))
            ->assertOk()->assertJsonPath('data.evidence.max_kilobytes_each', 10240);
        $this->postJson(route('api.v1.incidents.store'), [
            'incident_title' => 'December official workflow fixture',
            'incident_description' => 'December official workflow fixture',
            'category_id' => IncidentCategory::active()->orderBy('id')->value('id'),
            'barangay_id' => $barangay, 'priority' => 'high',
            'location_address' => 'Dao, Capiz test location',
            'latitude' => 11.3889, 'longitude' => 122.6850,
        ], $headers)->assertCreated();
        $incident = Incident::where('incident_description', 'December official workflow fixture')->firstOrFail();
        $this->assertDatabaseMissing('tanod_tasks', ['incident_id' => $incident->id]);

        Sanctum::actingAs($official, ['mobile']);
        $detail = $this->getJson(route('api.v1.incidents.show', $incident), $headers)
            ->assertOk()->assertJsonPath('permissions.can_assign', true)
            ->assertJsonPath('options.responder_type', 'official');
        $ids = collect($detail->json('options.responders'))->pluck('id')->all();
        $this->assertContains((int) $employee->id, $ids);
        $this->assertNotContains((int) $legacy->id, $ids);
        $this->assertNotContains('Escalated', collect($detail->json('options.statuses'))->pluck('name')->all());
        $this->assertArrayHasKey('PNP', $detail->json('options.agency_reason_presets'));
        $url = route('api.v1.incidents.status.update', $incident);
        $this->patchJson($url, ['status_id' => $incident->status_id, 'assigned_to' => $legacy->id], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('assigned_to');
        $escalated = Status::query()->where('status_name', 'Escalated')->firstOrFail();
        $this->patchJson($url, ['status_id' => $escalated->id], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('status_id');
        $this->patchJson($url, ['status_id' => $incident->status_id, 'assigned_to' => $employee->id], $headers)
            ->assertOk()->assertJsonPath('data.assigned_to', (int) $employee->id);
        $this->assertSame((int) $employee->id, (int) $incident->fresh()->assigned_to);
        $this->assertDatabaseMissing('notifications', ['source_id' => $incident->id, 'type' => 'dispatch']);
        $this->assertDatabaseMissing('tanod_tasks', ['incident_id' => $incident->id]);
        $this->patchJson($url, ['status_id' => $incident->status_id, 'assigned_to' => null], $headers)->assertOk();
        $this->assertNull($incident->fresh()->assigned_to);
        DB::table('website_escalation_agencies')->insert([
            'name' => 'December test agency', 'is_active' => true,
            'reason_title' => 'Assistance', 'reason_description' => 'Request assistance.',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->getJson(route('api.v1.incidents.show', $incident), $headers)
            ->assertOk()->assertJsonPath('options.agency_reason_presets.December test agency',
                'December test agency — Assistance: Request assistance.');
        $this->postJson(route('api.v1.incidents.escalate', $incident), [
            'agency' => 'Unknown agency', 'reason' => 'Test',
        ], $headers)->assertUnprocessable()->assertJsonValidationErrors('agency');
        $this->postJson(route('api.v1.incidents.escalate', $incident), [
            'agency' => 'December test agency', 'reason' => 'Request assistance.',
        ], $headers)->assertOk();
        $this->assertDatabaseHas('incident_escalations', [
            'incident_id' => $incident->id, 'agency' => 'December test agency',
        ]);
        $this->assertSame((int) $escalated->id, (int) $incident->fresh()->status_id);
        $escalateUrl = route('api.v1.incidents.escalate', $incident);
        $before = DB::table('incident_escalations')->where('incident_id', $incident->id)->count();
        $this->postJson($escalateUrl, ['agencies' => ['PNP', 'Unknown agency']], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('agencies.1');
        $this->assertSame($before, DB::table('incident_escalations')->where('incident_id', $incident->id)->count());
        $this->postJson($escalateUrl, ['agencies' => ['PNP', 'PNP']], $headers)->assertUnprocessable();
        $this->postJson($escalateUrl, ['agencies' => ['PNP', 'BFP'], 'reason' => 'Joint response'], $headers)->assertOk();
        foreach (['PNP', 'BFP'] as $agency) {
            $this->assertDatabaseHas('incident_escalations', ['incident_id' => $incident->id, 'agency' => $agency, 'reason' => 'Joint response']);
        }
        $this->postJson($escalateUrl, ['agencies' => ['BFP', 'PNP'], 'reason' => 'Joint response'], $headers)->assertOk();
        $this->assertSame($before + 2, DB::table('incident_escalations')->where('incident_id', $incident->id)->count());
        $directory = route('api.v1.incidents.escalation-agencies.update', $incident);
        $this->getJson(route('api.v1.incidents.show', $incident), $headers)
            ->assertOk()->assertJsonPath('permissions.can_manage_agencies', true);
        $this->postJson($directory, ['agency_action' => 'add', 'agency_name' => 'New December agency',
            'reason_title' => 'Support'], $headers)->assertUnprocessable();
        $this->postJson($directory, ['agency_action' => 'add', 'agency_name' => 'New December agency',
            'reason_title' => 'Support', 'reason_description' => 'Request support.'], $headers)->assertOk();
        $this->getJson(route('api.v1.incidents.show', $incident), $headers)->assertOk()
            ->assertJsonPath('options.agency_reason_presets.New December agency', 'New December agency — Support: Request support.');
        $this->postJson($directory, ['agency_action' => 'remove', 'agency_name' => 'December test agency'], $headers)->assertOk();
        $this->assertDatabaseHas('website_escalation_agencies', ['name' => 'December test agency', 'is_active' => false]);
        $this->assertDatabaseHas('incident_escalations', ['incident_id' => $incident->id, 'agency' => 'December test agency']);
        $this->postJson($escalateUrl, ['agencies' => ['December test agency']], $headers)->assertUnprocessable();
        $this->postJson($directory, ['agency_action' => 'add', 'agency_name' => 'December test agency'], $headers)->assertOk();
        $this->assertDatabaseHas('website_escalation_agencies', ['name' => 'December test agency', 'is_active' => true]);
        $this->postJson($directory, ['agency_action' => 'remove', 'agency_name' => 'New December agency'])->assertForbidden();
        Sanctum::actingAs($resident, ['mobile']);
        $this->postJson($directory, ['agency_action' => 'remove', 'agency_name' => 'New December agency'], $headers)->assertForbidden();
        $this->patchJson($url, ['status_id' => $incident->status_id, 'assigned_to' => $employee->id], $headers)
            ->assertForbidden();
    }
}
