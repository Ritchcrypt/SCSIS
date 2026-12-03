<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Barangay;
use App\Models\User;
use App\Services\WeatherDisasterFeedService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteAnnouncementResidenceVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_targeted_notice_respects_saved_residence_and_hides_recipient_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $target = Barangay::query()->where('barangay_name', 'Agtambi')->firstOrFail();
        $other = Barangay::query()->where('barangay_name', 'Duyoc')->firstOrFail();
        $resident = User::factory()->create(['role' => 'resident', 'is_active' => true, 'barangay_id' => $target->id]);
        $outside = User::factory()->create(['role' => 'resident', 'is_active' => true, 'barangay_id' => $other->id]);
        $inactive = User::factory()->create(['role' => 'resident', 'is_active' => false, 'barangay_id' => $target->id]);

        foreach ([false, true] as $calamity) {
            $title = $calamity ? 'Targeted calamity verification' : 'Targeted advisory verification';
            $this->actingAs($admin)->post(route('admin.announcements.store'), [
                'title' => $title,
                'content' => 'Local test announcement.',
                'category' => 'advisory',
                'priority' => 'important',
                'audience' => 'residents',
                'barangay_ids' => [$target->id],
                'activate_calamity_mode' => $calamity,
                'show_in_weather_feed' => true,
            ])->assertRedirect()->assertSessionHasNoErrors();

            $announcement = Announcement::where('title', $title)->firstOrFail();
            $this->assertDatabaseHas('announcement_barangay', [
                'announcement_id' => $announcement->id, 'barangay_id' => $target->id,
            ]);
            $notification = ['source_id' => $announcement->id, 'type' => $calamity ? 'calamity' : 'announcement'];
            $this->assertDatabaseHas('notifications', $notification + ['user_id' => $resident->id]);
            $this->assertDatabaseMissing('notifications', $notification + ['user_id' => $outside->id]);
            $this->assertDatabaseMissing('notifications', $notification + ['user_id' => $inactive->id]);

            $this->actingAs($resident)->get(route('resident.announcements.index'))
                ->assertOk()->assertSee($title);
            $this->assertTrue($this->advisoryIds()->contains($announcement->id));
            $this->actingAs($outside)->get(route('resident.announcements.index'))
                ->assertOk()->assertDontSee($title);
            $this->assertFalse($this->advisoryIds()->contains($announcement->id));
        }

        $source = file_get_contents(resource_path('views/announcements/index.blade.php'));
        $this->assertStringNotContainsString('$targetBarangayNames', $source);
        $this->assertStringContainsString('name="barangay_ids[]"', $source);
    }

    private function advisoryIds(): \Illuminate\Support\Collection
    {
        // Test the actual advisory query without contacting the weather API.
        $service = app(WeatherDisasterFeedService::class);
        $method = new \ReflectionMethod($service, 'announcementAdvisories');
        return $method->invoke($service)->pluck('id')->map(fn ($id) => (int) $id);
    }
}
