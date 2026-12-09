<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\Status;
use App\Support\SafeDatabaseIdentifier;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class RoleDashboardController extends Controller
{
    public function official(Request $request): View
    {
        return view('dashboards.official', [
            'summary' => [
                'total_incidents' => $this->incidentCount(),
                'critical_incidents' => Incident::query()->activeCritical()->count(),
                'pending_incidents' => $this->incidentStatusCount([
                    'pending',
                    'reported',
                    'submitted',
                ]),
                'active_incidents' => $this->incidentStatusCount([
                    'active',
                    'dispatched',
                    'responding',
                    'in progress',
                    'in_progress',
                    'escalated',
                    'under review',
                    'under_review',
                ]),
                'resolved_incidents' => $this->incidentStatusCount([
                    'resolved',
                    'closed',
                    'completed',
                ]),
            ],
            'latestIncidents' => $this->latestIncidents(),
        ]);
    }

    public function resident(Request $request): View
    {
        $user = $request->user();
        $residentIds = $this->residentProfileIds(
            (int) $user->id
        );

        return view('dashboards.resident', [
            'summary' => [
                'my_reports' => $this->residentIncidentCount(
                    (int) $user->id,
                    $residentIds
                ),
                'pending_reports' => $this->residentIncidentStatusCount(
                    (int) $user->id,
                    $residentIds,
                    [
                        'pending',
                        'reported',
                        'submitted',
                    ]
                ),
                'active_reports' => $this->residentIncidentStatusCount(
                    (int) $user->id,
                    $residentIds,
                    [
                        'active',
                        'dispatched',
                        'responding',
                        'in progress',
                        'in_progress',
                        'escalated',
                        'under review',
                        'under_review',
                    ]
                ),
                'resolved_reports' => $this->residentIncidentStatusCount(
                    (int) $user->id,
                    $residentIds,
                    [
                        'resolved',
                        'closed',
                        'completed',
                    ]
                ),
                'announcements' => $this->activeAnnouncementCount(),
            ],
            'myLatestReports' => $this->latestResidentReports(
                (int) $user->id,
                $residentIds
            ),
            'latestAnnouncements' => $this->latestAnnouncements(),
        ]);
    }

    private function incidentCount(): int
    {
        if (! Schema::hasTable('incidents')) {
            return 0;
        }

        return DB::table('incidents')->count();
    }

    private function incidentStatusCount(
        array $statuses
    ): int {
        if (! Schema::hasTable('incidents')) {
            return 0;
        }

        $query = DB::table('incidents');

        $this->applyIncidentStatusFilter(
            $query,
            $statuses
        );

        return $query->count();
    }

    private function residentIncidentCount(
        int $userId,
        array $residentIds = []
    ): int {
        if (! Schema::hasTable('incidents')) {
            return 0;
        }

        return $this->residentIncidentBaseQuery(
            $userId,
            $residentIds
        )->count();
    }

    private function residentIncidentStatusCount(
        int $userId,
        array $residentIds,
        array $statuses
    ): int {
        if (! Schema::hasTable('incidents')) {
            return 0;
        }

        $query = $this->residentIncidentBaseQuery(
            $userId,
            $residentIds
        );

        $this->applyIncidentStatusFilter(
            $query,
            $statuses
        );

        return $query->count();
    }

    private function activeAnnouncementCount(): int
    {
        if (! Schema::hasTable('announcements')) {
            return 0;
        }

        $query = DB::table('announcements');
        if (request()->user() instanceof \App\Models\User) {
            $query->whereIn('id', \App\Models\Announcement::query()->visibleTo(request()->user())->select('id'));
        }

        if (
            Schema::hasColumn(
                'announcements',
                'is_active'
            )
        ) {
            $query->where(
                'is_active',
                true
            );
        }

        return $query->count();
    }

    private function latestIncidents(
        int $limit = 6
    ): Collection {
        if (! Schema::hasTable('incidents')) {
            return collect();
        }

        $query = Incident::query()
            ->with([
                'currentStatus',
                'status',
                'category',
                'reporter',
                'resident',
                'assignedTanod',
            ]);

        $this->applyIncidentOrdering(
            $query
        );

        return $query
            ->limit($limit)
            ->get();
    }

    private function latestResidentReports(
        int $userId,
        array $residentIds = [],
        int $limit = 6
    ): Collection {
        if (! Schema::hasTable('incidents')) {
            return collect();
        }

        $query = $this->residentIncidentBaseQuery(
            $userId,
            $residentIds
        )
            ->leftJoin(
                'statuses',
                'statuses.id',
                '=',
                'incidents.status_id'
            )
            ->leftJoin(
                'incident_categories',
                'incident_categories.id',
                '=',
                'incidents.category_id'
            )
            ->select([
                'incidents.id',
                'incidents.incident_code',
                'incidents.incident_title',
                'incidents.priority',
                'incidents.created_at',
                'incidents.reported_at',
                'incidents.incident_datetime',
                'statuses.status_name',
                'incident_categories.category_name',
            ]);

        $this->applyIncidentOrdering(
            $query
        );

        return $query
            ->limit($limit)
            ->get();
    }

    private function latestAnnouncements(
        int $limit = 5
    ): Collection {
        if (! Schema::hasTable('announcements')) {
            return collect();
        }

        $query = DB::table('announcements');
        if (request()->user() instanceof \App\Models\User) {
            $query->whereIn('id', \App\Models\Announcement::query()->visibleTo(request()->user())->select('id'));
        }

        if (
            Schema::hasColumn(
                'announcements',
                'is_active'
            )
        ) {
            $query->where(
                'is_active',
                true
            );
        }

        return $query
            ->latest('created_at')
            ->limit($limit)
            ->get();
    }

    private function residentIncidentBaseQuery(
        int $userId,
        array $residentIds = []
    ) {
        $query = DB::table('incidents');

        $residentIds = collect($residentIds)
            ->filter()
            ->map(
                fn ($id): int => (int) $id
            )
            ->push($userId)
            ->unique()
            ->values()
            ->all();

        $ownershipColumns = [
            'reporter_id' => $userId,
            'user_id' => $userId,
            'created_by' => $userId,
            'submitted_by' => $userId,
            'reported_by' => $userId,
            'resident_user_id' => $userId,
        ];

        $query->where(
            function ($ownerQuery) use (
                $ownershipColumns,
                $residentIds
            ): void {
                $hasCondition = false;

                foreach (
                    $ownershipColumns
                    as $column => $value
                ) {
                    if (
                        ! Schema::hasColumn(
                            'incidents',
                            $column
                        )
                    ) {
                        continue;
                    }

                    if (! $hasCondition) {
                        $ownerQuery->where(
                            'incidents.' . $column,
                            $value
                        );
                        $hasCondition = true;
                    } else {
                        $ownerQuery->orWhere(
                            'incidents.' . $column,
                            $value
                        );
                    }
                }

                if (
                    Schema::hasColumn(
                        'incidents',
                        'resident_id'
                    )
                ) {
                    if (! $hasCondition) {
                        $ownerQuery->whereIn(
                            'incidents.resident_id',
                            $residentIds
                        );
                        $hasCondition = true;
                    } else {
                        $ownerQuery->orWhereIn(
                            'incidents.resident_id',
                            $residentIds
                        );
                    }
                }

                if (! $hasCondition) {
                    $ownerQuery->whereRaw(
                        '1 = 0'
                    );
                }
            }
        );

        return $query;
    }

    private function residentProfileIds(
        int $userId
    ): array {
        if (
            ! Schema::hasTable('residents')
            || ! Schema::hasColumn(
                'residents',
                'user_id'
            )
        ) {
            return [];
        }

        return DB::table('residents')
            ->where(
                'user_id',
                $userId
            )
            ->pluck('id')
            ->map(
                fn ($id): int => (int) $id
            )
            ->values()
            ->all();
    }

    private function applyIncidentStatusFilter(
        $query,
        array $statuses
    ): void {
        $normalizedStatuses = collect($statuses)
            ->map(
                fn ($status): string =>
                    strtolower(
                        trim(
                            (string) $status
                        )
                    )
            )
            ->values()
            ->all();

        /*
        |--------------------------------------------------------------------------
        | Dashboard Status Rule
        |--------------------------------------------------------------------------
        | Use incidents.status_id -> statuses.status_name as the current source of
        | truth. Only fall back to incidents.status when there is no status_id setup.
        |
        | This prevents one report from being counted as Pending and Resolved at
        | the same time when incidents.status contains old/stale text.
        */

        if (
            Schema::hasColumn(
                'incidents',
                'status_id'
            )
            && Schema::hasTable('statuses')
            && Schema::hasColumn(
                'statuses',
                'status_name'
            )
        ) {
            $query
                ->leftJoin(
                    'statuses as dashboard_statuses',
                    'dashboard_statuses.id',
                    '=',
                    'incidents.status_id'
                )
                ->whereIn(
                    DB::raw(
                        'LOWER(TRIM('
                            . SafeDatabaseIdentifier::wrap(
                                'dashboard_statuses.status_name'
                            )
                            . '))'
                    ),
                    $normalizedStatuses
                );

            return;
        }

        if (
            Schema::hasColumn(
                'incidents',
                'status'
            )
        ) {
            $query->whereIn(
                DB::raw(
                    'LOWER(TRIM('
                        . SafeDatabaseIdentifier::wrap(
                            'incidents.status'
                        )
                        . '))'
                ),
                $normalizedStatuses
            );

            return;
        }

        $query->whereRaw(
            '1 = 0'
        );
    }

    private function applyIncidentOrdering(
        $query
    ): void {
        if (
            Schema::hasColumn(
                'incidents',
                'incident_datetime'
            )
        ) {
            $query->orderByDesc(
                'incidents.incident_datetime'
            );

            return;
        }

        if (
            Schema::hasColumn(
                'incidents',
                'reported_at'
            )
        ) {
            $query->orderByDesc(
                'incidents.reported_at'
            );

            return;
        }

        $query->orderByDesc(
            'incidents.created_at'
        );
    }
}
