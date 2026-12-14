<?php

namespace App\Http\Controllers;

use App\Models\MobileEmergencyAlert;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\WebsiteEmergencyTypes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Http\Response;

class WebsiteDistressSignalController extends Controller
{

    private function mobileNumber(mixed $value): ?string
    {
        if (! is_scalar($value)) return null;
        $number = preg_replace('/[\s\-\(\)]+/', '', trim((string) $value));
        if (preg_match('/^\+?63(9\d{9})$/', $number, $match)) $number = '0'.$match[1];
        elseif (preg_match('/^9\d{9}$/', $number)) $number = '0'.$number;
        return preg_match('/^09\d{9}$/', $number) ? $number : null;
    }

    private function installationId(Request $request): string
    {
        $user = $request->user();
        return $user instanceof User
            ? 'website-user-'.(int) $user->id
            : 'website-session-'.hash('sha256', $request->session()->getId());
    }

    private function receipt(Request $request): ?MobileEmergencyAlert
    {
        $user = $request->user();
        if ($user instanceof User && $user->isActive() && ($user->isResident() || $user->isAdmin() || $user->isOfficial() || $user->isDeru()) && $request->filled('receipt_id')) {
            $id = $request->input('receipt_id');
            if (is_scalar($id) && ctype_digit((string) $id)) {
                $mobile = MobileEmergencyAlert::query()->whereKey($id)->where('source', 'mobile')->where('user_id', $user->id)
                    ->with(['user:id,name', 'acknowledgedBy:id,name', 'resolvedBy:id,name'])->first();
                if ($mobile) return $mobile;
            }
        }
        $query = MobileEmergencyAlert::query()->where('source', 'website')
            ->where('installation_id', $this->installationId($request));
        if ($user instanceof User) {
            $query->where('user_id', $user->id);
        } else {
            $id = $request->session()->get('website_sos_receipt');
            if (! $id) return null;
            $query->whereKey($id)->whereNull('user_id');
        }
        if ($request->filled('receipt_id')) {
            $id = $request->input('receipt_id');
            if (!is_scalar($id) || !ctype_digit((string) $id)) return null;
            $query->whereKey($id);
        }
        return $query->with(['user:id,name', 'acknowledgedBy:id,name', 'resolvedBy:id,name'])->latest('id')->first();
    }

    public function residentIndex(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isActive() && $user->isResident(), 403);
        $rawName = $request->query('q');
        $name = is_string($rawName) ? mb_substr(trim($rawName), 0, 255) : '';
        $rawStatus = $request->query('status');
        $status = in_array($rawStatus, ['active', 'acknowledged', 'resolved'], true) ? $rawStatus : '';
        $rawField = $request->query('search_field');
        $field = is_string($rawField) && array_key_exists($rawField, MobileEmergencyAlert::SEARCH_FIELDS) ? $rawField : ($name === '' ? 'all' : 'name');
        // Use exactly the same ownership scope as receipt access. Never include another user's alerts.
        $alerts = MobileEmergencyAlert::query()->where('user_id', $user->id)
            ->where(function ($query) use ($request) {
                $query->where('source', 'mobile')->orWhere(function ($website) use ($request) {
                    $website->where('source', 'website')->where('installation_id', $this->installationId($request));
                });
            })
            ->websiteListFilter($name, $status, $field)
            ->with('user:id,name,role')->latest('id')->paginate(20)
            ->appends(array_filter(['q' => $name, 'status' => $status, 'search_field' => $field], fn ($value) => $value !== ''));

