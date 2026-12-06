<?php

namespace Tests\Feature\Api;

use App\Models\MobileEmergencyAlert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileDecember07ReporterPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_reporter_photo_is_private_and_responder_only(): void
    {
        Storage::fake('local');
        $resident = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $resident->forceFill(['profile_photo_path'=>'profile-photos/sos-avatar.png'])->save();
        Storage::disk('local')->put('profile-photos/sos-avatar.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAABQAAAA8CAIAAADpFA0BAAAALUlEQVR4nO3LMQ0AMAgAsDGtKEEOKvHAR9L+jax+W389ZVmWZVmWZVmW5cN5ALztAgh/uxHeAAAAAElFTkSuQmCC'));
        $alert = MobileEmergencyAlert::withoutEvents(fn () => MobileEmergencyAlert::query()->create([
            'alert_code'=>'SOS-07-AVATAR','installation_id'=>'website-user-'.$resident->id,
            'request_id'=>'avatar-07-test','user_id'=>$resident->id,'source'=>'website',
            'status'=>'active','triggered_at'=>now(),'latitude'=>11.38,'longitude'=>122.68,
        ]));
        $url = '/api/v1/emergency-alerts/'.$alert->id;
        $this->getJson($url.'/reporter-photo')->assertUnauthorized();
        Sanctum::actingAs($resident, ['mobile']);
        $this->getJson($url.'/reporter-photo')->assertForbidden();
        foreach (['official','admin'] as $role) {
            Sanctum::actingAs(User::factory()->create(['role'=>$role,'is_active'=>true,'status'=>true]), ['mobile']);
            $this->getJson($url)->assertOk()->assertJsonPath('data.has_reporter_photo', true)->assertJsonMissingPath('data.user.profile_photo_path');
            $response = $this->get($url.'/reporter-photo')->assertOk()->assertHeader('Content-Type','image/png');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
        $resident->forceFill(['profile_photo_path'=>null])->save();
        $this->getJson($url)->assertOk()->assertJsonPath('data.has_reporter_photo', false);
        $this->get($url.'/reporter-photo')->assertNotFound();
    }

    public function test_resolution_is_idempotent_across_responders(): void
    {
        $resident = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $resident->forceFill(['profile_photo_path'=>'profile-photos/sos-avatar.png'])->save();
        $first = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $second = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $alert = MobileEmergencyAlert::withoutEvents(fn () => MobileEmergencyAlert::query()->create([
            'alert_code'=>'SOS-07-RESOLVE','installation_id'=>'resolution-'.$resident->id,
            'request_id'=>'resolution-07-test','user_id'=>$resident->id,'source'=>'website',
            'status'=>'active','triggered_at'=>now(),'latitude'=>11.38,'longitude'=>122.68,
        ]));
        $url = '/api/v1/emergency-alerts/'.$alert->id.'/resolve';
        Sanctum::actingAs($first, ['mobile']);
        $this->patchJson($url)->assertOk()->assertJsonPath('data.has_reporter_photo', true)
            ->assertJsonPath('data.resolved_by.id', $first->id);
        $resolvedAt = $alert->fresh()->resolved_at->toIso8601String();
        Sanctum::actingAs($second, ['mobile']);
        $this->patchJson($url)->assertOk()->assertJsonPath('data.resolved_by.id', $first->id)
            ->assertJsonPath('data.resolved_at', $resolvedAt);
        $this->assertSame($first->id, (int) $alert->fresh()->resolved_by);
    }

}
