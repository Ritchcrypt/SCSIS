<?php

namespace Tests\Feature\Api;

use App\Models\MobileEmergencyAlert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileDecemberDistressListTest extends TestCase
{
    use RefreshDatabase;

    public function test_filtered_paginated_list_reuses_website_name_and_status_scope(): void
    {
        $official = User::factory()->create(['role'=>'official','is_active'=>true,'status'=>true]);
        $resident = User::factory()->create(['name'=>'Ana Literal','role'=>'resident','is_active'=>true,'status'=>true]);
        // Suppress notifications for synthetic records, not for actual operations.
        MobileEmergencyAlert::withoutEvents(function () use ($resident): void {
            for ($i = 1; $i <= 22; $i++) {
                MobileEmergencyAlert::query()->create([
                    'alert_code'=>'SOS-TEST-'.$i, 'user_id'=>$resident->id,
                    'installation_id'=>'install-'.$i, 'request_id'=>'request-'.$i,
                    'status'=>$i === 22 ? 'resolved' : ($i === 21 ? 'acknowledged' : 'active'),
                    'emergency_details'=>'Test emergency', 'contact_number'=>'09171234567',
                    'latitude'=>11.39, 'longitude'=>122.68, 'location_source'=>'current',
                    'source'=>'mobile', 'triggered_at'=>now()->subMinutes($i),
                ]);
            }
        });
        Sanctum::actingAs($resident, ['mobile']);
        $this->getJson('/api/v1/emergency-alerts?page=1')->assertForbidden();
        Sanctum::actingAs($official, ['mobile']);
        $this->getJson('/api/v1/emergency-alerts?page=1&q=ana&status=active')
            ->assertOk()->assertJsonCount(20,'data')->assertJsonPath('meta.total',21)
            ->assertJsonPath('meta.last_page',2)->assertJsonStructure(['data'=>['*'=>['reported_at','reported_location_address']]]);
        $this->getJson('/api/v1/emergency-alerts?page=2&q=ana&status=active')
            ->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.status','acknowledged');
        $this->getJson('/api/v1/emergency-alerts?page=1&status=resolved')
            ->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.status','resolved');
        $this->getJson('/api/v1/emergency-alerts?page=1&q=%25')
            ->assertOk()->assertJsonPath('meta.total',0);
        $this->getJson('/api/v1/emergency-alerts')->assertOk()->assertJsonCount(22,'data')->assertJsonMissingPath('meta');
        $this->getJson('/api/v1/emergency-alerts?page=0')->assertUnprocessable();
    }
}