        return response()->view('emergency-alerts.index', [
            'alerts' => $alerts, 'residentView' => true,
            'searchName' => $name, 'searchStatus' => $status, 'searchField' => $field, 'searchFields' => MobileEmergencyAlert::SEARCH_FIELDS,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function create(Request $request): Response|JsonResponse
    {
        $user = $request->user();
        $wantsReceipt = $request->boolean('receipt') || $request->boolean('receipt_status');
        $receipt = ($wantsReceipt || !($user instanceof User)) ? $this->receipt($request) : null;
        if ($request->boolean('receipt_status')) {
            if ($request->has('receipt_id') && (string) $receipt?->id !== (string) $request->input('receipt_id')) {
                $receipt = null;
            }
            return response()->json([
                'status' => $receipt?->status,
                'code' => $receipt?->alert_code,
                'history_html' => $receipt ? view('distress-signal.status-history', ['alert' => $receipt])->render() : null,
            ])
                ->header('Cache-Control', 'private, no-store');
        }
        // All active website roles use the same reporting form inside their module.
        $useModule = $user instanceof User && $user->isActive()
            && ($user->isAdmin() || $user->isOfficial() || $user->isResident() || $user->isDeru());

        // An explicitly requested receipt must never silently fall through to a new report.
        if ($request->boolean('receipt') && !$receipt) abort(404);

        return response()->view($useModule ? 'distress-signal.module' : 'distress-signal.public', [
            'registeredUser' => $user instanceof User ? $user : null,
            'receipt' => $request->boolean('receipt') ? $receipt : null,
            'latestReceipt' => $user instanceof User ? null : $receipt,
            'storedPhone' => $this->mobileNumber($user?->contact_number),
            'emergencyTypes' => WebsiteEmergencyTypes::options(),
            'emergencyTypesReady' => $useModule && $user->isAdmin() && WebsiteEmergencyTypes::available(),
            'emergencyAddress' => $request->boolean('receipt') && $receipt
                ? \App\Support\DistressAddressLookup::find($receipt) : null,
            'submissionToken' => (string) Str::uuid(),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function accepted(Request $request, MobileEmergencyAlert $alert): RedirectResponse
    {
        $request->session()->put('website_sos_receipt', $alert->id);
        $hasRecipients = UserNotification::query()->where('type', 'mobile_emergency')
            ->where('source_id', $alert->id)->exists();
        return redirect()->route('distress-signal.create', ['receipt'=>1, 'receipt_id'=>$alert->id])->with('success',
            'Distress signal SOS-'.$alert->id.' recorded. '.($hasRecipients
                ? 'Responder notifications recorded; awaiting acknowledgment.'
                : 'No responder notification is available. Contact an emergency hotline directly.'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Use the current account profile, not stale client-supplied account data.
        $profilePhone = $user instanceof User ? $this->mobileNumber($user->contact_number) : null;
        $rawPhone = $request->input('contact_number');
        $contactNumber = $profilePhone ?? $this->mobileNumber($rawPhone);
        // A missing profile phone never prevents a signed-in user from sending.
        // An explicitly entered invalid number still receives a validation error.
        if ($contactNumber === null && $request->filled('contact_number')) {
            $contactNumber = is_scalar($rawPhone) ? (string) $rawPhone : 'invalid';
        }

        $submittedName = (string) preg_replace(
            '/\s+/u',
            ' ',
            trim(
                (string) $request->input(
                    'reporter_name'
                )
            )
        );

        $reporterName =
            $user instanceof User
                ? trim(
                    (string) $user->name
                )
                : $submittedName;

        $emergencyTypes = WebsiteEmergencyTypes::options();
        $extraDetails = trim((string) $request->input('emergency_details'));
        $request->merge([
            'reporter_name' =>
                $reporterName,

            'contact_number' =>
                $contactNumber,

            'emergency_details' =>
                trim((string) $request->input('emergency_details')) ?: 'Immediate assistance requested. Emergency type not specified.',
        ]);

        $reporterRules =
            $user instanceof User
                ? [
                    'required',
                    'string',
                    'max:255',
                ]
                : [
                    'required',
                    'string',
                    'min:3',
                    'max:255',
                    function (
                        string $attribute,
                        mixed $value,
                        \Closure $fail
                    ): void {
                        $name = (string) preg_replace(
                            '/\s+/u',
                            ' ',
                            trim(
                                (string) $value
                            )
                        );

                        $parts = array_values(
                            array_filter(
                                preg_split(
                                    '/\s+/u',
                                    $name
                                ) ?: []
                            )
                        );

                        if (
                            count($parts) < 2
                        ) {
                            $fail(
                                'Enter the reporter\'s complete name, including at least a first name and last name.'
                            );

                            return;
                        }

                        foreach (
                            $parts
                            as $part
                        ) {
                            if (
                                preg_match(
                                    '/\p{L}/u',
                                    $part
                                ) !== 1
                            ) {
                                $fail(
                                    'Enter a valid complete reporter name.'
                                );

                                return;
                            }
                        }
                    },
                ];

        $validated =
            $request->validate(
                [
                    'reporter_name' =>
                        $reporterRules,

                    'contact_number' => [
                        $user instanceof User ? 'nullable' : 'required',
                        'string',
                        'regex:/^09\d{9}$/',
                    ],

                    'emergency_details' => [
                        'required',
                        'string',
                        'max:1000',
                    ],

                    'emergency_type' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys($emergencyTypes))],
                    'submission_token' => ['nullable', 'uuid'],
                    'location_source' => ['nullable', 'in:current,last_known,manual'],
                    'reported_location_address' => ['nullable', 'string', 'max:300'],
                    'location_captured_epoch' => ['nullable', 'integer', 'min:1', 'max:4102444800'],

                    'latitude' => [
                        'nullable',
                        'required_with:longitude',
                        'numeric',
                        'between:-90,90',
                    ],

                    'longitude' => [
                        'nullable',
                        'required_with:latitude',
                        'numeric',
                        'between:-180,180',
                    ],

                    'accuracy_meters' => [
                        'nullable',
                        'numeric',
                        'min:0',
                        'max:999999.99',
                    ],
                ],
                [
                    'reporter_name.required' =>
                        'Reporter full name is required.',

                    'contact_number.required' =>
                        'Mobile number is required.',

                    'contact_number.regex' =>
                        'Enter a valid Philippine mobile number, such as 09123456789.',

                    'emergency_details.required' =>
                        'Emergency details are unavailable.',

                    'emergency_details.min' =>
                        'Emergency details must contain at least 3 characters.',

                    'latitude.required_with' =>
                        'Both coordinates must be present, or both omitted.',

                    'longitude.required_with' =>
                        'Both coordinates must be present, or both omitted.',
                ]
            );

        if (isset($validated['emergency_type'])) {
            $type = $emergencyTypes[$validated['emergency_type']];
            $extra = $extraDetails;
            $validated['emergency_details'] = Str::limit($type.($extra !== '' ? "\n".$extra : ''), 1000, '');
        }

        // Capture time is device-reported, not a server-verified GPS measurement.
        $capturedAt = null;
        $locationSource = null;
        if (isset($validated['latitude'], $validated['longitude'])) {
            $locationSource = $validated['location_source'] ?? 'current';
            $epoch = $validated['location_captured_epoch'] ?? null;
            $age = $epoch === null ? null : now()->timestamp - (int) $epoch;
            if ($locationSource === 'manual') {
                // User-selected map position, not a GPS fix. Never claim GPS accuracy.
                unset($validated['accuracy_meters']);
            } elseif (
                $locationSource !== 'current' || $age === null || $age > 60 || $age < -60
                || (float) ($validated['accuracy_meters'] ?? 0) <= 0
                || (float) $validated['accuracy_meters'] > 100
            ) {
                // Allow 30 s for transit after the 30 s browser window. Older forms may
                // still post a coarse fix. Keep the SOS and landmark without a false pin.
                unset($validated['latitude'], $validated['longitude'], $validated['accuracy_meters']);
                $locationSource = null;
            } elseif ($age !== null) {
                $capturedAt = \Illuminate\Support\Carbon::createFromTimestamp((int) $epoch, config('app.timezone'));
                if ($age > 30) $locationSource = 'last_known';
            }
        }

        $reportedAddress = trim((string) ($validated['reported_location_address'] ?? ''));
        $hasAddressColumn = Schema::hasColumn('mobile_emergency_alerts', 'reported_location_address');
        // Older mobile clients also read emergency_details; make manually supplied location explicit.
        $locationNotes = [];
        if ($locationSource === 'manual') $locationNotes[] = 'Reporter-selected map pin (not GPS).';
        if ($reportedAddress !== '') $locationNotes[] = 'Reported emergency address: '.$reportedAddress;
        if ($locationNotes) $validated['emergency_details'] = Str::limit(implode("\n", $locationNotes)."\n".$validated['emergency_details'], 1000, '');
        $installationId = $this->installationId($request);
        $requestId = 'website-'.hash('sha256', $installationId.'|'.($validated['submission_token'] ?? Str::uuid()));
        $existing = MobileEmergencyAlert::query()->where('request_id', $requestId)
            ->where('installation_id', $installationId)->where('source', 'website')->first();
        if ($existing) return $this->accepted($request, $existing);

        $identityKey = $user instanceof User ? 'user:'.(int) $user->id : 'guest:'.hash('sha256', (string) $request->ip());
        $rateKey = 'website-sos|'.$identityKey;
        if (RateLimiter::tooManyAttempts($rateKey, 6)) {
            return back()->withInput()->withErrors(['emergency_details' =>
                'Too many distress signals submitted recently. Contact an emergency hotline directly.']);
        }
        try {
            $alert =
            DB::transaction(
                function () use (
                    $request,
                    $validated,
                    $user,
                    $installationId,
                    $requestId,
                    $locationSource,
                    $capturedAt,
                    $reportedAddress,
                    $hasAddressColumn
                ): MobileEmergencyAlert {
                    $alert =
                        MobileEmergencyAlert::query()
                            ->create([
                                'alert_code' =>
                                    'TMP-'
                                    . Str::random(
                                        20
                                    ),

                                'device_id' =>
                                    null,

                                'user_id' =>
                                    $user instanceof User
                                        ? (int) $user->id
                                        : null,

                                'reporter_name' =>
                                    $validated[
                                        'reporter_name'
                                    ],

                                'installation_id' =>
                                    $installationId,

                                'request_id' =>
                                    $requestId,

                                'status' =>
                                    'active',

                                'emergency_details' =>
                                    $validated[
                                        'emergency_details'
                                    ],

                                'contact_number' =>
                                    $validated['contact_number'] ?? null,

                                'latitude' =>
                                    $validated['latitude'] ?? null,

                                'longitude' =>
                                    $validated['longitude'] ?? null,

                                'accuracy_meters' =>
                                    isset($validated['latitude'], $validated['longitude']) ? ($validated['accuracy_meters'] ?? null) : null,

                                'location_source' => $locationSource,

                                'source' =>
                                    'website',

                                'ip_hash' =>
                                    $request->ip()
                                        ? hash(
                                            'sha256',
                                            (string) $request->ip()
                                        )
                                        : null,

                                'user_agent_hash' =>
                                    $request->userAgent()
                                        ? hash(
                                            'sha256',
                                            (string) $request->userAgent()
                                        )
                                        : null,

                                'triggered_at' =>
                                    now(),
                            ]);

                    if ($hasAddressColumn && $reportedAddress !== '') {
                        $alert->forceFill(['reported_location_address' => $reportedAddress]);
                    }
                    // Additive migration; older deployments can still accept SOS before it runs.
                    if ($capturedAt !== null && Schema::hasColumn('mobile_emergency_alerts', 'location_captured_at')) {
                        $alert->forceFill(['location_captured_at' => $capturedAt]);
                    }
                    $alert->forceFill([
                        'alert_code' =>
                            'SOS-'
                            . now()->format(
                                'Ymd'
                            )
                            . '-'
                            . str_pad(
                                (string) $alert->id,
                                6,
                                '0',
                                STR_PAD_LEFT
                            ),
                    ])->save();

                    $recipientIds =
                        User::query()
                            ->whereIn(
                                'role',
                                [
                                    'admin',
                                    'deru',
                                    'official',
                                    'dao',
                                ]
                            )
                            ->when(
                                Schema::hasColumn(
                                    'users',
                                    'is_active'
                                ),
                                function (
                                    Builder $query
                                ): void {
                                    $query->where(
                                        'is_active',
                                        true
                                    );
                                }
                            )
                            ->pluck(
                                'id'
                            )
                            ->filter()
                            ->unique()
                            ->values();

                    $summary =
                        Str::limit(
                            (string) $alert
                                ->emergency_details,
                            120
                        );

                    foreach (
                        $recipientIds
                        as $recipientId
                    ) {
                        UserNotification::query()
                            ->create([
                                'user_id' =>
                                    (int) $recipientId,

                                'type' =>
                                    'mobile_emergency',

                                'source_id' =>
                                    (int) $alert->id,

                                'title' =>
                                    'URGENT: Website Distress Signal',

                                'message' =>
                                    $alert->alert_code
                                    . ' from '
                                    . $alert->display_name
                                    . ': '
                                    . $summary
                                    . ' Mobile: '
                                    . ($alert->contact_number ?: 'Not provided')
                                    . '.',

                                'is_read' =>
                                    false,

                                'read_at' =>
                                    null,
                            ]);
                    }

                    return $alert;
                }
            );

        } catch (QueryException $exception) {
            // Unique request_id also covers simultaneous retries. Do not swallow unrelated database failures.
            $existing = MobileEmergencyAlert::query()->where('request_id', $requestId)
                ->where('installation_id', $installationId)->where('source', 'website')->first();
            if (! $existing) throw $exception;
            return $this->accepted($request, $existing);
        }
        RateLimiter::hit($rateKey, 60);
        return $this->accepted($request, $alert);
    }
}
