<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ReportsUiCleanupTest extends TestCase
{
    use RefreshDatabase;
    public function test_reports_hide_pdf_button_and_only_reveal_custom_dates_conditionally(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)
            ->get(
                route(
                    'admin.reports.index',
                    [
                        'period' => 'week',
                    ]
                )
            )
            ->assertOk()
            ->assertDontSee('Generate PDF')
            ->assertSee('>Download</button>', false)->assertDontSee('>Download PDF</button>', false)
            ->assertSee('Custom / Previous Dates');
        $this->assertMatchesRegularExpression('/id="lr-dates"\s+hidden(?:\s|>)/', $response->getContent());

        $custom = $this->get(route('admin.reports.index', [
            'period' => 'custom', 'date_from' => now()->subDay()->toDateString(), 'date_to' => now()->toDateString(),
        ]))->assertOk();
        $this->assertDoesNotMatchRegularExpression('/id="lr-dates"\s+hidden(?:\s|>)/', $custom->getContent());
    }

    public function test_website_tanod_code_does_not_use_badge_number(): void
    {
        $dutySource = (string) file_get_contents(
            app_path(
                'Services/TanodDutyCounter.php'
            )
        );

        $userManagementSource = (string) file_get_contents(
            app_path(
                'Http/Controllers/UserManagementController.php'
            )
        );

        $rosterView = (string) file_get_contents(
            resource_path(
                'views/official/operations/roster.blade.php'
            )
        );

        $reportController = (string) file_get_contents(
            app_path(
                'Http/Controllers/ReportController.php'
            )
        );

        $this->assertStringNotContainsString(
            "'badge_number'",
            $dutySource
        );

        $this->assertStringNotContainsString(
            "\$profileData['badge_number']",
            $userManagementSource
        );

        $this->assertStringNotContainsString(
            'name="badge_number"',
            $rosterView
        );

        $this->assertStringNotContainsString(
            "Badge '",
            $reportController
        );
    }
}
