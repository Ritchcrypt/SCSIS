<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserNotification;
use App\Services\NotificationBellService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class WebsiteNotificationHistoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Deliberately separate from the application's configured MySQL database.
        config([
            'database.default' => 'notification_history_test',
            'database.connections.notification_history_test' => [
                'driver' => 'sqlite', 'url' => null, 'database' => ':memory:',
                'prefix' => '', 'foreign_key_constraints' => true,
            ],
            'session.driver' => 'array', 'cache.default' => 'array',
            'mail.default' => 'array', 'services.firebase.push_enabled' => false,
        ]);
        DB::purge('notification_history_test');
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
            $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('type');
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('title');
            $table->text('message');
            $table->boolean('is_read')->nullable()->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    private function user(string $role, string $name, bool $active = true): User
    {
        $id = DB::table('users')->insertGetId([
            'role' => $role, 'name' => $name, 'email' => $name.'@example.test',
            'password' => 'unused', 'is_active' => $active,
        ]);

        return User::query()->findOrFail($id);
    }

    private function notification(User $owner, ?int $source, bool $read = false, string $type = 'announcement'): int
    {
        return DB::table('notifications')->insertGetId([
            'user_id' => $owner->id, 'source_id' => $source, 'type' => $type,
            'title' => 'Notice', 'message' => 'Account-owned notice',
            'is_read' => $read, 'read_at' => $read ? now() : null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_read_all_retains_website_history_and_mobile_unread_contract(): void
    {
        $owner = $this->user('admin', 'deru');
        $other = $this->user('official', 'official');
        $unread = $this->notification($owner, 10);
        $this->notification($owner, 10, true); // Mixed read/unread group.
        $this->notification($owner, 11, true);
        $foreign = $this->notification($other, 10);
        $retired = $this->notification($owner, 12, false, 'case_created');
        $service = app(NotificationBellService::class);
        $before = $service->forWebsiteUser($owner);
        $this->assertSame(1, $before['unread_count']);
        $this->assertCount(2, $before['notifications']);
        $this->assertFalse($before['notifications']->firstWhere('id', $unread)['is_read']);
        $this->assertCount(1, $service->forUser($owner)['notifications']);

        $this->actingAs($owner)->from('/dashboard')->post(route('notifications.read-all'))
            ->assertRedirect('/dashboard')->assertSessionHas('tn_notification_bell_open', true);
        $after = $service->forWebsiteUser($owner);
        $this->assertSame(0, $after['unread_count']);
        $this->assertCount(2, $after['notifications']);
        $this->assertTrue($after['notifications']->every(fn (array $item): bool => $item['is_read']));
        $this->assertCount(0, $service->forUser($owner)['notifications']);
        $this->assertSame(3, DB::table('notifications')->where('user_id', $owner->id)->where('type', 'announcement')->count());
        $this->assertFalse((bool) UserNotification::findOrFail($foreign)->is_read);
        $this->assertFalse((bool) UserNotification::findOrFail($retired)->is_read);
    }

    public function test_delete_one_removes_only_its_owned_display_group_and_not_other_users(): void
    {
        $owner = $this->user('official', 'official');
        $other = $this->user('admin', 'deru');
        $first = $this->notification($owner, 10);
        $duplicate = $this->notification($owner, 10, true);
        $kept = $this->notification($owner, 11);
        $foreign = $this->notification($other, 10);
        $this->actingAs($owner)->delete(route('notifications.destroy', $foreign))->assertForbidden();
        $this->from('/dashboard')->delete(route('notifications.destroy', $first))
            ->assertRedirect('/dashboard')->assertSessionHas('tn_notification_bell_open', true);
        $this->assertNull(UserNotification::find($first));
        $this->assertNull(UserNotification::find($duplicate));
        $this->assertNotNull(UserNotification::find($kept));
        $this->assertNotNull(UserNotification::find($foreign));
    }

    public function test_delete_all_is_account_scoped_for_every_role_and_retired_records_are_excluded(): void
    {
        $other = $this->user('admin', 'other');
        $foreign = $this->notification($other, 20);
        foreach (['admin', 'official', 'dao', 'resident'] as $role) {
            $owner = $this->user($role, $role.'-owner');
            $this->notification($owner, 20);
            $this->notification($owner, 21, true);
            $retired = $this->notification($owner, 22, false, 'case_deleted');
            $this->actingAs($owner)->from('/dashboard')->post(route('notifications.destroy-all'), ['user_id' => $other->id])
                ->assertRedirect('/dashboard')->assertSessionHas('tn_notification_bell_open', true);
            $this->assertCount(0, app(NotificationBellService::class)->forWebsiteUser($owner)['notifications']);
            $this->assertNotNull(UserNotification::find($retired));
            $this->assertNotNull(UserNotification::find($foreign));
        }
        $legacy = $this->user('tanod', 'retired-owner');
        $legacyNotification = $this->notification($legacy, 20);
        $this->actingAs($legacy)->post(route('notifications.destroy-all'))->assertForbidden();
        $this->assertNotNull(UserNotification::find($legacyNotification));
        $this->assertNotNull(UserNotification::find($foreign));
    }

    public function test_guest_and_inactive_users_cannot_bulk_delete(): void
    {
        $this->postJson(route('notifications.destroy-all'))->assertUnauthorized();
        $inactive = $this->user('resident', 'inactive', false);
        $notification = $this->notification($inactive, 10);
        $this->actingAs($inactive)->post(route('notifications.destroy-all'))->assertRedirect(route('login'));
        $this->assertNotNull(UserNotification::find($notification));
    }
}
