<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MobileEmergencyAlert;
use App\Models\MobileEmergencyDevice;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use App\Support\WebsiteEmergencyTypes;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class EmergencySosController extends Controller
{
    public function types(): JsonResponse
    {
        return response()->json(['data' => (object) WebsiteEmergencyTypes::options()]);
    }

    public function store(Request $request): JsonResponse
    {
        $contactNumber = (string) preg_replace(
            '/[\s\-\(\)]+/',
            '',
            trim((string) $request->input('contact_number'))
        );

        if (Str::startsWith($contactNumber, '+63')) {
            $contactNumber = '0'.substr($contactNumber, 3);
        }

        $request->merge([
            'request_id' => trim((string) $request->input('request_id')),
            'installation_id' => trim((string) $request->input('installation_id')),
            'emergency_details' => trim((string) $request->input('emergency_details')),
            'contact_number' => $contactNumber,
            'location_source' => strtolower(trim((string) $request->input('location_source'))),
        ]);

        $validated = $request->validate([
            'request_id' => ['required', 'string', 'max:120'],
            'installation_id' => ['required', 'string', 'max:120'],
            'emergency_token' => ['nullable', 'string', 'max:255'],
            'name' => ['nullable', 'string', 'min:2', 'max:120'],
            'emergency_details' => ['required_without:emergency_type', 'nullable', 'string', 'min:3', 'max:1000'],
            'contact_number' => [
                'required',
                'string',
                'regex:/^09\d{9}$/',
            ],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_meters' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'location_source' => ['required', 'string', 'in:current,last_known'],
            'emergency_type' => ['nullable', 'string', Rule::in(array_keys(WebsiteEmergencyTypes::options()))],
            'reported_location_address' => ['nullable', 'string', 'max:300'],
            'location_captured_epoch' => ['nullable', 'integer', 'min:1'],
        ], [
            'emergency_details.required' => 'Describe the emergency before sending the distress signal.',
            'emergency_details.min' => 'Emergency details must contain at least 3 characters.',
            'contact_number.required' => 'Mobile number is required.',
            'contact_number.regex' => 'Enter a valid Philippine mobile number, such as 09123456789.',
            'latitude.required' => 'A current or last-known device location is required.',
            'longitude.required' => 'A current or last-known device location is required.',
            'location_source.required' => 'Location source is required.',
            'location_source.in' => 'Location source must be current or last_known.',
        ]);

        if (isset($validated['emergency_type'])) {
            $label = WebsiteEmergencyTypes::options()[$validated['emergency_type']] ?? null;
            if ($label !== null) {
                $details = trim((string) ($validated['emergency_details'] ?? ''));
                $validated['emergency_details'] = Str::limit($details === '' ? $label : $label."\n".$details, 1000, '');
            }
        }
        $capturedAt = null;
        if (isset($validated['location_captured_epoch'])) {
            $epoch = (int) $validated['location_captured_epoch'];
            if ($epoch <= now()->timestamp + 60) {
                $capturedAt = \Illuminate\Support\Carbon::createFromTimestamp($epoch, config('app.timezone'));
                if (now()->timestamp - $epoch > 30) {
                    $validated['location_source'] = 'last_known';
                }
            }
        }
        $reportedAddress = trim((string) ($validated['reported_location_address'] ?? ''));
        if ($reportedAddress !== '') {
            $validated['emergency_details'] = Str::limit('Reported emergency address: '.$reportedAddress."\n".$validated['emergency_details'], 1000, '');
        }

        $requestId = $validated['request_id'];
        $installationId = $validated['installation_id'];

        // A second, IP-scoped limiter cannot be evaded by changing the
        // client-supplied installation_id. Keep the public SOS endpoint open.
        $originKey = 'mobile-sos-origin|'.hash('sha256', (string) ($request->ip() ?? 'unknown'));
        if (RateLimiter::tooManyAttempts($originKey, 30)) {
            $retry = RateLimiter::availableIn($originKey);
            return response()->json([
                'message' => 'Too many emergency submissions. If this is urgent, call the emergency hotline.',
                'retry_after' => $retry,
            ], 429, ['Retry-After' => (string) $retry]);
        }
        RateLimiter::hit($originKey, 60);

        $existing = MobileEmergencyAlert::query()
            ->where('request_id', $requestId)
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'Distress signal already received.',
                'data' => $this->duplicateReceipt(),
            ]);
        }

        $rateKey = 'mobile-sos|'.hash(
            'sha256',
            $installationId.'|'.($request->ip() ?? 'unknown')
        );

        if (RateLimiter::tooManyAttempts($rateKey, 6)) {
            $seconds = RateLimiter::availableIn($rateKey);

            return response()->json([
                'message' => 'Too many emergency requests from this device. If this is a real emergency, contact the listed emergency hotline directly.',
                'retry_after' => $seconds,
            ], 429, [
                'Retry-After' => (string) $seconds,
            ]);
        }

        RateLimiter::hit($rateKey, 60);

        $device = $this->resolveDevice(
            $installationId,
            $validated['emergency_token'] ?? null
        );
        // A valid mobile bearer identifies the current account, even if this
        // installation was previously enrolled by another household member.
        $authenticated = $request->bearerToken() ? auth('sanctum')->user() : null;
        $authenticated = $authenticated instanceof User
            && $authenticated->isActive()
            && $authenticated->currentAccessToken() instanceof \Laravel\Sanctum\PersonalAccessToken
            && $authenticated->tokenCan('mobile') ? $authenticated : null;
        if ($request->bearerToken() && (! $authenticated || (int) $device?->user_id !== (int) $authenticated->id)) {
            $device = null;
        }
        $reporterId = $authenticated?->id ?? $device?->user_id;
        $reporterName = $authenticated?->name ?? trim((string) ($validated['name'] ?? ''));


        $recentDuplicate = MobileEmergencyAlert::query()
            ->where('installation_id', $installationId)
            // Do not suppress a different person's emergency merely because
            // someone reused the public, client-supplied installation ID.
            ->where('contact_number', $validated['contact_number'])
            ->where('emergency_details', $validated['emergency_details'])
            ->where('status', 'active')
            ->where('triggered_at', '>=', now()->subSeconds(30))
            ->latest('id')
            ->first();

        if ($recentDuplicate) {
            return response()->json([
                'message' => 'An active distress signal from this device was already received moments ago.',
                'data' => $this->duplicateReceipt(),
            ]);
        }

        $alert = DB::transaction(function () use (
            $request,
            $validated,
            $requestId,
            $installationId,
            $device,
            $reporterId,
            $reporterName,
            $capturedAt,
            $reportedAddress
        ): MobileEmergencyAlert {
            $alert = MobileEmergencyAlert::query()->create([
                'alert_code' => 'TMP-'.Str::random(20),
                'device_id' => $device?->id,
                'user_id' => $reporterId,
                'reporter_name' => $reporterName !== '' ? $reporterName : null,
                'installation_id' => $installationId,
                'request_id' => $requestId,
                'status' => 'active',
                'emergency_details' => $validated['emergency_details'],
                'contact_number' => $validated['contact_number'],
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'accuracy_meters' => $validated['accuracy_meters'] ?? null,
                'location_source' => $validated['location_source'],
                'source' => 'mobile',
                'ip_hash' => $request->ip()
                    ? hash('sha256', (string) $request->ip())
                    : null,
                'user_agent_hash' => $request->userAgent()
                    ? hash('sha256', (string) $request->userAgent())
                    : null,
                'triggered_at' => now(),
            ]);

            if ($reportedAddress !== '' && Schema::hasColumn('mobile_emergency_alerts', 'reported_location_address')) {
                $alert->forceFill(['reported_location_address' => $reportedAddress]);
            }
            if ($capturedAt !== null && Schema::hasColumn('mobile_emergency_alerts', 'location_captured_at')) {
                $alert->forceFill(['location_captured_at' => $capturedAt]);
            }
            $alert->forceFill([
                'alert_code' => 'SOS-'.now()->format('Ymd').'-'.str_pad((string) $alert->id, 6, '0', STR_PAD_LEFT),
            ])->save();

            $alert->load('user');

            $recipientIds = User::query()
                ->where('is_active', true)
                ->whereIn('role', ['admin', 'official', 'dao', 'deru'])
                ->pluck('id');

            $identity = $alert->display_name;
            $summary = Str::limit($alert->emergency_details, 120);

            foreach ($recipientIds as $recipientId) {
                UserNotification::query()->create([
                    'user_id' => $recipientId,
                    'type' => 'mobile_emergency',
                    'source_id' => $alert->id,
                    'title' => 'URGENT: Distress Signal',
                    'message' => "{$alert->alert_code} from {$identity}: {$summary} Mobile: {$alert->contact_number}.",
                    'is_read' => false,
                ]);
            }

            return $alert;
        });

        if ($device) {
            $device->forceFill(['last_seen_at' => now()])->save();
        }

        return response()->json([
            'message' => 'Distress signal sent successfully.',
            'data' => $this->alertPayload($alert),
        ], 201);
    }

    /**
     * Duplicates are acknowledgement-only. Caller-controlled request and
     * installation IDs are not authentication credentials, so never disclose
     * another dispatch's contact information, narrative, or GPS position.
     */
    private function duplicateReceipt(): array
    {
        return ['received' => true];
    }

    private function resolveDevice(
        string $installationId,
        ?string $plainToken
    ): ?MobileEmergencyDevice {
        if (! $plainToken) {
            return null;
        }

        return MobileEmergencyDevice::query()
            ->where('installation_id', $installationId)
            ->where('token_hash', hash('sha256', $plainToken))
            ->whereNull('revoked_at')
            ->first();
    }

    private function alertPayload(MobileEmergencyAlert $alert): array
    {
        $alert->loadMissing('user');

        return [
            'id' => $alert->id,
            'alert_code' => $alert->alert_code,
            'status' => $alert->status,
            'identified' => $alert->user_id !== null,
            'display_name' => $alert->display_name,
            'emergency_details' => $alert->emergency_details,
            'contact_number' => $alert->contact_number,
            'latitude' => $alert->latitude,
            'longitude' => $alert->longitude,
            'accuracy_meters' => $alert->accuracy_meters,
            'location_source' => $alert->location_source,
            'triggered_at' => $alert->triggered_at?->toIso8601String(),
            'location_captured_at' => $alert->location_captured_at?->toIso8601String(),
            'reported_location_address' => $alert->reported_location_address,
        ];
    }
}
