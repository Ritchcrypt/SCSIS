<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class StaffChatTest extends TestCase
{
    private User $deru;
    private User $official;
    private User $otherOfficial;
    private User $otherDeru;
    private User $resident;
    private User $tanod;
    private User $inactive;

    protected function setUp(): void
    {
        parent::setUp();
        // Never run RefreshDatabase or migrations against the configured application database.
        // This named connection is a new, private in-memory SQLite DB per test.
        config(['database.default' => 'staff_chat_test', 'database.connections.staff_chat_test' => [
            'driver' => 'sqlite', 'url' => null, 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ], 'session.driver' => 'array', 'cache.default' => 'array', 'mail.default' => 'array', 'services.firebase.push_enabled' => false]);
        DB::purge('staff_chat_test');
        Schema::clearResolvedInstance('db.schema');
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role');
            $table->boolean('is_active')->default(true);
            $table->boolean('status')->default(true);
            $table->rememberToken();
            $table->timestamp('last_seen_at')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
        });
        // Mirror the current production notification schema on this private SQLite connection.
        // The original enum migration is MySQL-specific after notification types were expanded.
        Schema::create('notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 50)->default('announcement');
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('title', 150);
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->unsignedBigInteger('acknowledged_by')->nullable()->index();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_02_170000_add_website_notification_audio_events.php'))->up();
        (require database_path('migrations/2026_12_01_210000_create_staff_chat_messages_table.php'))->up();
        (require database_path('migrations/2026_12_01_223000_add_client_token_to_staff_chat_messages.php'))->up();
        (require database_path('migrations/2026_12_02_190000_create_staff_chat_history_preferences.php'))->up();
        \Illuminate\Support\Facades\Cache::store('array')->flush(); // isolated array store only
        $this->deru = $this->makeUser('admin', 'deru');
        $this->official = $this->makeUser('official', 'official');
        $this->otherOfficial = $this->makeUser('dao', 'dao');
        $this->otherDeru = $this->makeUser('admin', 'second-deru');
        $this->resident = $this->makeUser('resident', 'resident');
        $this->tanod = $this->makeUser('tanod', 'tanod');
        $this->inactive = $this->makeUser('official', 'inactive', false);
    }

    private function makeUser(string $role, string $name, bool $active = true): User
    {
        $id = DB::table('users')->insertGetId(['role' => $role, 'name' => $name, 'email' => $name.'@example.test', 'password' => 'unused', 'is_active' => $active]);
        return User::query()->findOrFail($id);
    }

    public function test_contact_avatars_are_private_and_use_the_existing_staff_allowlist(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');
        \Illuminate\Support\Facades\Storage::disk('local')->put('profile-photos/chat-test.png', $png);
        DB::table('users')->where('id',$this->official->id)->update(['profile_photo_path'=>'profile-photos/chat-test.png']);
        $result = $this->actingAs($this->deru)->getJson(route('staff-chat.contacts'))->assertOk();
        $peer = collect($result->json('contacts'))->firstWhere('id',$this->official->id);
        $this->assertStringContainsString('/staff-chat/'.$this->official->id.'/avatar', $peer['photo_url']);
        $photo = $this->get($peer['photo_url'])->assertOk()->assertHeader('Content-Type','image/png');
        $this->assertStringContainsString('no-store', $photo->headers->get('Cache-Control'));
        $this->actingAs($this->otherOfficial)->get(route('staff-chat.avatar',$this->official->id))->assertOk();
        $this->get(route('staff-chat.avatar',$this->inactive->id))->assertNotFound();
        $this->get(route('staff-chat.avatar',$this->resident->id))->assertNotFound();
        $this->actingAs($this->resident)->getJson(route('staff-chat.avatar',$this->official->id))->assertForbidden();
    }

    public function test_initial_directory_is_immediate_and_scoped_without_message_history(): void
    {
        $controller = app(\App\Http\Controllers\StaffChatController::class);
        $this->actingAs($this->deru)->postJson(route('staff-chat.send', $this->official->id), ['body' => 'Private text'])->assertCreated();
        foreach ([$this->deru, $this->official] as $actor) {
            $directory = collect($controller->directory($actor));
            $this->assertCount(3, $directory);
            $this->assertFalse($directory->contains('id', $actor->id));
            $this->assertFalse($directory->contains('id', $this->inactive->id));
            $this->assertFalse($directory->contains('id', $this->resident->id));
            $this->assertFalse($directory->contains('id', $this->tanod->id));
            $this->assertTrue($directory->every(fn ($person) => $person['preview'] === null));
        }
    }

    public function test_role_scoped_contacts_and_private_bidirectional_messages(): void
    {
        $this->actingAs($this->deru)->getJson(route('staff-chat.contacts'))->assertOk()
            ->assertJsonCount(3, 'contacts')
            ->assertJsonMissing(['id' => $this->inactive->id])
            ->assertJsonMissing(['id' => $this->deru->id])
            ->assertJsonFragment(['id' => $this->otherDeru->id, 'role' => 'Admin']);
        $this->postJson(route('staff-chat.send', $this->official->id), ['body' => 'Coordinate response'])->assertCreated();
        $this->actingAs($this->otherDeru)->getJson(route('staff-chat.messages', $this->official->id))->assertOk()->assertJsonCount(0, 'messages');
        $this->actingAs($this->official)->getJson(route('staff-chat.contacts'))->assertOk()->assertJsonPath('unread', 1)->assertJsonFragment(['role' => 'Admin']);
        $response = $this->getJson(route('staff-chat.messages', $this->deru->id))->assertOk()->assertJsonPath('messages.0.body', 'Coordinate response')->assertJsonPath('messages.0.mine', false);
        $id = $response->json('messages.0.id');
        $this->postJson(route('staff-chat.read', $this->otherDeru->id), ['first_id' => $id, 'last_id' => $id])->assertOk()->assertJsonPath('updated', 0);
        $this->postJson(route('staff-chat.read', $this->deru->id), ['first_id' => $id, 'last_id' => $id])->assertOk()->assertJsonPath('updated', 1);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->official->id, 'type' => 'staff_chat',
            'source_id' => $id, 'is_read' => true,
        ]);
        $this->getJson(route('staff-chat.contacts'))->assertJsonPath('unread', 0);
        $this->postJson(route('staff-chat.send', $this->deru->id), ['body' => 'Received'])->assertCreated();
        $this->actingAs($this->deru)->getJson(route('staff-chat.messages', $this->official->id))->assertOk()->assertJsonCount(2, 'messages')->assertJsonPath('messages.0.read', true)->assertJsonPath('messages.1.body', 'Received');
    }

    public function test_role_restrictions_and_validation(): void
    {
        $this->getJson(route('staff-chat.contacts'))->assertUnauthorized();
        foreach ([$this->resident, $this->tanod] as $actor) {
            $this->actingAs($actor)->getJson(route('staff-chat.contacts'))->assertForbidden();
            $this->postJson(route('staff-chat.send', $this->deru->id), ['body' => 'blocked'])->assertForbidden();
        }
        $this->actingAs($this->deru);
        foreach ([$this->deru, $this->resident, $this->tanod, $this->inactive] as $target) {
            $this->postJson(route('staff-chat.send', $target->id), ['body' => 'blocked'])->assertNotFound();
        }
        $this->postJson(route('staff-chat.send', $this->official->id), ['body' => str_repeat('x', 2001)])->assertUnprocessable();
        $this->postJson(route('staff-chat.send', $this->official->id), ['body' => '   '])->assertUnprocessable();
        $this->assertSame(0, DB::table('staff_chat_messages')->count());
        $this->actingAs($this->otherOfficial)->postJson(route('staff-chat.send', $this->deru->id), ['body' => 'DAO official'])->assertCreated();
    }

    public function test_same_role_conversations_are_allowed_and_private(): void
    {
        $this->actingAs($this->deru)->postJson(route('staff-chat.send', $this->otherDeru->id), ['body' => 'DERU coordination'])->assertCreated();
        $this->actingAs($this->otherDeru)->getJson(route('staff-chat.contacts'))->assertOk()->assertJsonPath('unread', 1);
        $this->getJson(route('staff-chat.messages', $this->deru->id))->assertOk()->assertJsonPath('messages.0.body', 'DERU coordination');
        $this->postJson(route('staff-chat.send', $this->deru->id), ['body' => 'DERU reply'])->assertCreated();
        $this->actingAs($this->deru)->getJson(route('staff-chat.messages', $this->otherDeru->id))->assertOk()->assertJsonCount(2, 'messages');

        $this->actingAs($this->official)->getJson(route('staff-chat.contacts'))->assertOk()
            ->assertJsonCount(3, 'contacts')
            ->assertJsonMissing(['id' => $this->official->id])
            ->assertJsonFragment(['id' => $this->otherOfficial->id, 'role' => 'Official']);
        $this->postJson(route('staff-chat.send', $this->otherOfficial->id), ['body' => 'Official coordination'])->assertCreated();
        $this->actingAs($this->otherOfficial)->getJson(route('staff-chat.messages', $this->official->id))->assertOk()->assertJsonPath('messages.0.body', 'Official coordination');
        $this->postJson(route('staff-chat.send', $this->official->id), ['body' => 'Official reply'])->assertCreated();
        $this->actingAs($this->official)->getJson(route('staff-chat.messages', $this->otherOfficial->id))->assertOk()->assertJsonCount(2, 'messages');
        $this->getJson(route('staff-chat.messages', $this->deru->id))->assertOk()->assertJsonCount(0, 'messages');
        $this->postJson(route('staff-chat.send', $this->official->id), ['body' => 'Self'])->assertNotFound();
    }

    public function test_polling_does_not_refresh_inactivity_timestamp(): void
    {
        $stamp = time() - 30;
        $this->actingAs($this->deru)->withSession(['security.last_activity_at' => $stamp])
            ->getJson(route('staff-chat.contacts'))->assertOk()->assertSessionHas('security.last_activity_at', $stamp);
        $this->getJson(route('staff-chat.messages', $this->official->id))->assertOk()->assertSessionHas('security.last_activity_at', $stamp);
    }

    public function test_history_is_paginated_without_exposing_other_conversations(): void
    {
        for ($i = 1; $i <= 52; $i++) {
            DB::table('staff_chat_messages')->insert(['sender_id' => $this->deru->id, 'recipient_id' => $this->official->id, 'body' => 'Message '.$i, 'created_at' => now(), 'updated_at' => now()]);
        }
        $latest = $this->actingAs($this->official)->getJson(route('staff-chat.messages', $this->deru->id))->assertOk()->assertJsonCount(50, 'messages')->assertJsonPath('has_more', true);
        $this->getJson(route('staff-chat.messages', ['peer' => $this->deru->id, 'before' => $latest->json('messages.0.id')]))->assertOk()->assertJsonCount(2, 'messages')->assertJsonPath('has_more', false);
    }
    public function test_latest_preview_sort_presence_and_typing_are_private(): void
    {
        DB::table('users')->where('id', $this->official->id)->update(['last_seen_at' => now()]);
        $this->actingAs($this->deru)->postJson(route('staff-chat.send', $this->official->id), ['body'=>'First'])->assertCreated();
        $this->postJson(route('staff-chat.send', $this->otherDeru->id), ['body'=>'Latest'])->assertCreated();
        $this->getJson(route('staff-chat.contacts'))->assertOk()->assertJsonPath('contacts.0.id', $this->otherDeru->id)
            ->assertJsonPath('contacts.0.preview', 'Latest')->assertJsonPath('contacts.0.preview_mine', true)
            ->assertJsonPath('contacts.1.id', $this->official->id)->assertJsonPath('contacts.1.online', true);
        $stamp = time() - 30;
        $this->withSession(['security.last_activity_at'=>$stamp])->postJson(route('staff-chat.typing', $this->official->id), ['typing'=>true])->assertOk()->assertSessionHas('security.last_activity_at',$stamp);
        $this->actingAs($this->official)->getJson(route('staff-chat.messages', $this->deru->id))->assertJsonPath('typing',true);
        $this->actingAs($this->otherDeru)->getJson(route('staff-chat.messages', $this->deru->id))->assertJsonPath('typing',false);
        $this->actingAs($this->deru)->postJson(route('staff-chat.typing', $this->official->id), ['typing'=>false])->assertOk();
        $this->actingAs($this->official)->getJson(route('staff-chat.messages', $this->deru->id))->assertJsonPath('typing',false);
        $this->actingAs($this->resident)->postJson(route('staff-chat.typing', $this->official->id), ['typing'=>true])->assertForbidden();
    }

    public function test_retry_is_idempotent_and_cannot_reuse_token_for_another_message(): void
    {
        $token = (string) \Illuminate\Support\Str::uuid();
        $payload = ['body'=>'Retry safely','client_token'=>$token];
        $this->actingAs($this->deru)->postJson(route('staff-chat.send',$this->official->id),$payload)->assertCreated();
        $this->postJson(route('staff-chat.send',$this->official->id),$payload)->assertOk();
        $this->postJson(route('staff-chat.send',$this->otherDeru->id),$payload)->assertConflict();
        $this->postJson(route('staff-chat.send',$this->official->id),['body'=>'Changed','client_token'=>$token])->assertConflict();
        $this->assertSame(1,DB::table('staff_chat_messages')->count());
        $messageId = DB::table('staff_chat_messages')->value('id');
        $this->assertSame(1, DB::table('notifications')->where('type', 'staff_chat')->count());
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->official->id, 'type' => 'staff_chat',
            'source_id' => $messageId, 'is_read' => false,
        ]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $this->deru->id, 'type' => 'staff_chat']);
        $this->actingAs($this->official)->getJson(route('staff-chat.messages',$this->deru->id))->assertJsonPath('messages.0.client_token',null);
        $this->getJson(route('staff-chat.contacts'))->assertJsonPath('unread',1);
    }

    public function test_expired_chat_session_cannot_send_or_fetch(): void
    {
        config(['session.lifetime'=>1]);
        $this->actingAs($this->deru)->withSession(['security.last_activity_at'=>time()-61])
            ->getJson(route('staff-chat.contacts'))->assertUnauthorized();
        $this->assertGuest();
        $this->postJson(route('staff-chat.send',$this->official->id),['body'=>'Expired'])->assertUnauthorized();
        $this->assertSame(0, DB::table('staff_chat_messages')->count());
    }
    public function test_deleting_conversation_only_hides_requesting_accounts_history_and_keeps_new_messages(): void
    {
        $peer=$this->official->id;
        $old=$this->actingAs($this->deru)->postJson(route('staff-chat.send',$peer),['body'=>'Old message'])->assertCreated()->json('message.id');
        $this->actingAs($this->official)->postJson(route('staff-chat.send',$this->deru->id),['body'=>'Reply'])->assertCreated();
        $this->actingAs($this->deru)->getJson(route('staff-chat.messages',$peer))->assertOk()->assertJsonCount(2,'messages');
        $this->deleteJson(route('staff-chat.delete-conversation',$peer))->assertOk();
        $this->getJson(route('staff-chat.messages',$peer))->assertOk()->assertJsonCount(0,'messages');
        $contact=collect($this->getJson(route('staff-chat.contacts'))->assertOk()->json('contacts'))->firstWhere('id',$peer);
        $this->assertSame(0,$contact['latest_id']); $this->assertSame(0,$contact['unread']);
        $this->assertDatabaseHas('staff_chat_messages',['id'=>$old,'body'=>'Old message']);
        $this->actingAs($this->official)->getJson(route('staff-chat.messages',$this->deru->id))->assertOk()->assertJsonCount(2,'messages');
        $this->postJson(route('staff-chat.send',$this->deru->id),['body'=>'New message'])->assertCreated();
        $this->actingAs($this->deru)->getJson(route('staff-chat.messages',$peer))->assertOk()->assertJsonCount(1,'messages')->assertJsonPath('messages.0.body','New message');
        $this->actingAs($this->resident)->deleteJson(route('staff-chat.delete-conversation',$peer))->assertForbidden();
        $this->actingAs($this->official)->deleteJson(route('staff-chat.delete-conversation',$this->deru->id))->assertOk();
        $this->getJson(route('staff-chat.messages',$this->deru->id))->assertOk()->assertJsonCount(0,'messages');
    }
}
