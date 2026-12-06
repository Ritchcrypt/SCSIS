<?php
namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileDecemberStaffChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_chat_permissions_idempotency_read_and_local_clear(): void
    {
        $deru = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $official = User::factory()->create(['role'=>'official','is_active'=>true,'status'=>true]);
        $dao = User::factory()->create(['role'=>'dao','is_active'=>true,'status'=>true]);
        $resident = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $inactive = User::factory()->create(['role'=>'official','is_active'=>false,'status'=>false]);
        $base = '/api/v1/staff-chat';
        $this->getJson("$base/contacts")->assertUnauthorized();
        Sanctum::actingAs($resident,['mobile']);
        $this->getJson("$base/contacts")->assertForbidden();
        Sanctum::actingAs($deru,['mobile']);
        $contacts = collect($this->getJson("$base/contacts")->assertOk()->json('contacts'));
        $this->assertTrue($contacts->contains('id',$official->id));
        $this->assertTrue($contacts->contains('id',$dao->id));
        $this->assertFalse($contacts->contains('id',$resident->id));
        $this->assertFalse($contacts->contains('id',$inactive->id));
        $data = ['body'=>'Coordinate response','client_token'=>(string) \Illuminate\Support\Str::uuid()];
        $this->postJson("$base/{$resident->id}/messages",$data)->assertNotFound();
        $this->postJson("$base/{$inactive->id}/messages",$data)->assertNotFound();
        $id = $this->postJson("$base/{$official->id}/messages",$data)->assertCreated()->assertJsonPath('message.mine',true)->json('message.id');
        $this->postJson("$base/{$official->id}/messages",$data)->assertOk()->assertJsonPath('message.id',$id);
        $this->postJson("$base/{$dao->id}/messages",$data)->assertConflict();
        $this->assertDatabaseCount('staff_chat_messages',1);
        $notification = \App\Models\UserNotification::query()->where('type','staff_chat')->sole();
        $this->assertSame($official->id,(int)$notification->user_id);
        $this->assertSame($id,(int)$notification->source_id);
        $this->assertStringNotContainsString('Coordinate response',$notification->message);
        $this->assertSame('moderate',app(\App\Services\FirebasePushService::class)->resolveDeliveryTier($notification));
        $this->assertDatabaseMissing('website_audio_deliveries',['user_id'=>$official->id,'channel'=>'ordinary','subject_id'=>$notification->id]);
        Sanctum::actingAs($dao,['mobile']);
        $this->postJson("/api/v1/notifications/{$notification->id}/open")->assertForbidden();
        $this->getJson("$base/{$official->id}/messages")->assertOk()->assertJsonCount(0,'messages');
        $this->postJson("$base/{$official->id}/read",['first_id'=>$id,'last_id'=>$id])->assertOk()->assertJsonPath('updated',0);
        Sanctum::actingAs($official,['mobile']);
        $this->getJson("$base/contacts")->assertOk()->assertJsonPath('unread',1);
        $this->postJson("/api/v1/notifications/{$notification->id}/open")->assertOk()
            ->assertJsonPath('data.target.module','staffChat')->assertJsonPath('data.target.source_id',$deru->id);
        $this->getJson("$base/{$deru->id}/messages")->assertOk()->assertJsonPath('messages.0.body','Coordinate response')->assertJsonPath('messages.0.mine',false);
        $this->postJson("$base/{$deru->id}/read",['first_id'=>$id,'last_id'=>$id])->assertOk()->assertJsonPath('updated',1);
        $this->getJson("$base/contacts")->assertOk()->assertJsonPath('unread',0);
        $this->deleteJson("$base/{$deru->id}/conversation")->assertOk();
        $this->getJson("$base/{$deru->id}/messages")->assertOk()->assertJsonCount(0,'messages');
        Sanctum::actingAs($deru,['mobile']);
        $this->getJson("$base/{$official->id}/messages")->assertOk()->assertJsonPath('messages.0.id',$id)->assertJsonPath('messages.0.read',true);
        $this->assertDatabaseCount('staff_chat_messages',1);
    }
}
