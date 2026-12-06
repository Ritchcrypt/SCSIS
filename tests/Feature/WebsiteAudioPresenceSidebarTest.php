<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

final class WebsiteAudioPresenceSidebarTest extends TestCase
{
    use RefreshDatabase;
    private function actor(string $role): User
    {
        return User::factory()->create(['role'=>$role,'is_active'=>true,'status'=>true]);
    }
    public function test_audio_queue_keeps_all_tiers_for_independent_device_acknowledgment(): void
    {
        $sender=$this->actor('admin'); $recipient=$this->actor('official'); $outsider=$this->actor('resident');
        Route::middleware(['web','auth'])->post('/_test/audio-queue', function() use($sender,$recipient) {
            foreach ([$sender,$recipient] as $user) {
                UserNotification::query()->updateOrCreate(['user_id'=>$user->id,'type'=>'announcement','source_id'=>987],['title'=>'Advisory','message'=>'Test','is_read'=>false]);
                UserNotification::query()->create(['user_id'=>$user->id,'type'=>'resident_complaint','title'=>'Feedback','message'=>'Test','is_read'=>false]);
                UserNotification::query()->create(['user_id'=>$user->id,'type'=>'resident_complaint_update','title'=>'Updated','message'=>'Test','is_read'=>false]);
            }
            return response()->json(['ok'=>true]);
        });
        $this->actingAs($sender)->postJson('/_test/audio-queue')->assertOk();
        $this->postJson('/_test/audio-queue')->assertOk();
        $this->getJson(route('notifications.pulse'))->assertOk()->assertJsonCount(0,'data.audio_delivery_events');
        $events=$this->actingAs($recipient)->getJson(route('notifications.pulse'))->assertOk()->assertJsonCount(6,'data.audio_delivery_events')->json('data.audio_delivery_events');
        $this->assertCount(6,array_unique(array_column($events,'event')));
        $this->assertSame(['critical','moderate','low','critical','moderate','low'],array_column($events,'tier'));
        // Acknowledge the specific critical notification, not an unordered first row.
        // Both deliveries of the same announcement remain available to other browsers.
        $critical = UserNotification::query()->where('user_id',$recipient->id)
            ->where('type','announcement')->where('source_id',987)->sole();
        $critical->acknowledge($recipient->id);
        $afterCritical = $this->getJson(route('notifications.pulse'))->assertOk()
            ->assertJsonCount(6,'data.audio_delivery_events')->json('data.audio_delivery_events');
        $this->assertSame(array_column($events,'event'),array_column($afterCritical,'event'));
        $this->assertCount(2,array_filter($afterCritical,fn ($event) => $event['tier']==='critical' && (int) $event['subject_id']===(int) $critical->id));

        // Reading a notification is independent of each browser audio receipt.
        $ordinary = UserNotification::query()->where('user_id',$recipient->id)
            ->where('type','resident_complaint')->orderBy('id')->firstOrFail();
        $ordinary->acknowledge($recipient->id);
        $afterOrdinary = $this->getJson(route('notifications.pulse'))->assertOk()
            ->assertJsonCount(6,'data.audio_delivery_events')->json('data.audio_delivery_events');
        $this->assertSame(array_column($events,'event'),array_column($afterOrdinary,'event'));
        $this->actingAs($outsider)->getJson(route('notifications.pulse'))->assertOk()->assertJsonCount(0,'data.audio_delivery_events');
        DB::table('website_audio_deliveries')->where('user_id',$recipient->id)->update(['issued_at_ms'=>now()->getTimestampMs()-300001]);
        $this->actingAs($recipient)->getJson(route('notifications.pulse'))->assertOk()->assertJsonCount(6,'data.audio_delivery_events');
        DB::table('website_audio_deliveries')->where('user_id',$recipient->id)->update(['issued_at_ms'=>now()->getTimestampMs()-86400001]);
        $this->getJson(route('notifications.pulse'))->assertOk()->assertJsonCount(0,'data.audio_delivery_events');
    }
    public function test_chat_retry_does_not_duplicate_audio_and_read_preserves_delivery(): void
    {
        $sender=$this->actor('admin'); $recipient=$this->actor('official');
        $body=['body'=>'Coordinate','client_token'=>(string) Str::uuid()];
        $id=$this->actingAs($sender)->postJson(route('staff-chat.send',$recipient->id),$body)->assertCreated()->json('message.id');
        $this->postJson(route('staff-chat.send',$recipient->id),$body)->assertOk();
        $this->getJson(route('notifications.pulse'))->assertOk()->assertJsonCount(0,'data.audio_delivery_events');
        $this->actingAs($recipient)->getJson(route('notifications.pulse'))->assertOk()->assertJsonCount(1,'data.audio_delivery_events')->assertJsonPath('data.audio_delivery_events.0.channel','chat')->assertJsonPath('data.audio_delivery_events.0.tier','moderate');
        $this->postJson(route('staff-chat.read',$sender->id),['first_id'=>$id,'last_id'=>$id])->assertOk();
        $this->getJson(route('notifications.pulse'))->assertOk()->assertJsonCount(1,'data.audio_delivery_events');
        // Reverse direction: the former recipient becomes the sender.
        $reply=['body'=>'Received', 'client_token'=>(string) Str::uuid()];
        $replyId=$this->postJson(route('staff-chat.send',$sender->id),$reply)->assertCreated()->json('message.id');
        $this->getJson(route('notifications.pulse'))->assertOk()->assertJsonCount(1,'data.audio_delivery_events');
        $this->actingAs($sender)->getJson(route('notifications.pulse'))->assertOk()->assertJsonCount(1,'data.audio_delivery_events')->assertJsonPath('data.audio_delivery_events.0.subject_id',$replyId);
        $this->deleteJson(route('staff-chat.delete-conversation',$recipient->id))->assertOk();
        $this->getJson(route('notifications.pulse'))->assertOk()->assertJsonCount(0,'data.audio_delivery_events');
    }
    public function test_all_message_types_are_recipient_only_in_both_directions(): void
    {
        $a=$this->actor('admin'); $b=$this->actor('resident');
        $types=['incident_message','incident_reported','incident_status_update','announcement','resident_complaint','resident_complaint_status_update','resident_complaint_proof','mobile_emergency_acknowledged','mobile_emergency_resolved'];
        Route::middleware(['web','auth'])->post('/_test/audio-bidirectional/{recipient}', function(int $recipient) use($types) {
            foreach ($types as $type) {
                foreach ([(int) request()->user()->id,$recipient] as $id) {
                    UserNotification::query()->create(['user_id'=>$id,'type'=>$type,'title'=>'Event','message'=>'Message','is_read'=>false]);
                }
            }
            return response()->json(['ok'=>true]);
        });
        $this->actingAs($a)->postJson('/_test/audio-bidirectional/'.$b->id)->assertOk();
        $this->getJson(route('notifications.pulse'))->assertOk()->assertJsonCount(0,'data.audio_delivery_events');
        $this->actingAs($b)->getJson(route('notifications.pulse'))->assertOk()->assertJsonCount(count($types),'data.audio_delivery_events');
        $this->postJson('/_test/audio-bidirectional/'.$a->id)->assertOk();
        $this->getJson(route('notifications.pulse'))->assertOk()->assertJsonCount(count($types),'data.audio_delivery_events');
        $this->actingAs($a)->getJson(route('notifications.pulse'))->assertOk()->assertJsonCount(count($types),'data.audio_delivery_events');
    }
    public function test_audio_poll_does_not_extend_inactivity_and_admin_can_see_last_active(): void
    {
        $admin=$this->actor('admin'); $other=$this->actor('official');
        DB::table('users')->where('id',$other->id)->update(['last_seen_at'=>null,'website_last_active_at'=>now()->subMinutes(29)]);
        $stamp=time()-30;
        $this->actingAs($admin)->withSession(['security.last_activity_at'=>$stamp])->getJson(route('notifications.pulse'))->assertOk()->assertSessionHas('security.last_activity_at',$stamp);
        $data=$this->getJson(route('admin.users.presence'))->assertOk()->assertJsonPath('users.'.$other->id.'.online',false)->json('users.'.$other->id);
        $this->assertNotEmpty($data['last_active_at']);
    }
    private function image(bool $portrait=true): UploadedFile
    {
        $file=tempnam(sys_get_temp_dir(),'tn-sidebar-');
        file_put_contents($file,base64_decode($portrait?'iVBORw0KGgoAAAANSUhEUgAAABQAAAA8CAIAAADpFA0BAAAALUlEQVR4nO3LMQ0AMAgAsDGtKEEOKvHAR9L+jax+W389ZVmWZVmWZVmW5cN5ALztAgh/uxHeAAAAAElFTkSuQmCC':'iVBORw0KGgoAAAANSUhEUgAAADwAAAAUCAIAAABeYcl+AAAAN0lEQVR4nO3OQQ0AMAgAMUDrlCAHlfOwx5ElVwXNPhO/qe3AC9MU0xTTFNMU0xTTFNMU0xTTlAs/RQG4nCffIQAAAABJRU5ErkJggg=='));
        return new UploadedFile($file,'art.png','image/png',null,true);
    }
    public function test_sidebar_art_is_admin_managed_portrait_only_and_shared_with_authenticated_roles(): void
    {
        Storage::fake('local');
        $admin=$this->actor('admin'); $official=$this->actor('official'); $resident=$this->actor('resident');
        $route=route('admin.system-branding.sidebar-background.update');
        $this->actingAs($official)->postJson($route,['sidebar_background'=>$this->image()])->assertForbidden();
        $this->actingAs($admin)->post($route,['sidebar_background'=>$this->image(false)])->assertSessionHasErrors('sidebar_background');
        $this->post($route,['sidebar_background'=>$this->image()])->assertRedirect()->assertSessionHas('success');
        $old=SystemSetting::query()->firstOrFail()->sidebar_background_path;
        Storage::disk('local')->assertExists($old);
        $this->actingAs($resident)->get(route('sidebar-background.image'))->assertOk()->assertHeader('Content-Type','image/png');
        $url=\App\Http\Controllers\SidebarBackgroundController::uploadedUrl(SystemSetting::query()->firstOrFail());
        $image=$this->get($url)->assertOk();
        $this->assertStringContainsString('max-age=86400',$image->headers->get('Cache-Control'));
        $this->assertStringContainsString('private',$image->headers->get('Cache-Control'));
        $this->get($url,['If-None-Match'=>$image->headers->get('ETag')])->assertStatus(304);
        $this->actingAs($admin)->post($route,['sidebar_background'=>$this->image()])->assertRedirect();
        Storage::disk('local')->assertMissing($old);
        $new=SystemSetting::query()->firstOrFail()->sidebar_background_path;
        $this->delete(route('admin.system-branding.sidebar-background.reset'))->assertRedirect();
        Storage::disk('local')->assertMissing($new);
        $this->assertNull(SystemSetting::query()->firstOrFail()->sidebar_background_path);
        $this->get(route('sidebar-background.image'))->assertNotFound();
    }
}
