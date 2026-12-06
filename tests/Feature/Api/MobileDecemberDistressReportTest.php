<?php

namespace Tests\Feature\Api;

use App\Models\MobileEmergencyAlert;
use App\Support\WebsiteEmergencyTypes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileDecemberDistressReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_type_address_and_capture_time_are_persisted_without_changing_legacy_receipts(): void
    {
        $key = WebsiteEmergencyTypes::add('Water rescue');
        $this->getJson('/api/v1/emergency/types')->assertOk()->assertJsonPath('data.'.$key, 'Water rescue');
        $epoch = now()->subMinutes(2)->timestamp;
        $body = [
            'request_id'=>'december-sos-test-1', 'installation_id'=>'december-device',
            'emergency_details'=>'Person trapped', 'emergency_type'=>$key,
            'contact_number'=>'09171234567', 'latitude'=>11.39, 'longitude'=>122.68,
            'location_source'=>'current', 'location_captured_epoch'=>$epoch,
            'reported_location_address'=>'Test address',
        ];
        $this->postJson('/api/v1/emergency/sos', $body)->assertCreated()
            ->assertJsonPath('data.reported_location_address', 'Test address')
            ->assertJsonPath('data.location_source', 'last_known');
        $alert = MobileEmergencyAlert::query()->sole();
        $this->assertSame($epoch, $alert->location_captured_at->timestamp);
        $this->assertStringContainsString('Water rescue', $alert->emergency_details);
        $this->assertStringContainsString('Person trapped', $alert->emergency_details);
        $this->postJson('/api/v1/emergency/sos', $body)->assertOk()->assertExactJson([
            'message'=>'Distress signal already received.', 'data'=>['received'=>true],
        ]);
        WebsiteEmergencyTypes::remove($key);
        $this->getJson('/api/v1/emergency/types')->assertOk()->assertJsonMissingPath('data.'.$key);
        $body['request_id'] = 'december-sos-test-2';
        $this->postJson('/api/v1/emergency/sos', $body)->assertUnprocessable();
        unset($body['emergency_type'], $body['reported_location_address'], $body['location_captured_epoch']);
        $this->postJson('/api/v1/emergency/sos', $body)->assertCreated();
        $this->assertSame(2, MobileEmergencyAlert::query()->count());
    }

    public function test_type_only_sos_and_guest_name_are_persisted(): void
    {
        $body = [
            'request_id'=>'type-only-07', 'installation_id'=>'type-only-device',
            'name'=>'Test Guest', 'emergency_type'=>'medical', 'emergency_details'=>'',
            'contact_number'=>'09171234567', 'latitude'=>11.39, 'longitude'=>122.68,
            'location_source'=>'current',
        ];
        $this->postJson('/api/v1/emergency/sos', $body)->assertCreated()
            ->assertJsonPath('data.display_name', 'Test Guest')
            ->assertJsonPath('data.identified', false);
        $this->assertSame('Medical emergency', MobileEmergencyAlert::query()->sole()->emergency_details);
        $body['request_id'] = 'type-missing-07';
        unset($body['emergency_type']);
        $this->postJson('/api/v1/emergency/sos', $body)->assertUnprocessable();
    }

    public function test_signed_in_sos_links_to_bearer_account_without_device_enrollment(): void
    {
        $resident = \App\Models\User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $token = $resident->createToken('test-phone', ['mobile'], now()->addHour())->plainTextToken;
        $body = [
            'request_id'=>'bearer-only-07', 'installation_id'=>'bearer-only-device',
            'name'=>'Untrusted client name', 'emergency_type'=>'medical', 'emergency_details'=>'',
            'contact_number'=>'09171234567', 'latitude'=>11.39, 'longitude'=>122.68,
            'location_source'=>'current',
        ];
        $this->withToken($token)->postJson('/api/v1/emergency/sos', $body)->assertCreated()
            ->assertJsonPath('data.identified', true)->assertJsonPath('data.display_name', $resident->name);
        $this->assertSame($resident->id, (int) MobileEmergencyAlert::query()->sole()->user_id);
    }

}
