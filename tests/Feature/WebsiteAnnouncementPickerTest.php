<?php
namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Barangay;
use App\Models\User;
use App\Support\WebsiteAnnouncementPresets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteAnnouncementPickerTest extends TestCase
{
    use RefreshDatabase;

    public function test_picker_modes_are_independent_and_preset_management_does_not_publish(): void
    {
        config(['services.firebase.push_enabled'=>false]);
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true]);
        $barangay = Barangay::query()->where('barangay_name','Agtambi')->firstOrFail();
        $this->actingAs($admin);
        $before = Announcement::count();
        $this->post(route('admin.announcements.presets.manage'), ['preset_action'=>'save','preset_title'=>'Local test notice','preset_content'=>'Local test content'])->assertRedirect()->assertSessionHasNoErrors();
        $key = session('tn_announcement_picked');
        $this->assertNotEmpty($key);
        $this->assertSame($before, Announcement::count());
        foreach ([[0,0],[1,0],[0,1],[1,1]] as [$calamity,$feed]) {
            $content = "Local test $calamity $feed";
            $this->post(route('admin.announcements.store'), ['announcement_preset_key'=>$key,'content'=>$content,'audience'=>'residents','barangay_ids'=>[$barangay->id],'activate_calamity_mode'=>$calamity,'show_in_weather_feed'=>$feed])->assertRedirect()->assertSessionHasNoErrors();
            $notice = Announcement::where('content',$content)->firstOrFail();
            $this->assertSame('Local test notice',$notice->title);
            $this->assertSame((bool)$calamity,(bool)$notice->activate_calamity_mode);
            $this->assertSame((bool)$feed,(bool)$notice->show_in_weather_feed);
            $this->assertSame($calamity?'calamity':'general',$notice->category);
        }
        $this->post(route('admin.announcements.presets.manage'), ['preset_action'=>'remove','preset_key'=>$key])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertArrayNotHasKey($key,WebsiteAnnouncementPresets::options());
        $this->assertSame($before+4,Announcement::count());
        $official = User::factory()->create(['role'=>'official','is_active'=>true]);
        $this->actingAs($official)->postJson(route('admin.announcements.presets.manage'), ['preset_action'=>'save','preset_title'=>'Forbidden','preset_content'=>'Forbidden'])->assertForbidden();
    }
}
