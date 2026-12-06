<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ReportMetricPdfButtonsTest extends TestCase
{
    use RefreshDatabase;
    public function test_unified_page_exposes_filter_and_export_actions(): void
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
            ->assertSee('name="mode" value="preview"', false)->assertSee('name="mode" value="download"', false)
            ->assertDontSee('Download selected PDF')->assertDontSee('Download all PDF');
        $response->assertViewHas('categoryOptions', fn(array $options): bool => count($options) === 7);
    }
}
