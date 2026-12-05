<?php

namespace Tests\Feature;

use App\Models\MobileEmergencyAlert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteDistressSignalReporterIdentityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_distress_signal_page_requires_reporter_full_name(): void
    {
        $this->get(
            route(
                'distress-signal.create'
            )
        )
            ->assertOk()
            ->assertSee(
                'Reporter full name'
            )
            ->assertSee(
                'Unregistered reporters must provide a complete name'
            );
    }

    public function test_registered_user_sees_account_name_automatically(): void
    {
        $resident =
            User::factory()
                ->create([
                    'name' =>
                        'Maria Santos',

                    'role' =>
                        'resident',

                    'is_active' =>
                        true,

                    'status' =>
                        true,

                    'contact_number' =>
                        '09123456789',
                ]);

        $this->actingAs(
            $resident
        )
            ->get(
                route(
                    'distress-signal.create'
                )
            )
            ->assertOk()
            ->assertSee(
                'Maria Santos'
            )
            ->assertSee('09123456789')->assertSee('Emergency type')
            ->assertSee('distressLatitude')->assertSee('data-sos-location-compact', false)->assertDontSee('Device Location Preview')->assertDontSee('Select emergency (optional)')
            ->assertDontSee('Filled automatically from your TabangNow account');
    }

    public function test_guest_single_name_is_rejected_before_sos_record_is_created(): void
    {
        $this->post(
            route(
                'distress-signal.store'
            ),
            [
                'reporter_name' =>
                    'Juan',

                'contact_number' =>
                    '09123456789',

                'emergency_details' =>
                    'Need immediate medical help.',

                'latitude' =>
                    11.3889,

                'longitude' =>
                    122.6850,

                'accuracy_meters' =>
                    12.5,
            ]
        )
            ->assertSessionHasErrors([
                'reporter_name',
            ]);

        $this->assertDatabaseCount(
            'mobile_emergency_alerts',
            0
        );
    }

    public function test_guest_complete_name_is_stored_on_website_sos(): void
    {
        $this->post(
            route(
                'distress-signal.store'
            ),
            [
                'reporter_name' =>
                    'Juan Dela Cruz',

                'contact_number' =>
                    '09123456789',

                'emergency_details' =>
                    'Need immediate medical help.',

                'latitude' =>
                    11.3889,

                'longitude' =>
                    122.6850,

                'accuracy_meters' =>
                    12.5,
            ]
        )
            ->assertRedirect()
            ->assertSessionHas(
                'success'
            );

        $alert =
            MobileEmergencyAlert::query()
                ->firstOrFail();

        $this->assertNull(
            $alert->user_id
        );

        $this->assertSame(
            'Juan Dela Cruz',
            $alert->reporter_name
        );

        $this->assertSame(
            'Juan Dela Cruz',
            $alert->display_name
        );

        $this->assertSame(
            'website',
            $alert->source
        );
    }

    public function test_registered_user_name_cannot_be_overridden_by_form_input(): void
    {
        $resident =
            User::factory()
                ->create([
                    'name' =>
                        'Maria Santos',

                    'role' =>
                        'resident',

                    'is_active' =>
                        true,

                    'status' =>
                        true,

                    'contact_number' =>
                        '09123456789',
                ]);

        $this->actingAs(
            $resident
        )
            ->post(
                route(
                    'distress-signal.store'
                ),
                [
                    'reporter_name' =>
                        'Fake Reporter Name',

                    'contact_number' =>
                        '09123456789',

                    'emergency_details' =>
                        'There is a fire nearby.',

                    'latitude' =>
                        11.3889,

                    'longitude' =>
                        122.6850,

                    'accuracy_meters' =>
                        8.2,
                ]
            )
            ->assertRedirect();

        $alert =
            MobileEmergencyAlert::query()
                ->firstOrFail();

        $this->assertSame(
            $resident->id,
            $alert->user_id
        );

        $this->assertSame(
            'Maria Santos',
            $alert->reporter_name
        );

        $this->assertSame(
            'Maria Santos',
            $alert->display_name
        );
    }

    public function test_responder_list_and_profile_show_guest_reporter_name(): void
    {
        $admin =
            User::factory()
                ->create([
                    'role' =>
                        'admin',

                    'is_active' =>
                        true,

                    'status' =>
                        true,
                ]);

        $alert =
            MobileEmergencyAlert::query()
                ->create([
                    'alert_code' =>
                        'SOS-WEB-IDENTITY-001',

                    'user_id' =>
                        null,

                    'reporter_name' =>
                        'Pedro Reyes',

                    'installation_id' =>
                        'website-test-installation',

                    'request_id' =>
                        'website-test-request',

                    'status' =>
                        'active',

                    'emergency_details' =>
                        'Emergency identity display test.',

                    'contact_number' =>
                        '09171234567',

                    'latitude' =>
                        11.3889,

                    'longitude' =>
                        122.6850,

                    'accuracy_meters' =>
                        10,

                    'location_source' =>
                        'current',

                    'source' =>
                        'website',

                    'triggered_at' =>
                        now(),
                ]);

        $this->actingAs(
            $admin
        )
            ->get(
                route(
                    'admin.mobile-sos.index'
                )
            )
            ->assertOk()
            ->assertSee(
                'Pedro Reyes'
            );

        $this->actingAs(
            $admin
        )
            ->get(
                route(
                    'emergency-alerts.show',
                    $alert
                )
            )
            ->assertOk()
            ->assertSee('>Reporter</dt>', false)
            ->assertSee(
                'Pedro Reyes'
            );
    }

    public function test_registered_quick_sos_without_gps_is_recorded_once_and_receipt_is_private(): void
    {
        $resident = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true,'contact_number'=>'09123456789']);
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $this->actingAs($resident);
        $payload = ['submission_token'=>(string) \Illuminate\Support\Str::uuid()];
        $this->post(route('distress-signal.store'), $payload)->assertSessionHas('success');
        $this->post(route('distress-signal.store'), $payload)->assertSessionHas('success');
        $this->assertDatabaseCount('mobile_emergency_alerts', 1);
        $alert = MobileEmergencyAlert::query()->firstOrFail();
        $this->assertSame($resident->id, $alert->user_id);
        $this->assertSame('09123456789', $alert->contact_number);
        $this->assertNull($alert->latitude);
        $this->assertNull($alert->longitude);
        $this->assertNull($alert->location_source);
        $this->assertStringContainsString('Emergency type not specified', $alert->emergency_details);
        $this->assertDatabaseHas('notifications', ['user_id'=>$admin->id,'type'=>'mobile_emergency','source_id'=>$alert->id]);
        $this->getJson(route('distress-signal.create', ['receipt_status'=>1]))->assertOk()->assertJsonPath('status','active');
        $this->actingAs($admin)->getJson(route('admin.mobile-sos.index',['sos_pulse'=>1]))->assertOk()->assertJsonPath('active',1);
        $this->patch(route('emergency-alerts.acknowledge',$alert))->assertRedirect();
        $this->getJson(route('distress-signal.create', ['receipt_status'=>1]))->assertOk()->assertJsonPath('status',null)->assertJsonPath('history_html',null);
        $this->actingAs($resident)->getJson(route('distress-signal.create', ['receipt_status'=>1]))->assertOk()->assertJsonPath('status','acknowledged');
        $receipt = $this->getJson(route('distress-signal.create', ['receipt_status'=>1, 'receipt_id'=>$alert->id]))->assertOk();
        $this->assertStringContainsString('data-sos-history-event="acknowledged"', $receipt->json('history_html'));
        $this->assertStringContainsString('data-sos-history-event="reported"', $receipt->json('history_html'));
        $this->get(route('distress-signal.create', ['receipt'=>1]))->assertOk()->assertSee('Status History')->assertSee('tn-sos-history-list', false)->assertSee('data-sos-history-event="acknowledged"', false);
        $this->getJson(route('distress-signal.create', ['receipt_status'=>1, 'receipt_id'=>$alert->id+1]))->assertJsonPath('history_html',null);
        $this->actingAs($admin)->patch(route('emergency-alerts.resolve',$alert))->assertRedirect();
        $resolved = $this->actingAs($resident)->getJson(route('distress-signal.create', ['receipt_status'=>1, 'receipt_id'=>$alert->id]))->assertJsonPath('status','resolved');
        $this->assertStringContainsString('data-sos-history-event="resolved"', $resolved->json('history_html'));
        $this->assertDatabaseHas('notifications', ['user_id'=>$resident->id,'type'=>'mobile_emergency_received','source_id'=>$alert->id,'message'=>'Your distress signal has been recorded. Awaiting responder acknowledgment.']);
        $this->getJson(route('admin.mobile-sos.index',['sos_pulse'=>1]))->assertForbidden();
    }

    public function test_incomplete_location_pair_is_rejected(): void
    {
        $resident = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true,'contact_number'=>'09123456789']);
        $this->actingAs($resident)->post(route('distress-signal.store'), ['latitude'=>11.3])->assertSessionHasErrors('longitude');
        $this->assertDatabaseCount('mobile_emergency_alerts',0);
    }

    public function test_active_website_roles_can_open_the_shared_desktop_report_module(): void
    {
        foreach (['admin', 'official', 'dao', 'resident'] as $role) {
            $user = User::factory()->create([
                'role' => $role, 'is_active' => true, 'status' => true,
                'contact_number' => '09123456789',
            ]);
            $this->actingAs($user)->get(route('distress-signal.create'))
                ->assertOk()->assertViewIs('distress-signal.module')
                ->assertSee('websiteDistressSignalForm')->assertSee($user->name)
                ->assertSee('09123456789');
            $index = match ($role) {
                'admin' => 'admin.mobile-sos.index',
                'official', 'dao' => 'official.mobile-sos.index',
                default => null,
            };
            if ($index !== null) {
                $this->get(route($index))->assertOk()
                    ->assertSee('Report Distress Signal')
                    ->assertSee('data-tn-sos-report', false);
            } else {
                $this->assertContains(['route' => 'resident.mobile-sos.index'],
                    app(\App\Services\SidebarModuleBadgeService::class)->menuRoutesForRole($user));
                $this->get(route('admin.mobile-sos.index'))->assertForbidden();
            }
        }
        $this->assertDatabaseCount('mobile_emergency_alerts', 0);
    }

    public function test_staff_desktop_report_uses_existing_sos_receipt_and_responder_delivery(): void
    {
        $deru = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $official = User::factory()->create(['role'=>'official','is_active'=>true,'status'=>true,'contact_number'=>'09123456789']);
        $this->actingAs($official)->post(route('distress-signal.store'), [
            'submission_token' => (string) \Illuminate\Support\Str::uuid(),
        ])->assertRedirect()->assertSessionHas('success');
        $alert = MobileEmergencyAlert::query()->firstOrFail();
        $this->assertSame($official->id, $alert->user_id);
        $this->assertSame('website', $alert->source);
        $this->assertNull($alert->latitude);
        $this->assertDatabaseHas('notifications', ['user_id'=>$deru->id,'type'=>'mobile_emergency','source_id'=>$alert->id]);
        $this->getJson(route('distress-signal.create', ['receipt_status'=>1]))->assertJsonPath('status','active');
        $this->actingAs($deru)->patch(route('emergency-alerts.acknowledge',$alert))->assertRedirect();
        $this->actingAs($official)->getJson(route('distress-signal.create', ['receipt_status'=>1]))->assertJsonPath('status','acknowledged');
    }

    public function test_sos_uses_updated_account_contact_and_selected_emergency(): void
    {
        foreach (['resident', 'official', 'admin', 'dao'] as $role) {
            $user = User::factory()->create(['role'=>$role,'is_active'=>true,'status'=>true,'contact_number'=>'09123456789']);
            $user->update(['contact_number'=>'+639876543210', 'address'=>'Private registration address test 36']);
            $this->actingAs($user)->get(route('distress-signal.create'))->assertOk()
                ->assertSee('09876543210')->assertDontSee('id="registered_address"', false)->assertDontSee('Private registration address test 36')->assertSee('Medical emergency');
            $this->post(route('distress-signal.store'), ['contact_number'=>'09999999999','emergency_type'=>'medical'])
                ->assertSessionHas('success');
            $alert = MobileEmergencyAlert::query()->where('user_id',$user->id)->firstOrFail();
            $this->assertSame('09876543210', $alert->contact_number);
            $this->assertSame('Medical emergency', $alert->emergency_details);
        }
    }

    public function test_sos_saves_last_known_coordinates_capture_time_and_receipt(): void
    {
        $user = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $epoch = now()->subMinutes(4)->timestamp;
        $this->actingAs($user)->post(route('distress-signal.store'), [
            'emergency_type'=>'fire', 'emergency_details'=>'Near the bridge',
            'latitude'=>11.3889, 'longitude'=>122.685, 'accuracy_meters'=>500,
            'location_source'=>'last_known', 'location_captured_epoch'=>$epoch,
        ])->assertSessionHas('success');
        $alert = MobileEmergencyAlert::query()->firstOrFail();
        $this->assertSame('last_known', $alert->location_source);
        $this->assertSame($epoch, $alert->location_captured_at->timestamp);
        $this->assertEquals(11.3889, $alert->latitude);
        $this->assertEquals(500, $alert->accuracy_meters);
        $this->assertSame("Fire\nNear the bridge", $alert->emergency_details);
        $this->get(route('distress-signal.create', ['receipt'=>1]))->assertOk()->assertSee('Status History')->assertSee('saved-distress-location')
            ->assertDontSee('Saved SOS Location Preview')->assertDontSee('Saved SOS location:')->assertSee('data-latitude="11.3889', false);
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $this->actingAs($admin)->get(route('emergency-alerts.show',$alert))->assertOk()
            ->assertDontSee('Location source')->assertDontSee('Location captured')
            ->assertSee('responder-distress-location')->assertDontSee('Emergency Location Preview')->assertDontSee('View location on map')
            ->assertSee('data-sos-frame', false);
    }

    public function test_expired_cached_location_does_not_prevent_sos(): void
    {
        $user = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $this->actingAs($user)->post(route('distress-signal.store'), [
            'latitude'=>11.3889, 'longitude'=>122.685, 'location_source'=>'last_known',
            'location_captured_epoch'=>now()->subMinutes(16)->timestamp,
        ])->assertSessionHas('success');
        $alert = MobileEmergencyAlert::query()->firstOrFail();
        $this->assertNull($alert->latitude);
        $this->assertNull($alert->location_source);
        $this->assertNull($alert->location_captured_at);
    }

    public function test_unrecognized_emergency_type_is_rejected(): void
    {
        $user = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $this->actingAs($user)->post(route('distress-signal.store'), ['emergency_type'=>'invalid'])
            ->assertSessionHasErrors('emergency_type');
        $this->assertDatabaseCount('mobile_emergency_alerts', 0);
    }

    public function test_shared_sos_map_viewer_supports_standard_and_satellite_without_road_imagery(): void
    {
        $data = [
            'viewerId' => 'test-distress-location',
            'viewerLatitude' => 11.3889,
            'viewerLongitude' => 122.685,
            'viewerAccuracy' => 500,
            'viewerLabel' => 'View location on map',
        ];
        $html = view('distress-signal.location-viewer', $data)->render();
        $this->assertStringContainsString('data-sos-mode="map"', $html);
        $this->assertStringContainsString('data-sos-mode="satellite"', $html);
        $this->assertStringContainsString('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', $html);
        $this->assertStringContainsString('https://services.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', $html);
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringNotContainsString('kartaview', $html);
        $this->assertStringNotContainsString('mapIncidents', $html);
        $this->assertStringNotContainsString('Map tiles are provided externally', $html);
        $this->assertStringNotContainsString('Select Map or Satellite to load the recorded location.', $html);
    }

    public function test_short_sos_reference_and_unified_history_preserve_stored_code(): void
    {
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $alert = MobileEmergencyAlert::query()->create([
            'alert_code'=>'SOS-20261205-000006', 'installation_id'=>'patch21-test', 'request_id'=>'patch21-test',
            'status'=>'acknowledged', 'triggered_at'=>now()->subMinutes(2), 'acknowledged_at'=>now(),
            'acknowledged_by'=>$admin->id, 'latitude'=>11.38, 'longitude'=>122.68,
        ]);
        config(['distress_maps.private_reverse_url'=>'', 'distress_maps.local_index_path'=>null]);
        \Illuminate\Support\Facades\Http::fake();
        $this->actingAs($admin)->get(route('admin.mobile-sos.index'))->assertOk()
            ->assertSee('SOS-'.$alert->id)->assertDontSee('Up to date')->assertSee('aria-label="Delete distress signal"', false);
        $this->get(route('emergency-alerts.show', ['emergencyAlert'=>$alert, 'lookup_address'=>1]))->assertOk()
            ->assertSee('Status History')->assertSee('Acknowledged')->assertSee('aria-label="Location"', false)->assertDontSee('Location Details')
            ->assertSeeInOrder(['aria-label="Report summary"','aria-label="Location"','aria-label="Response"','aria-label="Status history"'], false)
            ->assertSee('data-sos-history-scroll="-1"', false)->assertSee('data-sos-history-scroll="1"', false)
            ->assertSee('Use the recorded pin.')->assertDontSee('Registered address')
            ->assertSee('tn-history-entry', false)->assertSee('data-auto-load="true"', false)
            ->assertDontSee('aria-label="Delete distress signal"', false);
        \Illuminate\Support\Facades\Http::assertNothingSent();
        $this->assertSame('SOS-20261205-000006', $alert->fresh()->alert_code);
    }

    public function test_private_address_lookup_uses_saved_coordinates_only(): void
    {
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $alert = MobileEmergencyAlert::query()->create([
            'alert_code'=>'SOS-20261205-000007', 'installation_id'=>'patch21-address', 'request_id'=>'patch21-address',
            'status'=>'active', 'triggered_at'=>now(), 'latitude'=>11.38, 'longitude'=>122.68, 'accuracy_meters'=>20,
        ]);
        config(['distress_maps.private_reverse_url'=>'https://geocoder.example.test/reverse']);
        \Illuminate\Support\Facades\Http::fake(['https://geocoder.example.test/*'=>\Illuminate\Support\Facades\Http::response(['display_name'=>'Sample road, Dao, Capiz'])]);
        $this->actingAs($admin)->get(route('emergency-alerts.show', $alert))
            ->assertOk()->assertSee('Sample road, Dao, Capiz');
        \Illuminate\Support\Facades\Http::assertSent(fn ($request) => (float) $request['lat'] === 11.38 && (float) $request['lon'] === 122.68);
    }

    public function test_inconsistent_sos_status_times_are_displayed_without_rewriting_history(): void
    {
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $alert = MobileEmergencyAlert::query()->create([
            'alert_code'=>'SOS-TEST-TIMES', 'installation_id'=>'patch22-time', 'request_id'=>'patch22-time',
            'status'=>'resolved', 'triggered_at'=>now()->subMinute(), 'acknowledged_at'=>now()->subMinutes(5),
            'resolved_at'=>now(), 'acknowledged_by'=>$admin->id, 'resolved_by'=>$admin->id,
        ]);
        $before = $alert->fresh()->getRawOriginal();
        $this->actingAs($admin)->get(route('emergency-alerts.show', $alert))->assertOk()
            ->assertDontSee('Recorded timestamps are inconsistent')->assertSee('Time unavailable')
            ->assertSeeInOrder(['data-sos-history-event="resolved"','data-sos-history-event="acknowledged"','data-sos-history-event="reported"'], false)
            ->assertDontSee('aria-label="Delete distress signal"', false)
            ->assertDontSee('responder-distress-location');
        $this->assertSame($before, $alert->fresh()->getRawOriginal());
    }

    public function test_new_report_is_separate_from_private_receipt_and_location_refresh_is_automatic(): void
    {
        $resident = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $other = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $this->actingAs($resident)->post(route('distress-signal.store'), ['emergency_type'=>'medical'])->assertSessionHas('success');
        $alert = MobileEmergencyAlert::query()->firstOrFail();
        $this->get(route('distress-signal.create'))->assertOk()->assertSee('websiteDistressSignalForm')->assertDontSee('View latest SOS status')->assertDontSee('id="distressReceipt"', false)->assertDontSee('Refresh Location');
        $this->get(route('distress-signal.create', ['receipt'=>1,'receipt_id'=>$alert->id]))->assertOk()->assertSee('id="distressReceipt"', false)->assertDontSee('id="websiteDistressSignalForm"', false);
        $this->actingAs($other)->getJson(route('distress-signal.create', ['receipt_status'=>1,'receipt_id'=>$alert->id]))->assertJsonPath('status',null);
    }

    public function test_resident_module_lists_only_own_reports_and_new_sos_has_distinct_token(): void
    {
        $resident = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $other = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $create = route('distress-signal.create');
        $store = route('distress-signal.store');
        $index = route('resident.mobile-sos.index');

        $this->actingAs($resident)->get($index)->assertOk()->assertViewIs('emergency-alerts.index')
            ->assertSee('Report Distress Signal')->assertSee('No distress signals reported yet.')
            ->assertDontSee('id="websiteDistressSignalForm"', false);
        $firstForm = $this->get($create)->assertOk()->assertDontSee('id="distressReceipt"', false);
        $firstToken = $firstForm->viewData('submissionToken');
        $firstPayload = ['submission_token'=>$firstToken, 'emergency_type'=>'medical', 'emergency_details'=>'FIRST PRIVATE TEST SOS'];
        $this->post($store,$firstPayload)->assertSessionHas('success');
        $first = MobileEmergencyAlert::query()->where('user_id',$resident->id)->firstOrFail();
        $this->post($store,$firstPayload)->assertSessionHas('success');
        $this->assertDatabaseCount('mobile_emergency_alerts',1);
        $this->actingAs($admin)->patch(route('emergency-alerts.resolve',$first))->assertRedirect();
        $this->actingAs($other)->post($store,['emergency_type'=>'fire','emergency_details'=>'OTHER PRIVATE TEST SOS'])->assertSessionHas('success');
        $otherAlert = MobileEmergencyAlert::query()->where('user_id',$other->id)->firstOrFail();

        $this->actingAs($resident)->get($index)->assertOk()->assertSee('FIRST PRIVATE TEST SOS')
            ->assertDontSee('OTHER PRIVATE TEST SOS')->assertDontSee('Delete All')
            ->assertDontSee('aria-label="Delete distress signal"', false)->assertDontSee('id="sosLiveStatus"', false);
        $fresh = $this->get($create)->assertOk()->assertSee('id="websiteDistressSignalForm"', false)
            ->assertDontSee('FIRST PRIVATE TEST SOS')->assertDontSee('id="distressReceipt"', false);
        $secondToken = $fresh->viewData('submissionToken');
        $this->assertNotSame($firstToken,$secondToken);
        $this->post($store,['submission_token'=>$secondToken,'emergency_type'=>'accident','emergency_details'=>'SECOND PRIVATE TEST SOS'])->assertSessionHas('success');
        $second = MobileEmergencyAlert::query()->where('user_id',$resident->id)->latest('id')->firstOrFail();
        $this->assertNotSame($first->id,$second->id);
        $this->assertSame('resolved',$first->fresh()->status);
        $this->assertSame('active',$second->status);
        $this->get($index)->assertOk()->assertSee('FIRST PRIVATE TEST SOS')->assertSee('SECOND PRIVATE TEST SOS')->assertDontSee('OTHER PRIVATE TEST SOS');
        $this->get(route('distress-signal.create',['receipt'=>1,'receipt_id'=>$first->id]))->assertOk()->assertSee('Status History')->assertDontSee('id="websiteDistressSignalForm"', false);
        $this->get(route('distress-signal.create',['receipt'=>1,'receipt_id'=>$otherAlert->id]))->assertNotFound();
        $this->get(route('emergency-alerts.show',$otherAlert))->assertForbidden();
        $this->post(route('emergency-alerts.destroy.post',$first))->assertForbidden();
        $this->assertDatabaseCount('mobile_emergency_alerts',3);
    }

    public function test_deru_manages_emergency_types_without_changing_old_reports(): void
    {
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $resident = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $official = User::factory()->create(['role'=>'official','is_active'=>true,'status'=>true]);
        $route = route('admin.mobile-sos.emergency-types');
        $this->actingAs($official)->post($route,['type_action'=>'add','type_label'=>'Gas leak'])->assertForbidden();
        $this->actingAs($admin)->post($route,['type_action'=>'add','type_label'=>'Gas leak'])->assertRedirect();
        $key = array_search('Gas leak', \App\Support\WebsiteEmergencyTypes::options(), true);
        $this->assertIsString($key);
        $this->actingAs($resident)->get(route('distress-signal.create'))->assertOk()->assertSee('Gas leak');
        $this->post(route('distress-signal.store'), ['emergency_type'=>$key])->assertSessionHas('success');
        $alert = MobileEmergencyAlert::query()->firstOrFail();
        $this->actingAs($admin)->post($route,['type_action'=>'remove','type_key'=>$key])->assertRedirect();
        $this->assertArrayNotHasKey($key, \App\Support\WebsiteEmergencyTypes::options());
        $this->assertSame('Gas leak', $alert->fresh()->emergency_details);
        $this->actingAs($resident)->post(route('distress-signal.store'), ['emergency_type'=>$key])->assertSessionHasErrors('emergency_type');
    }

    public function test_acknowledgment_and_resolution_do_not_change_original_trigger_time(): void
    {
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $alert = MobileEmergencyAlert::query()->create(['alert_code'=>'SOS-IMMUTABLE-TEST','installation_id'=>'immutable-test','request_id'=>'immutable-test','status'=>'active','triggered_at'=>now()->subMinutes(10)]);
        $before = $alert->fresh()->getRawOriginal('triggered_at');
        $this->actingAs($admin)->patch(route('emergency-alerts.acknowledge',$alert))->assertRedirect();
        $this->assertSame($before,$alert->fresh()->getRawOriginal('triggered_at'));
        $this->patch(route('emergency-alerts.resolve',$alert))->assertRedirect();
        $this->assertSame($before,$alert->fresh()->getRawOriginal('triggered_at'));
    }

    public function test_sos_emergency_type_manager_is_inside_deru_reporting_page_only(): void
    {
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        $resident = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $official = User::factory()->create(['role'=>'official','is_active'=>true,'status'=>true]);
        $this->actingAs($admin)->get(route('admin.mobile-sos.index'))->assertOk()->assertDontSee('Manage emergency types');
        $this->get(route('distress-signal.create'))->assertOk()->assertSee('Manage emergency types')->assertSee('form="sosTypeAddForm"', false);
        $this->post(route('admin.mobile-sos.emergency-types'), ['type_action'=>'add','type_label'=>'Electrical emergency'])->assertRedirect(route('distress-signal.create'));
        $this->assertDatabaseCount('mobile_emergency_alerts', 0);
        foreach ([$resident,$official] as $user) {
            $this->actingAs($user)->get(route('distress-signal.create'))->assertOk()->assertSee('Electrical emergency')->assertDontSee('Manage emergency types');
        }
    }

    public function test_offline_address_uses_report_coordinates_without_sending_http_requests(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'sos-index-');
        try {
            file_put_contents($path, implode("\n", array_map('json_encode', [
                ['type'=>'way','tags'=>['highway'=>'primary','name'=>'Sample Road'],'geometry'=>[['lat'=>11.38,'lon'=>122.67],['lat'=>11.38,'lon'=>122.69]]],
                ['type'=>'node','tags'=>['place'=>'village','name'=>'Sample Village'],'lat'=>11.381,'lon'=>122.68],
            ])));
            config(['distress_maps.local_index_path'=>$path, 'distress_maps.private_reverse_url'=>'']);
            \Illuminate\Support\Facades\Http::fake();
            $admin = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
            $alert = MobileEmergencyAlert::query()->create(['alert_code'=>'SOS-LOCAL-ADDRESS','installation_id'=>'local-address','request_id'=>'local-address','status'=>'active','triggered_at'=>now(),'latitude'=>11.38,'longitude'=>122.68,'accuracy_meters'=>20]);
            $this->actingAs($admin)->get(route('emergency-alerts.show',$alert))->assertOk()
                ->assertSee('Near Sample Road (mapped road)')->assertDontSee('Sample Village')->assertDontSee('Location source')->assertDontSee('Location captured')->assertDontSee('Estimated accuracy');
            \Illuminate\Support\Facades\Http::assertNothingSent();
            $this->assertNull(\App\Support\DistressAddressLookup::localFind(0,0));
            $alert->forceFill(['accuracy_meters'=>500])->save();
            $this->assertNull(\App\Support\DistressAddressLookup::find($alert->fresh()));
        } finally { @unlink($path); }
    }
    public function test_reporter_selected_pin_and_address_are_saved_without_gps_claim(): void
    {
        $resident = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $this->actingAs($resident)->post(route('distress-signal.store'), [
            'emergency_type'=>'medical','location_source'=>'manual','latitude'=>11.38,'longitude'=>122.68,
            'accuracy_meters'=>500,'reported_location_address'=>'Sample barangay hall',
        ])->assertSessionHas('success');
        $alert = MobileEmergencyAlert::query()->firstOrFail();
        $this->assertSame('manual',$alert->location_source);
        $this->assertNull($alert->accuracy_meters);
        $this->assertSame('Sample barangay hall',$alert->reported_location_address);
        $this->assertSame('Reporter-provided: Sample barangay hall', \App\Support\DistressAddressLookup::find($alert));
    }
    public function test_reporter_avatar_is_scoped_to_authorized_sos_responders(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $resident = User::factory()->create(['role'=>'resident','is_active'=>true,'status'=>true]);
        $resident->forceFill(['profile_photo_path'=>'profile-photos/sos-avatar.png'])->save();
        $official = User::factory()->create(['role'=>'official','is_active'=>true,'status'=>true]);
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true,'status'=>true]);
        \Illuminate\Support\Facades\Storage::disk('local')->put('profile-photos/sos-avatar.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAABQAAAA8CAIAAADpFA0BAAAALUlEQVR4nO3LMQ0AMAgAsDGtKEEOKvHAR9L+jax+W389ZVmWZVmWZVmW5cN5ALztAgh/uxHeAAAAAElFTkSuQmCC'));
        $alert = MobileEmergencyAlert::query()->create(['alert_code'=>'SOS-AVATAR','installation_id'=>'website-user-'.$resident->id,'request_id'=>'avatar-test','user_id'=>$resident->id,'source'=>'website','status'=>'active','triggered_at'=>now(),'latitude'=>11.38,'longitude'=>122.68]);
        $alert->forceFill(['reported_location_address'=>'Sample landmark'])->save();
        $url = route('emergency-alerts.reporter-photo', $alert);
        $this->actingAs($resident)->get($url)->assertForbidden();
        foreach ([$official,$admin] as $actor) {
            $this->actingAs($actor)->get(route('emergency-alerts.show',$alert))->assertOk()->assertSee('Registered account')->assertSee($url)->assertDontSee('Reporter-provided: Sample landmark')->assertSee('Use the recorded pin.');
            $response=$this->get($url)->assertOk()->assertHeader('Content-Type','image/png');
            $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
        }
        $this->actingAs($official)->get(route('users.profile-photo',$resident))->assertForbidden();
        $resident->forceFill(['profile_photo_path'=>null])->save();
        $this->get($url)->assertNotFound();
        $this->get(route('emergency-alerts.show',$alert))->assertOk()->assertSee('Registered account')->assertDontSee($url);
    }

}
