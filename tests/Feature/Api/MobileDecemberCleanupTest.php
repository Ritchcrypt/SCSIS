<?php

namespace Tests\Feature\Api;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class MobileDecemberCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_news_normalizes_tracking_only_and_retains_url_guards(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'status' => true]);
        Sanctum::actingAs($admin, ['mobile']);
        $url = 'https://pia.gov.ph/news/visayas/wv/dao-sample';
        $fields = ['action' => 'add', 'topic' => 'Local government', 'published' => gmdate('Y-m-d'), 'source_checked' => true, 'dao_relevance_checked' => true];
        $this->postJson(route('api.v1.dao-news.update'), $fields + ['url' => $url.'?utm_source=example&fbclid=abc'])->assertOk();
        $this->getJson(route('api.v1.dao-news.index'))->assertOk()->assertJsonPath('data.0.url', $url);
        $id = $this->getJson(route('api.v1.dao-news.manage'))->assertOk()->json('entries.0.id');
        $new = $url.'-updated';
        $this->postJson(route('api.v1.dao-news.update'), array_merge($fields, ['action' => 'edit', 'id' => $id, 'url' => $new.'?utm_medium=social']))->assertOk();
        $this->getJson(route('api.v1.dao-news.index'))->assertOk()->assertJsonPath('data.0.url', $new);
        foreach ([$url.'?next=https://evil.example', 'https://pia.gov.ph.evil.example/news?utm_source=x', $url.'#fragment'] as $bad) {
            $this->postJson(route('api.v1.dao-news.update'), $fields + ['url' => $bad])->assertUnprocessable();
        }
        $this->getJson(route('api.v1.dao-news.index'))->assertJsonCount(1, 'data')->assertJsonPath('data.0.url', $new);
    }

    public function test_mobile_activity_label_matches_website_and_preserves_original_audit(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'status' => true]);
        $event = 'incident.agency_directory_updated';
        $description = 'Website escalation agency directory updated.';
        $log = ActivityLog::create(['event' => $event, 'category' => 'incident', 'description' => $description, 'metadata' => ['agency' => 'Example', 'password' => 'secret-audit-value'], 'created_at' => now()]);
        Sanctum::actingAs($admin, ['mobile']);
        $this->getJson(route('api.v1.activity-logs.index', ['event' => $event]))->assertOk()
            ->assertJsonPath('data.0.event', $event)->assertJsonPath('data.0.event_label', 'Escalation Agencies Updated')->assertJsonPath('data.0.display_description', null);
        $this->getJson(route('api.v1.activity-logs.show', $log))->assertOk()
            ->assertJsonPath('data.event', $event)->assertJsonPath('data.event_label', 'Escalation Agencies Updated')
            ->assertJsonPath('data.display_description', null)->assertJsonPath('data.description', $description)->assertDontSee('secret-audit-value');
        $this->assertDatabaseHas('activity_logs', ['id' => $log->id, 'event' => $event, 'description' => $description]);
        $resident = User::factory()->create(['role' => 'resident', 'is_active' => true, 'status' => true]);
        Sanctum::actingAs($resident, ['mobile']);
        $this->getJson(route('api.v1.activity-logs.show', $log))->assertForbidden();
    }
}
