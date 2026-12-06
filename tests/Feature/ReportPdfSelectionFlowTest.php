<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ReportPdfSelectionFlowTest extends TestCase
{
    use RefreshDatabase;
    public function test_unified_report_actions_are_available_inside_reports(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(
                route(
                    'admin.reports.index',
                    [
                        'period' => 'week',
                        'metric' => 'total',
                    ]
                )
            );

        $response->assertOk()->assertSee('>Preview</button>', false)->assertDontSee('>Preview PDF</button>', false)->assertSee('>Download</button>', false)->assertDontSee('>Download PDF</button>', false)
            ->assertSee('id="lr-select-all"', false)->assertDontSee('Preview all')->assertDontSee('Download all PDF');
        $this->assertTrue(Route::has('admin.reports.live.pdf'));
    }

    public function test_selection_page_has_select_all_scroll_toggle_and_download_choices(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get(
                route(
                    'admin.reports.download.select',
                    [
                        'period' => 'week',
                        'metric' => 'active',
                    ]
                )
            )
            ->assertOk()
            ->assertSee('Active Incidents PDF')
            ->assertSee('Select All')
            ->assertSee('Expand List')
            ->assertSee('Download Selected PDF')
            ->assertSee('Download All PDF')
            ->assertSee('metricRecordScroller', false);
    }

    public function test_selection_routes_exist(): void
    {
        $this->assertTrue(
            Route::has(
                'admin.reports.download.select'
            )
        );

        $this->assertTrue(
            Route::has(
                'admin.reports.download.pdf'
            )
        );
    }
}
