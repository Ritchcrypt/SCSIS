<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\Status;
use App\Models\User;
use Database\Seeders\FoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class MobileDecemberIncidentSeverityTest extends TestCase
{
    use RefreshDatabase;

    public function test_deru_assessment_persists_and_search_and_filters_match_pending_state(): void
    {
        $this->seed(FoundationSeeder::class);
        $resident = User::factory()->create(['role' => 'resident', 'is_active' => true, 'status' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'status' => true]);
        $official = User::factory()->create(['role' => 'official', 'is_active' => true, 'status' => true]);
        Sanctum::actingAs($resident, ['mobile']);
        $this->postJson(route('api.v1.incidents.store'), [
            'incident_title' => 'Mobile December assessment fixture',
            'incident_description' => 'Mobile December assessment fixture',
            'category_id' => IncidentCategory::active()->orderBy('id')->value('id'),
            'barangay_id' => DB::table('barangays')->orderBy('id')->value('id'),
            'priority' => 'critical', 'location_address' => 'Dao, Capiz test location',
            'latitude' => 11.3889, 'longitude' => 122.6850,
        ])->assertCreated();
        $incident = Incident::where('incident_description', 'Mobile December assessment fixture')->firstOrFail();
        $this->assertTrue((bool) $incident->severity_needs_assessment);

        Sanctum::actingAs($admin, ['mobile']);
        $this->getJson(route('api.v1.incidents.show', $incident))->assertOk()
            ->assertJsonPath('permissions.can_assess_severity', true);
        $this->getJson(route('api.v1.incidents.index', ['priority' => 'pending_assessment', 'search' => '#'.$incident->id]))
            ->assertOk()->assertJsonPath('pagination.total', 1)->assertJsonPath('data.0.id', (int) $incident->id);
        $this->getJson(route('api.v1.incidents.index', ['priority' => 'low']))
            ->assertOk()->assertJsonPath('pagination.total', 0);
        $this->patchJson(route('api.v1.incidents.status.update', $incident), [
            'status_id' => $incident->status_id, 'priority' => 'critical',
        ])->assertOk()->assertJsonPath('data.severity_label', 'Critical')
            ->assertJsonPath('data.severity_needs_assessment', false);
        $incident->refresh();
        $this->assertSame('critical', $incident->map_severity);
        $this->assertSame((int) $admin->id, (int) $incident->severity_assessed_by);
        $this->assertNotNull($incident->severity_assessed_at);
        $this->getJson(route('api.v1.incidents.index', ['priority' => 'pending_assessment']))
            ->assertOk()->assertJsonPath('pagination.total', 0);
        $this->getJson(route('api.v1.incidents.index', ['priority' => 'critical', 'search' => 'critical']))
            ->assertOk()->assertJsonPath('data.0.id', (int) $incident->id);

        Sanctum::actingAs($official, ['mobile']);
        $this->getJson(route('api.v1.incidents.show', $incident))->assertOk()
            ->assertJsonPath('permissions.can_assess_severity', false);
        $next = Status::active()->where('id', '!=', $incident->status_id)->where('status_name', '!=', 'Escalated')->firstOrFail();
        $this->patchJson(route('api.v1.incidents.status.update', $incident), [
            'status_id' => $next->id, 'priority' => 'low',
        ])->assertUnprocessable()->assertJsonValidationErrors('priority');
        $this->patchJson(route('api.v1.incidents.status.update', $incident), ['status_id' => $next->id])->assertOk();
        $incident->refresh();
        $this->assertSame('critical', $incident->priority);
        $this->assertFalse((bool) $incident->severity_needs_assessment);
        $this->assertSame((int) $admin->id, (int) $incident->severity_assessed_by);
        $this->assertSame((int) $next->id, (int) $incident->status_id);
    }
}
