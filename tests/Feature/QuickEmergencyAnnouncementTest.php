<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Laravel\Sanctum\Sanctum;

class QuickEmergencyAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    public function test_quick_fire_is_admin_only_and_targets_registered_residents(): void
    {
        $target = Barangay::query()->where('barangay_name', 'Agtambi')->firstOrFail();
        $other = Barangay::query()->where('barangay_name', 'Duyoc')->firstOrFail();
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true]);
        $official = User::factory()->create(['role'=>'official','is_active'=>true,'barangay_id'=>$target->id]);
        $resident = User::factory()->create(['role'=>'resident','is_active'=>true,'barangay_id'=>$target->id]);
        $outside = User::factory()->create(['role'=>'resident','is_active'=>true,'barangay_id'=>$other->id]);
        $data = ['announcement_preset_key'=>'quick-fire','audience'=>'residents','barangay_ids'=>[$target->id],'title'=>'Ignored','content'=>'Ignored','activate_calamity_mode'=>true];
        $this->actingAs($official)->post(route('official.announcements.store'), $data)->assertForbidden();
        $this->actingAs($admin)->post(route('admin.announcements.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $alert = Announcement::query()->where('title','Fire Emergency Alert')->firstOrFail();
        $this->assertSame('residents', $alert->audience);
        $this->assertSame('emergency', $alert->category);
        $this->assertSame('emergency', $alert->priority);
        $this->assertFalse($alert->activate_calamity_mode);
        $this->assertSame([$target->id], $alert->targetBarangays()->pluck('barangays.id')->all());
        $this->assertDatabaseHas('notifications',['user_id'=>$resident->id,'source_id'=>$alert->id,'type'=>'announcement']);
        $this->assertDatabaseMissing('notifications',['user_id'=>$outside->id,'source_id'=>$alert->id,'type'=>'announcement']);
        $this->assertDatabaseMissing('notifications',['user_id'=>$official->id,'source_id'=>$alert->id,'type'=>'announcement']);
        $headers = ['X-TabangNow-Workflow'=>'announcement-v1'];
        Sanctum::actingAs($official, ['mobile']);
        $this->postJson('/api/v1/announcements', $data, $headers)->assertForbidden();
        Sanctum::actingAs($admin, ['mobile']);
        $this->postJson('/api/v1/announcements', ['announcement_preset_key'=>'quick-flood','audience'=>'residents'], $headers)->assertUnprocessable();
        $id = $this->postJson('/api/v1/announcements', ['announcement_preset_key'=>'quick-flood','audience'=>'residents','barangay_ids'=>[$target->id]], $headers)->assertCreated()->json('data.id');
        $this->assertDatabaseHas('announcements',['id'=>$id,'title'=>'Flood Emergency Alert','audience'=>'residents','priority'=>'emergency']);
        $this->assertDatabaseHas('notifications',['user_id'=>$resident->id,'source_id'=>$id,'type'=>'announcement']);
        $this->assertDatabaseMissing('notifications',['user_id'=>$outside->id,'source_id'=>$id,'type'=>'announcement']);
    }

    public function test_custom_quick_template_and_combined_audience_broadcast(): void
    {
        $target = Barangay::where('barangay_name','Agtambi')->firstOrFail();
        $other = Barangay::where('barangay_name','Duyoc')->firstOrFail();
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true]);
        $official = User::factory()->create(['role'=>'official','is_active'=>true,'barangay_id'=>$target->id]);
        $outside = User::factory()->create(['role'=>'official','is_active'=>true,'barangay_id'=>$other->id]);
        $resident = User::factory()->create(['role'=>'resident','is_active'=>true,'barangay_id'=>$target->id]);
        $headers = ['X-TabangNow-Workflow'=>'announcement-v1'];
        Sanctum::actingAs($admin, ['mobile']);
        $this->postJson('/api/v1/announcements/presets', ['preset_action'=>'save','preset_title'=>'Road closure','preset_content'=>'Avoid the affected road.','quick_enabled'=>true,'quick_icon'=>'road'], $headers)->assertOk();
        $key = collect(\App\Support\WebsiteAnnouncementPresets::options())->search(fn ($item) => $item['title'] === 'Road closure');
        $this->assertIsString($key);
        $data = ['announcement_preset_key'=>'quick-combined','quick_announcement_keys'=>['quick-fire',$key],'audience'=>'official','barangay_ids'=>[$target->id]];
        $id = $this->postJson('/api/v1/announcements', $data, $headers)->assertCreated()->json('data.id');
        $alert = Announcement::findOrFail($id);
        $this->assertSame('official', $alert->audience);
        $this->assertSame('Combined Emergency Alert',$alert->title);
        $this->assertStringContainsString('Fire Emergency Alert',$alert->content);
        $this->assertStringContainsString('Avoid the affected road.',$alert->content);
        $this->assertSame(1, \App\Models\UserNotification::where('source_id',$id)->where('type','announcement')->where('user_id',$official->id)->count());
        foreach ([$outside,$resident] as $excluded) $this->assertDatabaseMissing('notifications',['source_id'=>$id,'type'=>'announcement','user_id'=>$excluded->id]);
        $this->postJson('/api/v1/announcements', array_replace($data,['quick_announcement_keys'=>['quick-fire','quick-fire']]),$headers)->assertUnprocessable();
        $this->postJson('/api/v1/announcements/presets',['preset_action'=>'remove','preset_key'=>$key],$headers)->assertOk();
        $this->postJson('/api/v1/announcements',$data,$headers)->assertUnprocessable();
    }
}
