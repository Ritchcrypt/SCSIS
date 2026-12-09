<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class AnnouncementAdminAudienceParityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_targets_deru_and_residents_without_cross_audience_delivery(): void
    {
        $this->withoutVite();
        $a = Barangay::where('barangay_name', 'Agtambi')->firstOrFail();
        $b = Barangay::where('barangay_name', 'Duyoc')->firstOrFail();
        $make = fn ($role, $barangay, $active = true) => User::factory()->create([
            'role' => $role, 'barangay_id' => $barangay, 'is_active' => $active, 'status' => $active,
        ]);
        $admin = $make('admin', null);
        $deru = $make('deru', null);
        $official = $make('official', $a->id);
        $resident = $make('resident', $a->id);
        $outside = $make('resident', $b->id);
        $inactive = $make('resident', $a->id, false);
        $data = ['title'=>'DERU targeted notice', 'content'=>'Test notice', 'category'=>'general',
            'priority'=>'normal', 'audience'=>'deru', 'barangay_ids'=>[$a->id]];
        $this->actingAs($admin)->get(route('admin.announcements.index'))->assertOk()->assertSee('DERU Only')->assertDontSee('Send Emergency Alert to Residents');
        $this->post(route('admin.announcements.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $notice = Announcement::where('title', $data['title'])->firstOrFail();
        $this->assertDatabaseHas('notifications', ['source_id'=>$notice->id, 'type'=>'announcement', 'user_id'=>$deru->id]);
        foreach ([$official, $resident, $outside] as $excluded) {
            $this->assertDatabaseMissing('notifications', ['source_id'=>$notice->id, 'type'=>'announcement', 'user_id'=>$excluded->id]);
        }
        $this->actingAs($deru)->get(route('deru.announcements.index'))->assertOk()->assertSee($data['title'])->assertDontSee('Post Announcement');
        $this->actingAs($official)->get(route('official.announcements.index'))->assertOk()->assertDontSee($data['title'])->assertDontSee('Post Announcement');
        $this->postJson(route('official.announcements.store'), $data)->assertForbidden();
        Sanctum::actingAs($official, ['mobile']);
        $this->getJson('/api/v1/announcements')->assertOk()->assertJsonPath('permissions.can_create', false);
        $this->postJson('/api/v1/announcements', $data)->assertForbidden();
        Sanctum::actingAs($admin, ['mobile']);
        $data['title'] = 'Resident targeted notice';
        $data['audience'] = 'residents';
        $id = $this->postJson('/api/v1/announcements', $data + ['announcement_preset_key'=>'custom'], ['X-TabangNow-Workflow'=>'announcement-v1'])->assertCreated()->json('data.id');
        $this->assertDatabaseHas('notifications', ['source_id'=>$id, 'type'=>'announcement', 'user_id'=>$resident->id]);
        foreach ([$outside, $inactive, $deru, $official] as $excluded) {
            $this->assertDatabaseMissing('notifications', ['source_id'=>$id, 'type'=>'announcement', 'user_id'=>$excluded->id]);
        }
        Sanctum::actingAs($resident, ['mobile']);
        $this->getJson('/api/v1/announcements')->assertOk()->assertJsonFragment(['id'=>$id]);
        Sanctum::actingAs($outside, ['mobile']);
        $this->getJson('/api/v1/announcements')->assertOk()->assertJsonMissing(['id'=>$id]);
    }
}
