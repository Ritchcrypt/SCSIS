<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RecordsOperationalActivity;
use App\Models\Employee;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\IncidentEscalation;
use App\Models\IncidentMessage;
use App\Models\IncidentStatusHistory;
use App\Models\Status;
use App\Models\User;
use App\Models\UserNotification;
use App\Rules\SecureUploadedFile;
use App\Services\SecureUploadService;
use App\Support\SafeDatabaseIdentifier;
use App\Support\SqlLikePattern;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class IncidentController extends Controller
{
    use RecordsOperationalActivity;

    public function __construct(
        private readonly SecureUploadService $secureUploads
    ) {
    }

    public function destroy(
        Request $request,
        Incident $incident
    ): RedirectResponse {
        Gate::authorize('delete', $incident);

        $auditMetadata = [
            'incident_id' => (int) $incident->id,
            'incident_code' => $incident->incident_code,
            'priority' => $incident->priority,
            'status_id' => $incident->status_id,
        ];

        /*
        |--------------------------------------------------------------------------
        | Commit database deletion before deleting physical files
        |--------------------------------------------------------------------------
        |
        | Filesystem operations do not participate in database rollbacks. File
        | paths are collected first, database rows are deleted transactionally,
        | then physical files are removed only after the transaction commits.
        |
        */

        $filePaths = $this->incidentRelatedFilePaths(
            (int) $incident->id
        );

        DB::transaction(function () use ($incident): void {
            $this->deleteIncidentRelatedRows(
                (int) $incident->id
            );

            $incident->delete();
        });

        $this->secureUploads->deleteMany(
            $filePaths,
            [
                'incidents/evidence',
            ]
        );

        $this->recordOperationalActivity(
            event: 'incident.deleted',
            category: 'incident',
            description: 'An incident record was deleted.',
            metadata: $auditMetadata,
            request: $request,
        );

        return redirect()
            ->route('admin.incidents.index')
            ->with('success', 'Incident deleted successfully.');
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Incident::class);

        $user = $request->user();

        $search = SqlLikePattern::normalize(
            $request->query('search')
        );

        $searchPattern = SqlLikePattern::contains(
            $search
        );

        $query = Incident::query()
            ->with([
                'barangay',
                'category',
                'currentStatus',
                'location',
                'reporter',
                'resident.user',
                'assignedTanod.user',
            ])
            ->when($user->isTanod(), function ($query) use ($user) {
                $employeeId = $user->employee?->id;

                if ($employeeId) {
                    $query->where('assigned_to', $employeeId);
                } else {
                    $query->whereRaw('1 = 0');
                }
            })
            ->when($user->isResident(), function ($query) use ($user) {
                $this->applyResidentIncidentOwnerFilter($query, (int) $user->id);
            })
            ->when(
                $searchPattern !== null,
                function ($query) use ($searchPattern): void {
                    $query->where(
                        function ($searchQuery) use ($searchPattern): void {
                            SqlLikePattern::whereContains(
                                $searchQuery,
                                'incident_title',
                                $searchPattern
                            );

                            SqlLikePattern::orWhereContains(
                                $searchQuery,
                                'incident_description',
                                $searchPattern
                            );

                            \App\Support\WebsiteIncidentSearch::addColumns($searchQuery, $searchPattern);

                            $searchQuery->orWhereHas(
                                'barangay',
                                function ($barangayQuery) use ($searchPattern): void {
                                    SqlLikePattern::whereContains(
                                        $barangayQuery,
                                        'barangay_name',
                                        $searchPattern
                                    );
                                }
                            );

                            $searchQuery->orWhereHas(
                                'category',
                                function ($categoryQuery) use ($searchPattern): void {
                                    SqlLikePattern::whereContains(
                                        $categoryQuery,
                                        'category_name',
                                        $searchPattern
                                    );
                                }
                            );

                            $searchQuery->orWhereHas(
                                'currentStatus',
                                function ($statusQuery) use ($searchPattern): void {
                                    SqlLikePattern::whereContains(
                                        $statusQuery,
                                        'status_name',
                                        $searchPattern
                                    );
                                }
                            );
                        }
                    );
                }
            )
            ->when(
                $request->filled('type') && $request->string('type')->toString() !== 'all',
                function ($query) use ($request) {
                    $query->where('category_id', $request->integer('type'));
                }
            )
            ->when(
                $request->filled('status') && $request->string('status')->toString() !== 'all',
                function ($query) use ($request) {
                    $query->whereIn('status_id', Status::filterIds($request->integer('status')));
                }
            )
            ->when(
                $request->filled('severity') && $request->string('severity')->toString() !== 'all',
                function ($query) use ($request) {
                    $severity = $request->string('severity')->toString();
                    if ($severity === 'pending_assessment' && Schema::hasColumn('incidents', 'severity_needs_assessment')) {
                        $query->where('severity_needs_assessment', true);
                    } else {
                        $query->where('priority', $severity);
                        if (Schema::hasColumn('incidents', 'severity_needs_assessment')) {
                            $query->where(function ($q) { $q->where('severity_needs_assessment', false)->orWhereNull('severity_needs_assessment'); });
                        }
                    }
                }
            );

        if (Schema::hasColumn('incidents', 'incident_datetime')) {
            $query->orderByDesc('incident_datetime');
        }

        $incidents = $query
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        $categories = IncidentCategory::active()
            ->orderBy('category_name')
            ->get();

        $statuses = Status::active()
            ->selectable()
            ->ordered()
            ->get();

        return view('incidents.index', [
            'incidents' => $incidents,
            'categories' => $categories,
            'statuses' => $statuses,
            'severityOptions' => $this->severityOptions(),
            'filters' => [
                'search' => $search ?? '',
                'type' => $request->query('type', 'all'),
                'status' => $request->query('status', 'all'),
                'severity' => $request->query('severity', 'all'),
            ],
        ]);
    }

    public function show(Request $request, Incident $incident): View
    {
        Gate::authorize('view', $incident);

        $incident->load([
            'barangay',
            'category',
            'currentStatus',
            'location',
            'reporter',
            'resident.user',
            'assignedTanod.user',
            'evidence.uploader',
            'evidences.uploader',
            'attachments.uploader',
            'statusHistory.status',
            'statusHistory.updatedBy',
            'statusHistories.status',
            'statusHistories.updatedBy',
            'escalations.escalatedBy',
            'messages.user',
        ]);
$statuses = Status::active()
            ->selectable()
            ->ordered()
            ->get();

        $tanods = ($request->user()->isAdmin() || $request->user()->isOfficial() || $request->user()->isDeru())
            ? \App\Services\OfficialRosterService::assignableResponders($request->user()->isDeru())
                ->with('user')
                ->orderBy('id')
                ->get()
            : collect();

        $responderDuty = app(\App\Services\OfficialRosterService::class)->dutyMap($tanods->pluck('user_id')->all());
        $tanods = $tanods->sortByDesc(fn ($employee) => (bool) $responderDuty->get($employee->user_id, false))->values();

        return view('incidents.show', [
            'responderDuty' => $responderDuty,
            'incident' => $incident,
            'statuses' => $statuses,
            'tanods' => $tanods,
            'responders' => $tanods,
            'severityOptions' => $this->severityOptions(),
            'agencyOptions' => $this->agencyOptions(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Incident::class);

        $categories = IncidentCategory::active()
            ->orderBy('category_name')
            ->get();

        $barangays = Schema::hasTable('barangays')
            ? DB::table('barangays')->orderBy('barangay_name')->get()
            : collect();

        return view('incidents.create', [
            'categories' => $categories,
            'barangays' => $barangays,
            'severityOptions' => $this->severityOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Incident::class);

        $user = $request->user();

        $canAssessSeverity = $user->isAdmin();

        $validated = $request->validate([
            'incident_description' => ['required', 'string', 'max:3000'],
            'category_id' => [
                'required',
                'integer',
                Rule::exists(
                    'incident_categories',
                    'id'
                )->where(
                    fn ($query) => $query->where(
                        'is_active',
                        true
                    )
                ),
            ],
            'barangay_id' => ['required', 'exists:barangays,id'],
            'priority' => $canAssessSeverity
                ? ['nullable', Rule::in(array_keys($this->severityOptions()))]
                : ['prohibited'],
            'location_address' => ['nullable', 'string', 'max:500'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'evidence' => ['nullable', 'array', 'max:5'],
            'evidence.*' => [
                'nullable',
                'file',
                new SecureUploadedFile('incident_evidence', website: true),
            ],
        ], [
            'category_id.required' => 'Please select an incident category.',
            'barangay_id.required' => 'Please select a barangay.',
            'priority.required' => 'Please select a severity level.',
            'evidence.*.mimes' => 'Evidence files must be JPG, JPEG, PNG, WEBP, or PDF.',
            'evidence.*.max' => 'Each evidence file must not exceed 20 MB.',
        ]);


        if (blank($validated['location_address'] ?? null)) {
            $barangay = DB::table('barangays')->where('id', $validated['barangay_id'])->first();
            if (! $barangay) {
                throw ValidationException::withMessages(['barangay_id' => 'Please select a valid barangay.']);
            }
            $barangayName = $barangay->barangay_name ?? $barangay->name ?? 'Barangay';
            $validated['location_address'] = sprintf(
                '%s, Dao, Capiz',
                mb_substr($barangayName, 0, 100)
            );
        }

        $validated['_severity_assessed'] =
            $canAssessSeverity
            && ! empty(
                $validated['priority']
                ?? null
            );

        $validated['_stored_priority'] =
            $validated['_severity_assessed']
                ? $validated['priority']
                : 'low';
$initialStatus = Status::query()
            ->active()
            ->whereRaw('LOWER(status_name) = ?', ['reported'])
            ->first();

        if (! $initialStatus) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    'Incident status configuration is unavailable. Please contact Admin.'
                );
        }

        $incident = null;
$storedEvidencePaths = [];

try {
    DB::transaction(function () use (
        $request,
        $validated,
        $initialStatus,
        &$incident,
        &$storedEvidencePaths
    ): void {
        $incident = new Incident();

        $this->attachIncidentOwner($incident, $request);

        if (Schema::hasColumn('incidents', 'incident_code')) {
            $incident->incident_code = null;
        }

        if (Schema::hasColumn('incidents', 'category_id')) {
            $incident->category_id = $validated['category_id'];
        }

        $selectedCategory = IncidentCategory::find(
            $validated['category_id']
        );

        $selectedCategoryName = $selectedCategory?->category_name
            ?? $selectedCategory?->name
            ?? null;

        if ($selectedCategoryName) {
            if (Schema::hasColumn('incidents', 'type')) {
                $incident->type = $selectedCategoryName;
            }

            if (Schema::hasColumn('incidents', 'incident_type')) {
                $incident->incident_type = $selectedCategoryName;
            }

            if (Schema::hasColumn('incidents', 'category_name')) {
                $incident->category_name = $selectedCategoryName;
            }
        }

        if (Schema::hasColumn('incidents', 'barangay_id')) {
            $incident->barangay_id = $validated['barangay_id'];
        }

        if (Schema::hasColumn('incidents', 'status_id')) {
            $incident->status_id = $initialStatus->id;
        }

        if (Schema::hasColumn('incidents', 'status')) {
            $incident->status = $initialStatus->status_name ?? 'pending';
        }

        $generatedIncidentTitle =
            $selectedCategoryName
            ?: 'Incident';

        if (Schema::hasColumn('incidents', 'incident_title')) {
            $incident->incident_title =
                $generatedIncidentTitle;
        }

        if (Schema::hasColumn('incidents', 'title')) {
            $incident->title =
                $generatedIncidentTitle;
        }

        if (Schema::hasColumn('incidents', 'incident_description')) {
            $incident->incident_description =
                $validated['incident_description'];
        }

        if (Schema::hasColumn('incidents', 'description')) {
            $incident->description =
                $validated['incident_description'];
        }

        if (Schema::hasColumn('incidents', 'priority')) {
            $incident->priority =
                $validated['_stored_priority'];
        }

        if (
            Schema::hasColumn(
                'incidents',
                'severity_needs_assessment'
            )
        ) {
            $incident->severity_needs_assessment =
                ! $validated['_severity_assessed'];
        }

        if (
            Schema::hasColumn(
                'incidents',
                'severity_assessed_by'
            )
        ) {
            $incident->severity_assessed_by =
                $validated['_severity_assessed']
                    ? $request->user()->id
                    : null;
        }

        if (
            Schema::hasColumn(
                'incidents',
                'severity_assessed_at'
            )
        ) {
            $incident->severity_assessed_at =
                $validated['_severity_assessed']
                    ? now()
                    : null;
        }

        if (Schema::hasColumn('incidents', 'incident_datetime')) {
            $incident->incident_datetime = now();
        }

        if (Schema::hasColumn('incidents', 'reported_at')) {
            $incident->reported_at = now();
        }

        if (Schema::hasColumn('incidents', 'assigned_to')) {
            $incident->assigned_to = null;
        }

        $incident->save();

        $this->storeIncidentLocation(
            $incident,
            $validated
        );

        $this->storeIncidentEvidence(
            $request,
            $incident,
            $storedEvidencePaths
        );

        IncidentStatusHistory::create([
            'incident_id' => $incident->id,
            'status_id' => $initialStatus->id,
            'updated_by' => $request->user()->id,
            'remarks' => 'Incident report submitted.',
            'status_changed_at' => now(),
        ]);

        $this->notifyIncidentCreated($incident);

    });
} catch (Throwable $exception) {
    $this->secureUploads->deleteMany(
        $storedEvidencePaths,
        [
            'incidents/evidence',
        ]
    );

    throw $exception;
}

/*
|--------------------------------------------------------------------------
| Incident creation integrity check
|--------------------------------------------------------------------------
|
| The transaction above must produce a persisted Incident model. This
| explicit guard also tells static analysis tools that $incident cannot
| be null below this point.
|
*/
if (! $incident instanceof Incident || ! $incident->exists) {
    throw new \RuntimeException(
        'Incident creation completed without a persisted incident record.'
    );
}

$this->recordOperationalActivity(
    event: 'incident.created',
    category: 'incident',
    description: 'An incident report was created.',
    metadata: [
        'incident_id' => (int) $incident->id,
        'incident_code' => $incident->incident_code,
        'category_id' => $incident->category_id,
        'barangay_id' => $incident->barangay_id,
        'priority' => $incident->priority,
        'status_id' => $incident->status_id,
        'evidence_attached' => $request->hasFile('evidence'),
    ],
    request: $request,
);


        $showRoute = match ($user->role) {
            'deru' => 'deru.incidents.show',
            'resident' => Route::has('resident.incidents.show') ? 'resident.incidents.show' : null,
            'admin' => Route::has('admin.incidents.show') ? 'admin.incidents.show' : null,
            'official', 'dao' => Route::has('official.incidents.show') ? 'official.incidents.show' : null,
            default => null,
        };

        if ($showRoute) {
            return redirect()
                ->route($showRoute, $incident)
                ->with('success', 'Incident report submitted successfully.');
        }

        return redirect()
            ->route('dashboard')
            ->with('success', 'Incident report submitted successfully.');
    }

    public function updateStatus(
        Request $request,
        Incident $incident
    ): RedirectResponse {
        Gate::authorize('update', $incident);

        $keepCurrentStatus = $request->input('status_id') === 'keep';
        if ($keepCurrentStatus) {
            $request->merge(['status_id' => $incident->status_id]);
        }
        $user = $request->user();

        $canAssessSeverity = $user->isAdmin();

        $rules = [
            'status_id' => [
                'required',
                'integer',
                Rule::exists(
                    'statuses',
                    'id'
                )->where(
                    fn ($query) => $query->where(
                        'is_active',
                        true
                    )
                ),
            ],
            'remarks' => [
                'nullable',
                'string',
                'max:3000',
            ],
        ];

        if ($request->input('assigned_to') === 'keep') {
            $request->request->remove('assigned_to');
        }
        if ($user->isAdmin() || $user->isOfficial() || $user->isDeru()) {
            $rules['assigned_to'] = [
                'nullable',
                'integer',
                Rule::exists('employees', 'id'),
            ];
        }

                $rules['priority'] =
            $canAssessSeverity
                ? [
                    'nullable',
                    Rule::in(
                        array_keys(
                            $this->severityOptions()
                        )
                    ),
                ]
                : ['prohibited'];
$validated = $request->validate($rules);
        $validated['_severity_submitted'] =
            $canAssessSeverity
            && ! empty(
                $validated['priority']
                ?? null
            );

        $status = Status::query()
            ->active()
            ->findOrFail(
                (int) $validated['status_id']
            );

        if (! $keepCurrentStatus && strcasecmp(trim((string) $status->getRawOriginal('status_name')), 'Closed') === 0) {
            throw ValidationException::withMessages(['status_id' => 'Select Resolved instead of Closed.']);
        }

        if (! $keepCurrentStatus && strcasecmp(trim((string) $status->status_name), 'Escalated') === 0) {
            throw ValidationException::withMessages(['status_id' => 'Use Escalate Incident to escalate this report.']);
        }

        $previousStatusId = $incident->status_id !== null
            ? (int) $incident->status_id
            : null;

        $previousAssignedTo = $incident->assigned_to !== null
            ? (int) $incident->assigned_to
            : null;

        $requestedAssignedTo = null;
        $assignmentWasSubmitted = false;

        if (($user->isAdmin() || $user->isOfficial() || $user->isDeru()) && array_key_exists('assigned_to', $validated)) {
            $assignmentWasSubmitted = true;

            $requestedAssignedTo = $validated['assigned_to'] !== null
                ? (int) $validated['assigned_to']
                : null;

            if ($requestedAssignedTo !== null) {
                $assignedTanodExists = \App\Services\OfficialRosterService::assignableResponders($user->isDeru())
                    ->whereKey($requestedAssignedTo)
                    ->exists();

                if (! $assignedTanodExists) {
                    throw ValidationException::withMessages([
                        'assigned_to' => ($request->user()->isDeru() ? 'The selected responder must be an active DERU responder.' : 'The selected responder must be an active barangay official.'),
                    ]);
                }
            }
        }

        $changed = DB::transaction(function () use (
            $request,
            $incident,
            $status,
            $validated,
            $assignmentWasSubmitted,
            $requestedAssignedTo,
            $keepCurrentStatus
        ): bool {
            $lockedIncident = Incident::query()
                ->whereKey($incident->id)
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('update', $lockedIncident);
            if ($keepCurrentStatus && (int) $lockedIncident->status_id !== (int) $status->id) {
                throw ValidationException::withMessages(['tn_incident_revision' => 'The incident status changed. Review the latest saved status before submitting.']);
            }

            $oldAssignedTo = $lockedIncident->assigned_to !== null
                ? (int) $lockedIncident->assigned_to
                : null;

            $newAssignedTo = $assignmentWasSubmitted
                ? $requestedAssignedTo
                : $oldAssignedTo;

            $severityChanged = ($validated['_severity_submitted'] ?? false)
                && ((bool) $lockedIncident->severity_needs_assessment
                    || (string) $lockedIncident->priority !== (string) $validated['priority']
                    || (Schema::hasColumn('incidents', 'map_severity')
                        && (string) $lockedIncident->map_severity !== (string) $validated['priority']));
            $stateChanged = (int) $lockedIncident->status_id !== (int) $status->id
                || $oldAssignedTo !== $newAssignedTo || $severityChanged;
            $remark = trim((string) ($validated['remarks'] ?? ''));
            $latest = $lockedIncident->statusHistory()->orderByDesc('id')->first();
            if (! $stateChanged && ($remark === '' || \App\Support\WebsiteIncidentActionState::sameRemark($remark, $latest?->remarks))) {
                return false;
            }
            \App\Support\WebsiteIncidentActionState::assertCurrent($request, $lockedIncident);

            $incidentUpdateData = [
                'status_id' => $status->id,
            ];

            if (Schema::hasColumn('incidents', 'status')) {
                $incidentUpdateData['status'] = $status->status_name;
            }

            if ($severityChanged) {
                if (
                    Schema::hasColumn(
                        'incidents',
                        'priority'
                    )
                ) {
                    $incidentUpdateData['priority'] =
                        $validated['priority'];
                }

                if (
                    Schema::hasColumn(
                        'incidents',
                        'map_severity'
                    )
                ) {
                    $incidentUpdateData['map_severity'] =
                        $validated['priority'];
                }

                if (
                    Schema::hasColumn(
                        'incidents',
                        'severity_needs_assessment'
                    )
                ) {
                    $incidentUpdateData['severity_needs_assessment'] =
                        false;
                }

                if (
                    Schema::hasColumn(
                        'incidents',
                        'severity_assessed_by'
                    )
                ) {
                    $incidentUpdateData['severity_assessed_by'] =
                        $request->user()->id;
                }

                if (
                    Schema::hasColumn(
                        'incidents',
                        'severity_assessed_at'
                    )
                ) {
                    $incidentUpdateData['severity_assessed_at'] =
                        now();
                }
            }
            if (Schema::hasColumn('incidents', 'assigned_to')) {
                $incidentUpdateData['assigned_to'] = $newAssignedTo;
            }

            $lockedIncident->update($incidentUpdateData);

            IncidentStatusHistory::create([
                'incident_id' => $lockedIncident->id,
                'status_id' => $status->id,
                'updated_by' => $request->user()->id,
                'remarks' => $stateChanged
                    ? \App\Support\WebsiteIncidentActionState::historyRemarks($lockedIncident, $remark)
                    : ($validated['remarks'] ?? null),
                'status_changed_at' => now(),
            ]);

            $freshIncident = $lockedIncident->fresh([
                'reporter',
                'assignedTanod.user',
                'currentStatus',
                'category',
                'barangay',
            ]);

            if (! $freshIncident) {
                throw new \RuntimeException(
                    'Incident could not be reloaded after the status update.'
                );
            }

            $statusName = $status->status_name ?: 'Updated';

            $this->notifyIncidentUsers(
                incident: $freshIncident,
                title: 'Incident status updated',
                message: 'Incident status changed to ' . $statusName . '.'
            );

            if (
                $newAssignedTo !== null
                && $oldAssignedTo !== $newAssignedTo
            ) {
                $this->createTanodAlert(
                    incident: $freshIncident,
                    type: 'dispatch',
                    title: 'Official Dispatch Alert',
                    message: 'You have been assigned to respond to incident: '
                        . $freshIncident->display_title
                        . '.'
                );
            }
            return true;
        });

        if (! $changed) {
            return back()->with('success', 'No changes needed. The saved incident update remains in place.');
        }
        $incident->refresh();

        $this->recordOperationalActivity(
            event: 'incident.status_updated',
            category: 'incident',
            description: 'An incident status or responder assignment was updated.',
            metadata: [
                'incident_id' => (int) $incident->id,
                'incident_code' => $incident->incident_code,
                'previous_status_id' => $previousStatusId,
                'new_status_id' => (int) $status->id,
                'new_status' => $status->status_name,
                'previous_assigned_to' => $previousAssignedTo,
                'new_assigned_to' => $incident->assigned_to !== null
                    ? (int) $incident->assigned_to
                    : null,
                'remarks_provided' => ! empty($validated['remarks']),
            ],
            request: $request,
        );

        return back()->with(
            'success',
            'Incident status updated successfully.'
        );
    }

    public function escalate(Request $request, Incident $incident): RedirectResponse
    {
        Gate::authorize('escalate', $incident);

        if (!$request->has('agencies')) {
            $legacy = $request->validate(['agency'=>['required','string',Rule::in(array_keys($this->agencyOptions()))]]);
            $request->merge(['agencies'=>[$legacy['agency']]]);
        }
        $validated = $request->validate([
            'agencies' => ['required','array','min:1','max:10'],
            'agencies.*' => ['required','string','distinct', Rule::in(array_keys($this->agencyOptions()))],
            'reason' => ['nullable', 'string', 'max:3000'],
        ]);
        // Keep the established notification and audit description, while storing one row per agency.
        $originalAgencyOrder = implode(', ', $validated['agencies']);
        sort($validated['agencies'], SORT_STRING);
        $validated['agency'] = implode(', ', $validated['agencies']);

        $changed = DB::transaction(function () use ($request, $incident, $validated, $originalAgencyOrder): bool {
            $incident = Incident::query()->whereKey($incident->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('escalate', $incident);
            $escalatedStatus = Status::where('status_name', 'Escalated')->first();
            $reason = trim((string) ($validated['reason'] ?? ''));
            $expectedRemarks = array_map(fn ($names) => trim('Escalated to '.$names.'. '.$reason), [$validated['agency'], $originalAgencyOrder]);
            if ($escalatedStatus && (int) $incident->status_id === (int) $escalatedStatus->id) {
                $lastOtherStatus = (int) $incident->statusHistory()->where('status_id', '!=', $escalatedStatus->id)->max('id');
                $latestEscalation = $incident->statusHistory()->where('id', '>', $lastOtherStatus)
                    ->where('status_id', $escalatedStatus->id)->where('remarks', 'like', 'Escalated to %')->orderByDesc('id')->first();
                if ($latestEscalation && in_array(trim((string) $latestEscalation->remarks), $expectedRemarks, true)) {
                    return false;
                }
            }
            \App\Support\WebsiteIncidentActionState::assertCurrent($request, $incident);
            foreach ($validated['agencies'] as $agency) {
                IncidentEscalation::create([
                    'incident_id' => $incident->id,
                    'escalated_by' => $request->user()->id,
                    'agency' => $agency,
                    'reason' => $validated['reason'] ?? null,
                    'escalated_at' => now(),
                ]);
            }

            if ($escalatedStatus) {
                $incidentUpdates = ['status_id' => $escalatedStatus->id];

                if (Schema::hasColumn('incidents', 'status')) {
                    $incidentUpdates['status'] = $escalatedStatus->status_name;
                }

                $incident->update($incidentUpdates);

                IncidentStatusHistory::create([
                    'incident_id' => $incident->id,
                    'status_id' => $escalatedStatus->id,
                    'updated_by' => $request->user()->id,
                    'remarks' => 'Escalated to ' . $validated['agency'] . '. ' . ($validated['reason'] ?? ''),
                    'status_changed_at' => now(),
                ]);
            }

            $freshIncident = $incident->fresh([
                'reporter',
                'assignedTanod.user',
                'currentStatus',
                'category',
                'barangay',
            ]);

            $this->notifyIncidentUsers(
                incident: $freshIncident,
                title: 'Incident escalated',
                message: 'Incident has been escalated to ' . $validated['agency'] . '.'
            );

            $this->createTanodAlert(
                incident: $freshIncident,
                type: 'escalation',
                title: 'Incident Escalated',
                message: 'Incident has been escalated to ' . $validated['agency'] . '.'
            );
            return true;
        });

        if (! $changed) {
            return back()->with('success', 'This escalation is already recorded. No duplicate notification was sent.');
        }
        $this->recordOperationalActivity(
            event: 'incident.escalated',
            category: 'incident',
            description: 'An incident was escalated to an external agency.',
            metadata: [
                'incident_id' => (int) $incident->id,
                'incident_code' => $incident->incident_code,
                'agency' => $validated['agency'],
                'reason_provided' => ! empty($validated['reason']),
            ],
            request: $request,
        );

        return back()->with('success', 'Incident escalated successfully.');
    }

    public function storeMessage(
        Request $request,
        Incident $incident
    ): RedirectResponse {
        Gate::authorize('addMessage', $incident);

        $validated = $request->validate([
            'message' => [
                'required',
                'string',
                'max:3000',
            ],
        ]);

        IncidentMessage::create([
            'incident_id' => $incident->id,
            'user_id' => $request->user()->id,
            'message' => $validated['message'],
        ]);


        $this->recordOperationalActivity(
            event: 'incident.message_added',
            category: 'incident',
            description: 'A message was added to an incident.',
            metadata: [
                'incident_id' => (int) $incident->id,
                'incident_code' => $incident->incident_code,
            ],
            request: $request,
        );

        return back()->with(
            'success',
            'Message added successfully.'
        );
    }


    public function quickStoreCategory(
        Request $request
    ): RedirectResponse {
        Gate::authorize(
            'manageIncidentCategories'
        );

        $validated = $request->validate([
            'category_name' => [
                'required',
                'string',
                'max:100',
            ],
        ]);

        $categoryName = trim(
            $validated['category_name']
        );

        $existing = IncidentCategory::query()
            ->whereRaw(
                'LOWER(category_name) = ?',
                [mb_strtolower($categoryName)]
            )
            ->first();

        if ($existing) {
            $existing->forceFill([
                'category_name' =>
                    $categoryName,
                'is_active' => true,
            ])->save();

            $category = $existing;
        } else {
            $category =
                IncidentCategory::query()
                    ->create([
                        'category_name' =>
                            $categoryName,
                        'description' => null,
                        'is_active' => true,
                    ]);
        }

        $this->recordOperationalActivity(
            event:
                'incident_category.saved',
            category:
                'incident_category',
            description:
                'An incident category was added or reactivated.',
            metadata: [
                'incident_category_id' =>
                    (int) $category->id,
                'category_name' =>
                    $category->category_name,
            ],
            request: $request,
        );

        return back()->with(
            'success',
            'Incident category saved successfully.'
        );
    }

    public function quickDeleteCategory(
        Request $request,
        int $categoryId
    ): RedirectResponse {
        Gate::authorize(
            'manageIncidentCategories'
        );

        $category =
            IncidentCategory::query()
                ->find($categoryId);

        if (! $category) {
            return back()->with(
                'error',
                'Incident category was not found.'
            );
        }

        $category->forceFill([
            'is_active' => false,
        ])->save();

        $this->recordOperationalActivity(
            event:
                'incident_category.removed',
            category:
                'incident_category',
            description:
                'An incident category was removed from new incident reporting.',
            metadata: [
                'incident_category_id' =>
                    (int) $category->id,
                'category_name' =>
                    $category->category_name,
            ],
            request: $request,
        );

        return back()->with(
            'success',
            'Incident category removed from new reports. Existing incident records were preserved.'
        );
    }
    public function quickStoreBarangay(
        Request $request
    ): RedirectResponse {
        Gate::authorize('manageBarangays');

        if (! Schema::hasTable('barangays')) {
            return back()->with(
                'error',
                'Barangays table does not exist.'
            );
        }

        $validated = $request->validate([
            'barangay_name' => [
                'required',
                'string',
                'max:255',
                'not_regex:/^\s*$/',
            ],
        ], [
            'barangay_name.not_regex' => 'Barangay name is required.',
        ]);

        $barangayName = trim(
            $validated['barangay_name']
        );

        $columns = Schema::getColumnListing('barangays');

        $nameColumn = in_array(
            'barangay_name',
            $columns,
            true
        )
            ? 'barangay_name'
            : (
                in_array('name', $columns, true)
                    ? 'name'
                    : null
            );

        if (! $nameColumn) {
            return back()->with(
                'error',
                'No barangay name column was found.'
            );
        }

        $wrappedNameColumn = SafeDatabaseIdentifier::wrap(
            $nameColumn
        );

        $exists = DB::table('barangays')
            ->whereRaw(
                "LOWER({$wrappedNameColumn}) = ?",
                [
                    mb_strtolower($barangayName),
                ]
            )
            ->exists();

        if ($exists) {
            return back()->with(
                'error',
                'Barangay already exists.'
            );
        }

        $data = [
            $nameColumn => $barangayName,
        ];

        if (
            $nameColumn !== 'barangay_name'
            && in_array('barangay_name', $columns, true)
        ) {
            $data['barangay_name'] = $barangayName;
        }

        if (
            $nameColumn !== 'name'
            && in_array('name', $columns, true)
        ) {
            $data['name'] = $barangayName;
        }

        if (in_array('created_at', $columns, true)) {
            $data['created_at'] = now();
        }

        if (in_array('updated_at', $columns, true)) {
            $data['updated_at'] = now();
        }

        DB::transaction(function () use (
            $wrappedNameColumn,
            $barangayName,
            $data
        ): void {
            $duplicate = DB::table('barangays')
                ->whereRaw(
                    "LOWER({$wrappedNameColumn}) = ?",
                    [
                        mb_strtolower($barangayName),
                    ]
                )
                ->lockForUpdate()
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'barangay_name' => 'Barangay already exists.',
                ]);
            }

            DB::table('barangays')->insert($data);
        });

        $this->recordOperationalActivity(
            event: 'barangay.created',
            category: 'configuration',
            description: 'A barangay record was added.',
            metadata: [
                'barangay_name' => $barangayName,
            ],
            request: $request,
        );

        return back()->with(
            'success',
            'Barangay added successfully.'
        );
    }


    public function quickDeleteBarangay(
        Request $request,
        int $barangayId
    ): RedirectResponse {
        Gate::authorize('manageBarangays');

        if (! Schema::hasTable('barangays')) {
            return back()->with(
                'error',
                'Barangays table does not exist.'
            );
        }

        $barangayExists = DB::table('barangays')
            ->where('id', $barangayId)
            ->exists();

        if (! $barangayExists) {
            return back()->with(
                'error',
                'Barangay record was not found.'
            );
        }

        if ($this->barangayIsReferenced($barangayId)) {
            return back()->with(
                'error',
                'This barangay cannot be removed because system records are already linked to it.'
            );
        }

        DB::transaction(function () use ($barangayId): void {
            $barangay = DB::table('barangays')
                ->where('id', $barangayId)
                ->lockForUpdate()
                ->first();

            if (! $barangay) {
                return;
            }

            if ($this->barangayIsReferenced($barangayId)) {
                throw ValidationException::withMessages([
                    'barangay' => 'This barangay is already linked to system records and cannot be removed.',
                ]);
            }

            DB::table('barangays')
                ->where('id', $barangayId)
                ->delete();
        });

        $this->recordOperationalActivity(
            event: 'barangay.deleted',
            category: 'configuration',
            description: 'A barangay record was removed.',
            metadata: [
                'barangay_id' => $barangayId,
            ],
            request: $request,
        );

        return back()->with(
            'success',
            'Barangay removed successfully.'
        );
    }


    public function showEvidenceFile(Request $request, int $evidenceId)
    {
        $evidenceTables = [
            'evidence',
            'incident_evidence',
            'incident_evidences',
            'incident_attachments',
            'attachments',
        ];

        $evidenceRecord = null;

        foreach ($evidenceTables as $table) {
            if (
                ! Schema::hasTable($table)
                || ! Schema::hasColumn($table, 'id')
                || ! Schema::hasColumn($table, 'incident_id')
            ) {
                continue;
            }

            $record = DB::table($table)
                ->where('id', $evidenceId)
                ->first();

            if ($record) {
                $evidenceRecord = $record;
                break;
            }
        }

        if (! $evidenceRecord) {
            abort(404, 'Evidence record not found.');
        }

        $incident = Incident::find((int) $evidenceRecord->incident_id);

        if (! $incident) {
            abort(404, 'Related incident not found.');
        }

        Gate::authorize('view', $incident);

        $filePath = $evidenceRecord->file_path
            ?? $evidenceRecord->path
            ?? $evidenceRecord->file_url
            ?? $evidenceRecord->url
            ?? null;

        if (! $filePath || str_starts_with((string) $filePath, 'http')) {
            abort(404, 'Evidence file path is invalid.');
        }

        $storedFile = $this->secureUploads->resolve(
            $filePath,
            [
                'incidents/evidence',
            ],
            (array) config(
                'secure_uploads.policies.incident_evidence.allowed_mime_types',
                []
            )
        );

        if (! $storedFile) {
            abort(404, 'Evidence file not found in storage.');
        }

        $absolutePath = $storedFile['absolute_path'];
        $mimeType = $storedFile['mime_type'];

        $fileName = $this->secureUploads
            ->safeOriginalName(
                $evidenceRecord->file_name
                    ?? $evidenceRecord->name
                    ?? basename(
                        $storedFile['path']
                    ),
                basename(
                    $storedFile['path']
                )
            );

        $response = response()->file(
            $absolutePath,
            [
                'Content-Type' => (string) $mimeType,
                'Content-Disposition' => 'inline; filename="'
                    . $fileName
                    . '"',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );

        $response->setPrivate();
        $response->headers->addCacheControlDirective(
            'no-store',
            true
        );

        return $response;
    }



    private function notifyIncidentUsers(
        Incident $incident,
        string $title,
        string $message,
        string $type = 'incident_update'
    ): void {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        $incident->loadMissing(['reporter', 'assignedTanod.user']);

        $managementUserIds = User::query()
            ->whereIn('role', ['admin', 'official', 'dao', 'deru'])
            ->when(Schema::hasColumn('users', 'is_active'), function ($query) {
                $query->where('is_active', true);
            })
            ->pluck('id');

        $userIds = collect()
            ->merge($managementUserIds)
            ->push($incident->reporter_id)
            ->push($incident->assignedTanod?->user_id)
            ->filter()
            ->unique()
            ->values();

        foreach ($userIds as $userId) {
            $notificationData = [
                'user_id' => $userId,
                'type' => $type,
                'source_id' => $incident->id,
                'title' => $title,
                'message' => $message,
                'is_read' => false,
                'read_at' => null,
            ];

            if (Schema::hasColumn('notifications', 'acknowledged_by')) {
                $notificationData['acknowledged_by'] = null;
            }

            if (Schema::hasColumn('notifications', 'acknowledged_at')) {
                $notificationData['acknowledged_at'] = null;
            }

            UserNotification::create($notificationData);
        }
    }

    private function createTanodAlert(Incident $incident, string $type, string $title, string $message): void
    {
        $incident->loadMissing('assignedTanod.user');

        $assignedTanodUser = $incident->assignedTanod?->user;

        if (! $assignedTanodUser || (! $assignedTanodUser->isOfficial() && ! $assignedTanodUser->isDeru()) || ! $assignedTanodUser->isActive()) {
            return;
        }

        if ((int) $assignedTanodUser->id === (int) $incident->reporter_id) {
            return;
        }

        $notificationData = [
            'user_id' => $assignedTanodUser->id,
            'type' => $type,
            'source_id' => $incident->id,
            'title' => $title,
            'message' => $message,
            'is_read' => false,
            'read_at' => null,
        ];

        if (Schema::hasColumn('notifications', 'acknowledged_by')) {
            $notificationData['acknowledged_by'] = null;
        }

        if (Schema::hasColumn('notifications', 'acknowledged_at')) {
            $notificationData['acknowledged_at'] = null;
        }

        UserNotification::create($notificationData);
    }

    private function incidentRelatedFilePaths(
        int $incidentId
    ): array {
        $fileTables = [
            'evidence',
            'incident_evidence',
            'incident_evidences',
            'incident_attachments',
            'attachments',
        ];

        $fileColumns = [
            'file_path',
            'path',
            'file_url',
            'url',
        ];

        $paths = [];

        foreach ($fileTables as $table) {
            if (
                ! Schema::hasTable($table)
                || ! Schema::hasColumn(
                    $table,
                    'incident_id'
                )
            ) {
                continue;
            }

            $existingFileColumns = array_values(
                array_filter(
                    $fileColumns,
                    fn (string $column): bool => Schema::hasColumn(
                        $table,
                        $column
                    )
                )
            );

            if ($existingFileColumns === []) {
                continue;
            }

            $records = DB::table($table)
                ->where(
                    'incident_id',
                    $incidentId
                )
                ->get($existingFileColumns);

            foreach ($records as $record) {
                foreach ($existingFileColumns as $column) {
                    $path = $record->{$column} ?? null;

                    if (
                        ! is_scalar($path)
                        || trim((string) $path) === ''
                        || str_starts_with(
                            (string) $path,
                            'http'
                        )
                    ) {
                        continue;
                    }

                    $paths[] = (string) $path;
                }
            }
        }

        return array_values(
            array_unique($paths)
        );
    }

    private function deleteIncidentRelatedRows(int $incidentId): void
    {
        $relatedTables = [
            'evidence',
            'incident_evidence',
            'incident_evidences',
            'incident_attachments',
            'attachments',
            'incident_messages',
            'incident_status_histories',
            'incident_status_history',
            'incident_escalations',
        ];

        foreach ($relatedTables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'incident_id')) {
                DB::table($table)
                    ->where('incident_id', $incidentId)
                    ->delete();
            }
        }

        if (Schema::hasTable('notifications') && Schema::hasColumn('notifications', 'source_id')) {
            // Recipient-owned notification receipts are intentionally preserved for this incident.
        }
    }

    private function storeIncidentLocation(Incident $incident, array $validated): void
    {
        $incidentUpdates = [];

        if (Schema::hasColumn('incidents', 'location_address')) {
            $incidentUpdates['location_address'] = $validated['location_address'];
        }

        if (Schema::hasColumn('incidents', 'location')) {
            $incidentUpdates['location'] = $validated['location_address'];
        }

        if (Schema::hasColumn('incidents', 'latitude')) {
            $incidentUpdates['latitude'] = $validated['latitude'] ?? null;
        }

        if (Schema::hasColumn('incidents', 'longitude')) {
            $incidentUpdates['longitude'] = $validated['longitude'] ?? null;
        }

        if (Schema::hasColumn('incidents', 'map_location_name')) {
            $incidentUpdates['map_location_name'] = $validated['location_address'];
        }

        if (Schema::hasColumn('incidents', 'map_severity')) {
            $incidentUpdates['map_severity'] =
                (bool) (
                    $validated['_severity_assessed']
                    ?? false
                )
                    ? (
                        $validated['priority']
                        ?? $incident->priority
                    )
                    : null;
        }

        if (! empty($incidentUpdates)) {
            $incident->forceFill($incidentUpdates)->save();
        }

        if (! Schema::hasTable('incident_locations')) {
            return;
        }

        $columns = Schema::getColumnListing('incident_locations');
        $locationData = [];

        if (in_array('incident_id', $columns, true)) {
            $locationData['incident_id'] = $incident->id;
        }

        if (in_array('barangay_id', $columns, true)) {
            $locationData['barangay_id'] = $validated['barangay_id'];
        }

        if (in_array('location_address', $columns, true)) {
            $locationData['location_address'] = $validated['location_address'];
        }

        if (in_array('address', $columns, true)) {
            $locationData['address'] = $validated['location_address'];
        }

        if (in_array('latitude', $columns, true)) {
            $locationData['latitude'] = $validated['latitude'] ?? null;
        }

        if (in_array('longitude', $columns, true)) {
            $locationData['longitude'] = $validated['longitude'] ?? null;
        }

        if (in_array('created_at', $columns, true)) {
            $locationData['created_at'] = now();
        }

        if (in_array('updated_at', $columns, true)) {
            $locationData['updated_at'] = now();
        }

        if (! empty($locationData)) {
            DB::table('incident_locations')->insert($locationData);
        }
    }

    private function storeIncidentEvidence(
        Request $request,
        Incident $incident,
        array &$storedPaths
    ): void {

    $evidenceTable = null;

    if (Schema::hasTable('evidence')) {
        $evidenceTable = 'evidence';
    } elseif (Schema::hasTable('incident_evidence')) {
        $evidenceTable = 'incident_evidence';
    } elseif (Schema::hasTable('incident_evidences')) {
        $evidenceTable = 'incident_evidences';
    } elseif (Schema::hasTable('incident_attachments')) {
        $evidenceTable = 'incident_attachments';
    }

    if (! $evidenceTable) {
        return;
    }

    $uploadedFiles = $request->file('evidence', []);

    if ($uploadedFiles instanceof \Illuminate\Http\UploadedFile) {
        $uploadedFiles = [$uploadedFiles];
    }

    if (! is_array($uploadedFiles)) {
        $uploadedFiles = [];
    }

    $uploadedFiles = collect($uploadedFiles)
        ->flatten()
        ->filter(fn ($file) => $file instanceof \Illuminate\Http\UploadedFile && $file->isValid())
        ->take(5)
        ->values();

    if ($uploadedFiles->isEmpty()) {
        return;
    }

    $columns = Schema::getColumnListing($evidenceTable);

    foreach ($uploadedFiles as $file) {
        $path = $this->secureUploads->store(
            $file,
            'incident_evidence'
        );

        /*
        | Record immediately so a later database failure can remove the file.
        */
        $storedPaths[] = $path;

        $evidenceData = [];

        if (in_array('incident_id', $columns, true)) {
            $evidenceData['incident_id'] = $incident->id;
        }

        if (in_array('uploaded_by', $columns, true)) {
            $evidenceData['uploaded_by'] = $request->user()->id;
        }

        if (in_array('user_id', $columns, true)) {
            $evidenceData['user_id'] = $request->user()->id;
        }

        if (in_array('file_path', $columns, true)) {
            $evidenceData['file_path'] = $path;
        }

        if (in_array('path', $columns, true)) {
            $evidenceData['path'] = $path;
        }

        if (in_array('file_name', $columns, true)) {
            $evidenceData['file_name'] = $this->secureUploads
                ->safeOriginalName(
                    $file->getClientOriginalName(),
                    basename($path)
                );
        }

        if (in_array('name', $columns, true)) {
            $evidenceData['name'] = $this->secureUploads
                ->safeOriginalName(
                    $file->getClientOriginalName(),
                    basename($path)
                );
        }

        if (in_array('file_type', $columns, true)) {
            $evidenceData['file_type'] = pathinfo($path, PATHINFO_EXTENSION);
        }

        if (in_array('mime_type', $columns, true)) {
            $evidenceData['mime_type'] = $file->getMimeType();
        }

        if (in_array('file_size', $columns, true)) {
            $evidenceData['file_size'] = $file->getSize();
        }

        if (in_array('created_at', $columns, true)) {
            $evidenceData['created_at'] = now();
        }

        if (in_array('updated_at', $columns, true)) {
            $evidenceData['updated_at'] = now();
        }

        if (! empty($evidenceData)) {
            DB::table($evidenceTable)->insert($evidenceData);
        }
    }
}

    private function notifyIncidentCreated(Incident $incident): void
    {
        $incident->loadMissing(['category', 'reporter']);

        $receiverIds = User::query()
            ->whereIn('role', ['admin', 'official', 'dao', 'deru'])
            ->when(Schema::hasColumn('users', 'is_active'), function ($query) {
                $query->where('is_active', true);
            })
            ->pluck('id')
            ->push($incident->reporter_id)
            ->filter()
            ->unique()
            ->values();

        $incidentTitle = $incident->incident_title
            ?? $incident->title
            ?? $incident->display_title
            ?? 'Untitled Incident';

        foreach ($receiverIds as $userId) {
            $notificationData = [
                'user_id' => $userId,
                'type' => 'incident_reported',
                'source_id' => $incident->id,
                'title' => 'New incident report',
                'message' => 'A new incident report was submitted: ' . $incidentTitle . '.',
                'is_read' => false,
                'read_at' => null,
            ];

            if (Schema::hasColumn('notifications', 'acknowledged_by')) {
                $notificationData['acknowledged_by'] = null;
            }

            if (Schema::hasColumn('notifications', 'acknowledged_at')) {
                $notificationData['acknowledged_at'] = null;
            }

            UserNotification::updateOrCreate(
                [
                    'user_id' => $userId,
                    'type' => 'incident_reported',
                    'source_id' => $incident->id,
                ],
                $notificationData
            );
        }
    }

    private function attachIncidentOwner(Incident $incident, Request $request): void
    {
        $user = $request->user();

        if (! $user) {
            return;
        }

        $userId = (int) $user->id;
        $role = strtolower((string) $user->role);

        foreach ([
            'reporter_id',
            'created_by',
            'submitted_by',
            'reported_by',
        ] as $column) {
            if (Schema::hasColumn('incidents', $column)) {
                $incident->{$column} = $userId;
            }
        }

        if ($role === 'resident') {
            foreach ([
                'user_id',
                'resident_user_id',
            ] as $column) {
                if (Schema::hasColumn('incidents', $column)) {
                    $incident->{$column} = $userId;
                }
            }

            if (Schema::hasColumn('incidents', 'resident_id')) {
                $residentProfileId = $this->residentProfileIdForUser($userId);

                if ($residentProfileId) {
                    $incident->resident_id = $residentProfileId;
                } elseif (! Schema::hasTable('residents') || ! Schema::hasColumn('residents', 'user_id')) {
                    $incident->resident_id = $userId;
                }
            }
        }
    }

    private function applyResidentIncidentOwnerFilter($query, int $userId): void
    {
        $residentIds = $this->residentProfileIdsForUser($userId);

        $query->where(function ($ownerQuery) use ($userId, $residentIds) {
            $hasCondition = false;

            foreach ([
                'reporter_id',
                'user_id',
                'created_by',
                'submitted_by',
                'reported_by',
                'resident_user_id',
            ] as $column) {
                if (! Schema::hasColumn('incidents', $column)) {
                    continue;
                }

                if (! $hasCondition) {
                    $ownerQuery->where('incidents.' . $column, $userId);
                    $hasCondition = true;
                } else {
                    $ownerQuery->orWhere('incidents.' . $column, $userId);
                }
            }

            if (Schema::hasColumn('incidents', 'resident_id')) {
                if (! $hasCondition) {
                    $ownerQuery->whereIn('incidents.resident_id', $residentIds);
                    $hasCondition = true;
                } else {
                    $ownerQuery->orWhereIn('incidents.resident_id', $residentIds);
                }
            }

            if (! $hasCondition) {
                $ownerQuery->whereRaw('1 = 0');
            }
        });
    }

    private function residentOwnsIncident(Incident $incident, int $userId): bool
    {
        foreach ([
            'reporter_id',
            'user_id',
            'created_by',
            'submitted_by',
            'reported_by',
            'resident_user_id',
        ] as $column) {
            if (
                Schema::hasColumn('incidents', $column)
                && (int) ($incident->{$column} ?? 0) === $userId
            ) {
                return true;
            }
        }

        if (Schema::hasColumn('incidents', 'resident_id')) {
            return in_array(
                (int) ($incident->resident_id ?? 0),
                $this->residentProfileIdsForUser($userId),
                true
            );
        }

        return false;
    }

    private function residentProfileIdForUser(int $userId): ?int
    {
        if (! Schema::hasTable('residents')) {
            return null;
        }

        if (! Schema::hasColumn('residents', 'user_id')) {
            return null;
        }

        $residentId = DB::table('residents')
            ->where('user_id', $userId)
            ->value('id');

        return $residentId ? (int) $residentId : null;
    }

    private function residentProfileIdsForUser(int $userId): array
    {
        $ids = collect([$userId]);

        if (
            Schema::hasTable('residents')
            && Schema::hasColumn('residents', 'user_id')
        ) {
            $residentIds = DB::table('residents')
                ->where('user_id', $userId)
                ->pluck('id');

            $ids = $ids->merge($residentIds);
        }

        return $ids
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }


    private function barangayIsReferenced(
        int $barangayId
    ): bool {
        $references = [
            ['incidents', 'barangay_id'],
            ['users', 'barangay_id'],
            ['employees', 'barangay_id'],
            ['residents', 'barangay_id'],
            ['incident_locations', 'barangay_id'],
        ];

        foreach ($references as [$table, $column]) {
            if (
                Schema::hasTable($table)
                && Schema::hasColumn($table, $column)
                && DB::table($table)
                    ->where($column, $barangayId)
                    ->exists()
            ) {
                return true;
            }
        }

        return false;
    }

    private function incidentNotificationType(Incident $incident): string
    {
        return 'incident_reported';
    }

    private function severityOptions(): array
    {
        return [
            'low' => 'Low',
            'moderate' => 'Moderate',
            'high' => 'High',
            'critical' => 'Critical',
        ];
    }

    private function agencyOptions(): array
    {
        return \App\Support\WebsiteEscalationAgencies::options();
    }

    public function updateEscalationAgencies(Request $request, Incident $incident): RedirectResponse
    {
        Gate::authorize('escalate', $incident);
        abort_unless(\App\Support\WebsiteEscalationAgencies::ready(), 409, 'Agency directory migration is required.');
        $data = $request->validate([
            'agency_action' => ['required', Rule::in(['add','remove'])],
            'agency_name' => ['required','string','max:80','regex:/^[\pL\pN][\pL\pN .,&()\/-]*$/u'],
            'reason_title' => ['nullable','string','max:100','required_with:reason_description','prohibited_if:agency_action,remove'],
            'reason_description' => ['nullable','string','max:2000','required_with:reason_title','prohibited_if:agency_action,remove'],
        ]);
        $name = trim($data['agency_name']);
        $preset = [];
        if (! empty($data['reason_title']) && ! empty($data['reason_description'])) {
            if (! \App\Support\WebsiteEscalationAgencies::presetsReady()) {
                throw ValidationException::withMessages(['reason_title'=>'Agency preset migration is required.']);
            }
            $preset = ['reason_title'=>trim($data['reason_title']), 'reason_description'=>trim($data['reason_description'])];
        }
        DB::transaction(function () use ($data, $name, $preset): void {
            $rows = DB::table('website_escalation_agencies')->orderBy('id')->lockForUpdate()->get();
            $row = $rows->first(fn ($entry) => mb_strtolower($entry->name) === mb_strtolower($name));
            if ($data['agency_action'] === 'add') {
                if ($row) {
                    DB::table('website_escalation_agencies')->where('id', $row->id)->update(['is_active'=>true,'updated_at'=>now()] + $preset);
                } else {
                    DB::table('website_escalation_agencies')->insert(['name'=>$name,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()] + $preset);
                }
            } else {
                if (!$row || !$row->is_active || $rows->where('is_active', true)->count() <= 1) {
                    throw ValidationException::withMessages(['agency_name'=>'Select an active agency. At least one agency must remain.']);
                }
                DB::table('website_escalation_agencies')->where('id', $row->id)->update(['is_active'=>false,'updated_at'=>now()]);
            }
        });
        $this->recordOperationalActivity(event: 'incident.agency_directory_updated', category: 'incident', description: 'Website escalation agency directory updated.', metadata: ['agency'=>$name,'action'=>$data['agency_action']], request: $request);
        return back()->with('success', 'Agency directory updated. Existing escalation records are unchanged.');
    }

}
