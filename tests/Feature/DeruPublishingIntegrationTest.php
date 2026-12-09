<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Barangay;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\User;
use Database\Seeders\FoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class DeruPublishingIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_deru_announcements_and_hotlines_are_read_only(): void
    {
        $this->withoutVite();
        $deru = User::factory()->create(['role'=>'deru', 'is_active'=>true, 'status'=>true]);
        $before = Announcement::count();
        $this->actingAs($deru)->get(route('deru.announcements.index'))->assertOk()->assertDontSee('Post Announcement');
        $this->postJson('/deru/announcements', ['title'=>'Denied'])->assertStatus(405);
        $this->postJson(route('admin.announcements.store'), ['title'=>'Denied'])->assertForbidden();
        $this->get(route('deru.emergency-mode.index'))->assertOk();
        Sanctum::actingAs($deru, ['mobile']);
        $this->getJson(route('api.v1.announcements.index'))->assertOk()
            ->assertJsonPath('permissions.can_create', false)->assertJsonPath('permissions.can_attach_photo', false)
            ->assertJsonPath('permissions.can_send_emergency_alert', false)->assertJsonPath('permissions.can_delete', false)
            ->assertJsonPath('permissions.can_toggle', false);
        $this->postJson(route('api.v1.announcements.store'), ['title'=>'Denied','resident_emergency_broadcast'=>true])->assertForbidden();
        $this->postJson('/api/v1/emergency-hotlines', ['name'=>'Denied'])->assertForbidden();
        $this->assertSame($before, Announcement::count());
    }

    public function test_deru_reports_incidents_on_both_clients_without_assessing_severity(): void
    {
        $this->seed(FoundationSeeder::class);
        $deru = User::factory()->create(['role'=>'deru', 'is_active'=>true, 'status'=>true]);
        $payload = ['incident_description'=>'DERU website incident',
            'category_id'=>IncidentCategory::active()->orderBy('id')->value('id'),
            'barangay_id'=>Barangay::orderBy('id')->value('id'),
            'latitude'=>11.3889, 'longitude'=>122.6850];
        $this->actingAs($deru)->get(route('deru.incidents.create'))->assertOk()->assertSee('Use My Current Location');
        $this->post(route('deru.incidents.store'), $payload)->assertSessionHasNoErrors()->assertRedirect();
        Sanctum::actingAs($deru, ['mobile']);
        $this->getJson(route('api.v1.incidents.options'))->assertOk();
        $this->getJson(route('api.v1.incidents.index'))->assertOk()->assertJsonPath('can_create', true)->assertJsonPath('can_delete', false);
        $payload['incident_description'] = 'DERU mobile incident';
        $this->postJson(route('api.v1.incidents.store'), $payload + ['incident_title'=>'DERU mobile incident','location_address'=>'Dao, Capiz','priority'=>'critical'])->assertCreated();
        foreach (['DERU website incident', 'DERU mobile incident'] as $description) {
            $incident = Incident::where('incident_description', $description)->firstOrFail();
            $this->assertTrue((bool) $incident->severity_needs_assessment);
            $this->assertNull($incident->severity_assessed_by);
            $this->assertSame((int) $deru->id, (int) $incident->reporter_id);
            $this->deleteJson(route('api.v1.incidents.destroy', $incident))->assertForbidden();
        }
    }
}
