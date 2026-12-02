<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class DecemberWebsiteRefinementsTest extends TestCase
{
    use RefreshDatabase;

    private function announcementFields(int $barangay): array
    {
        return ['title' => 'DERU briefing', 'content' => 'Operational briefing.', 'category' => 'general', 'priority' => 'normal', 'audience' => 'official', 'barangay_ids' => [$barangay]];
    }

    public function test_deru_can_send_a_photo_to_targeted_officials_and_edit_without_redelivery(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $target = Barangay::query()->where('barangay_name', 'Agtambi')->firstOrFail();
        $outside = Barangay::query()->where('barangay_name', 'Duyoc')->firstOrFail();
        $admin = User::factory()->create(['role' => 'admin']);
        $official = User::factory()->create(['role' => 'official', 'barangay_id' => $target->id]);
        $other = User::factory()->create(['role' => 'official', 'barangay_id' => $outside->id]);
        $resident = User::factory()->create(['role' => 'resident', 'barangay_id' => $target->id]);
        $id = str_repeat('a', 32);
        $this->actingAs($admin)->post(route('admin.announcements.store'), $this->announcementFields($target->id) + [
            'photo' => UploadedFile::fake()->image('briefing.png', 100, 100), '_tn_draft_id' => $id,
        ])->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('tn_saved_draft', $id);

        $notice = Announcement::query()->where('title', 'DERU briefing')->firstOrFail();
        $originalPath = $notice->photo_path;
        $this->assertNotNull($originalPath);
        Storage::disk('local')->assertExists($originalPath);
        Storage::disk('public')->assertMissing($originalPath);
        $this->assertDatabaseHas('notifications', ['user_id' => $official->id, 'source_id' => $notice->id, 'type' => 'announcement']);
        $this->assertDatabaseMissing('notifications', ['user_id' => $other->id, 'source_id' => $notice->id, 'type' => 'announcement']);
        $this->assertDatabaseMissing('notifications', ['user_id' => $resident->id, 'source_id' => $notice->id, 'type' => 'announcement']);
        $this->actingAs($official)->get(route('official.announcements.index'))->assertOk()->assertSee('DERU briefing')->assertSee(route('announcements.photo', $notice));
        $this->get(route('announcements.photo', $notice))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs($resident)->get(route('announcements.photo', $notice))->assertForbidden();

        DB::table('notifications')->where('user_id', $official->id)->where('source_id', $notice->id)->where('type', 'announcement')->update(['is_read' => true, 'read_at' => now()]);
        $this->actingAs($admin)->get(route('admin.announcements.edit', $notice))->assertOk()->assertSee('Current photo')->assertSee('Replace photo');
        $this->patch(route('admin.announcements.update', $notice), [
            'title' => 'Corrected briefing', 'content' => 'Updated briefing.', 'category' => 'general', 'priority' => 'normal',
            'photo' => UploadedFile::fake()->image('replacement.jpg', 120, 120),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $newPath = $notice->fresh()->photo_path;
        $this->assertNotSame($originalPath, $newPath);
        Storage::disk('local')->assertExists($newPath);
        Storage::disk('local')->assertMissing($originalPath);
        $this->assertSame('official', $notice->fresh()->audience);
        $this->assertDatabaseHas('notifications', ['user_id' => $official->id, 'source_id' => $notice->id, 'type' => 'announcement', 'title' => 'Corrected briefing', 'is_read' => true]);
        $this->assertSame(1, DB::table('notifications')->where('user_id', $official->id)->where('source_id', $notice->id)->where('type', 'announcement')->count());
    }

    public function test_incomplete_announcement_does_not_acknowledge_draft_or_persist_photo(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $target = Barangay::query()->where('barangay_name', 'Agtambi')->firstOrFail();
        $fields = $this->announcementFields($target->id);
        unset($fields['title']);
        $this->actingAs($admin)->from(route('admin.announcements.index'))->post(route('admin.announcements.store'), $fields + [
            'photo' => UploadedFile::fake()->image('pending.png', 100, 100), '_tn_draft_id' => str_repeat('b', 32),
        ])->assertRedirect(route('admin.announcements.index'))->assertSessionHasErrors('title')->assertSessionMissing('tn_saved_draft');
        $this->assertSame([], Storage::disk('local')->allFiles('announcements/photos'));
        $this->assertDatabaseMissing('announcements', ['content' => $fields['content']]);
    }

    public function test_official_cannot_attach_a_photo_or_edit_deru_publication(): void
    {
        Storage::fake('local');
        $official = User::factory()->create(['role' => 'official']);
        $target = Barangay::query()->where('barangay_name', 'Agtambi')->firstOrFail();
        $this->actingAs($official)->post(route('official.announcements.store'), $this->announcementFields($target->id) + ['photo' => UploadedFile::fake()->image('restricted.png')])->assertForbidden();
        $this->assertSame([], Storage::disk('local')->allFiles('announcements/photos'));
    }

    public function test_pins_only_and_duty_only_presentation(): void
    {
        $map = file_get_contents(resource_path('views/map/index.blade.php'));
        $roster = file_get_contents(resource_path('views/official/operations/roster.blade.php'));
        $this->assertStringContainsString('renderPins()', $map);
        $this->assertStringNotContainsString('leaflet.heat', $map);
        $this->assertStringNotContainsString('renderHeatmap', $map);
        $this->assertStringContainsString('On duty', $roster);
        $this->assertStringContainsString('Off duty', $roster);
        $this->assertStringNotContainsString('floating', strtolower($roster));
        $this->assertStringNotContainsString('name="shift"', $roster);
    }
}
