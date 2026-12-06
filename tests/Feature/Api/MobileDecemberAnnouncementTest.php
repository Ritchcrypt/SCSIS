<?php
namespace Tests\Feature\Api;

use App\Models\Announcement;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileDecemberAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_post_targets_saved_barangay_and_preserves_independent_flags(): void
    {
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $a = Barangay::where('barangay_name','Agtambi')->firstOrFail();
        $b = Barangay::where('barangay_name','Duyoc')->firstOrFail();
        $target = User::factory()->create(['role'=>'resident','barangay_id'=>$a->id,'is_active'=>true,'status'=>true]);
        $other = User::factory()->create(['role'=>'resident','barangay_id'=>$b->id,'is_active'=>true,'status'=>true]);
        Sanctum::actingAs($admin,['mobile']);
        $headers = ['X-TabangNow-Workflow'=>'announcement-v1'];
        $data = ['announcement_preset_key'=>'custom','title'=>'Target notice','content'=>'Test notice','category'=>'general','priority'=>'normal','audience'=>'residents','barangay_ids'=>[$a->id], 'activate_calamity_mode'=>true,'show_in_weather_feed'=>false];
        $id = $this->postJson('/api/v1/announcements',$data,$headers)->assertCreated()->assertJsonPath('data.calamity_mode',true)->assertJsonPath('data.show_in_weather_feed',false)->json('data.id');
        $this->assertDatabaseHas('announcement_barangay',['announcement_id'=>$id,'barangay_id'=>$a->id]);
        $this->assertDatabaseHas('notifications',['source_id'=>$id,'user_id'=>$target->id,'type'=>'calamity']);
        $this->assertDatabaseMissing('notifications',['source_id'=>$id,'user_id'=>$other->id,'type'=>'calamity']);
        $this->postJson('/api/v1/announcements',array_replace($data,['barangay_ids'=>[]]),$headers)->assertUnprocessable();
        Sanctum::actingAs($other,['mobile']);
        $this->getJson('/api/v1/announcements')->assertOk()->assertJsonMissing(['id'=>$id]);
    }

    public function test_template_management_is_deru_only_and_does_not_publish(): void
    {
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $official = User::factory()->create(['role'=>'official','is_active'=>true,'status'=>true]);
        $data = ['preset_action'=>'save','preset_title'=>'Shared mobile test','preset_content'=>'Template content'];
        $count = Announcement::count();
        Sanctum::actingAs($official,['mobile']);
        $this->postJson('/api/v1/announcements/presets',$data)->assertForbidden();
        Sanctum::actingAs($admin,['mobile']);
        $key = $this->postJson('/api/v1/announcements/presets',$data)->assertOk()->json('key');
        $this->assertArrayHasKey($key,\App\Support\WebsiteAnnouncementPresets::options());
        $this->getJson('/api/v1/announcements')->assertOk()->assertJsonFragment(['value'=>$key]);
        $this->postJson('/api/v1/announcements/presets',['preset_action'=>'remove','preset_key'=>$key])->assertOk();
        $this->assertArrayNotHasKey($key,\App\Support\WebsiteAnnouncementPresets::options());
        $this->assertSame($count,Announcement::count());
    }
    public function test_private_photo_edit_and_delete_preserve_delivery_and_authorization(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $official = User::factory()->create(['role'=>'official','is_active'=>true,'status'=>true]);
        $a = Barangay::where('barangay_name','Agtambi')->firstOrFail();
        $b = Barangay::where('barangay_name','Duyoc')->firstOrFail();
        $target = User::factory()->create(['role'=>'resident','barangay_id'=>$a->id,'is_active'=>true,'status'=>true]);
        $other = User::factory()->create(['role'=>'resident','barangay_id'=>$b->id,'is_active'=>true,'status'=>true]);
        $headers = ['X-TabangNow-Workflow'=>'announcement-v1','Accept'=>'application/json'];
        $data = ['announcement_preset_key'=>'custom','title'=>'Private photo notice','content'=>'Original notice','category'=>'general','priority'=>'normal','audience'=>'residents','barangay_ids'=>[$a->id], 'activate_calamity_mode'=>'0','show_in_weather_feed'=>'1'];
        Sanctum::actingAs($official,['mobile']);
        $this->post('/api/v1/announcements',$data+['photo'=>\Illuminate\Http\UploadedFile::fake()->image('denied.png')],$headers)->assertForbidden();
        Sanctum::actingAs($admin,['mobile']);
        $id = $this->post('/api/v1/announcements',$data+['photo'=>\Illuminate\Http\UploadedFile::fake()->image('first.png',100,100)],$headers)->assertCreated()->json('data.id');
        $notice = Announcement::findOrFail($id);
        $oldPath = $notice->photo_path;
        $this->assertNotNull($oldPath);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($oldPath);
        $notifications = \Illuminate\Support\Facades\DB::table('notifications')->where('source_id',$id)->whereIn('type',['announcement','calamity']);
        $count = $notifications->count();
        $this->assertGreaterThan(0,$count);
        (clone $notifications)->where('user_id',$target->id)->update(['is_read'=>true,'read_at'=>now()]);
        Sanctum::actingAs($other,['mobile']);
        $this->getJson("/api/v1/announcements/$id/photo")->assertForbidden();
        Sanctum::actingAs($target,['mobile']);
        $this->getJson("/api/v1/announcements/$id/photo")->assertOk()->assertHeader('Content-Type','image/png');
        Sanctum::actingAs($official,['mobile']);
        $this->postJson("/api/v1/announcements/$id/edit",['title'=>'Unauthorized','content'=>'Denied'])->assertForbidden();
        Sanctum::actingAs($admin,['mobile']);
        $this->post("/api/v1/announcements/$id/edit",['title'=>'Corrected','content'=>'Updated notice','audience'=>'everyone','barangay_ids'=>[$b->id],'show_in_weather_feed'=>'0','activate_calamity_mode'=>'1','photo'=>\Illuminate\Http\UploadedFile::fake()->image('next.jpg',120,120)],$headers)->assertOk();
        $notice->refresh();
        $newPath = $notice->photo_path;
        $this->assertNotSame($oldPath,$newPath);
        \Illuminate\Support\Facades\Storage::disk('local')->assertMissing($oldPath);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($newPath);
        $this->assertSame('residents',$notice->audience);
        $this->assertFalse((bool)$notice->activate_calamity_mode);
        $this->assertTrue((bool)$notice->show_in_weather_feed);
        $this->assertDatabaseHas('announcement_barangay',['announcement_id'=>$id,'barangay_id'=>$a->id]);
        $this->assertDatabaseMissing('announcement_barangay',['announcement_id'=>$id,'barangay_id'=>$b->id]);
        $this->assertSame($count,$notifications->count());
        $this->assertDatabaseHas('notifications',['source_id'=>$id,'user_id'=>$target->id,'type'=>'announcement','title'=>'Corrected','is_read'=>true]);
        $this->deleteJson("/api/v1/announcements/$id")->assertOk();
        $this->assertDatabaseMissing('announcements',['id'=>$id]);
        \Illuminate\Support\Facades\Storage::disk('local')->assertMissing($newPath);
    }
}
