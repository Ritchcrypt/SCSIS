<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use App\Models\MobileEmergencyAlert;
use App\Services\NotificationBellService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class NotificationCenterController extends Controller
{
    public function index(
        Request $request,
        NotificationBellService $notificationBell
    ): JsonResponse {
        $user = $request->user();

        abort_unless($user, 401, 'Authentication is required.');

        $bell = $request->boolean('history')
            ? $notificationBell->forWebsiteUser($user, includeStaffChat: true)
            : $notificationBell->forUser($user);

        return response()
            ->json([
                'data' => [
                    'unread_count' => (int) ($bell['unread_count'] ?? 0),
                    'notifications' => collect(
                        $bell['notifications'] ?? []
                    )->values()->all(),
                ],
            ])
            ->header('Cache-Control', 'no-store, private');
    }

    public function pulse(
        Request $request,
        NotificationBellService $notificationBell
    ): JsonResponse {
        $user = $request->user();

        abort_unless($user, 401, 'Authentication is required.');

        $data = $notificationBell->pulseForUser($user);
        if ($request->boolean('audio')) {
            $data['audio_server_time_ms'] = now()->getTimestampMs();
            $data['mobile_audio_events'] = $notificationBell->mobileAudioEvents($user, $request->boolean('independent_read'));
        }

        return response()
            ->json([
                'version' => 1,
                'data' => $data,
                'server_time' => now()->toIso8601String(),
            ])
            ->header('Cache-Control', 'no-store, private');
    }

    public function open(
        Request $request,
        UserNotification $notification,
        NotificationBellService $notificationBell
    ): JsonResponse {
        $user = $request->user();

        abort_unless($user, 401, 'Authentication is required.');

        Gate::authorize('view', $notification);

        $this->markNotificationGroupAsRead($notification);

        $bell = $notificationBell->forUser($user);

        return response()
            ->json([
                'message' => 'Notification opened.',
                'data' => [
                    'target' => $this->targetFor(
                        strtolower(trim((string) $user->role)),
                        $notification
                    ),
                    'unread_count' => (int) ($bell['unread_count'] ?? 0),
                ],
            ])
            ->header('Cache-Control', 'no-store, private');
    }

    public function markAllRead(
        Request $request,
        NotificationBellService $notificationBell
    ): JsonResponse {
        $user = $request->user();

        abort_unless(
            $user,
            401,
            'Authentication is required.'
        );

        $markedRead =
            $notificationBell->markAllUnreadAsRead($user);

        $bell = $notificationBell->forUser($user);

        return response()
            ->json([
                'message' => 'All notifications marked as read.',
                'data' => [
                    'marked_read' => $markedRead,
                    'unread_count' =>
                        (int) ($bell['unread_count'] ?? 0),
                    'notifications' => collect(
                        $bell['notifications'] ?? []
                    )->values()->all(),
                ],
            ])
            ->header(
                'Cache-Control',
                'no-store, private'
            );
    }

    public function destroy(
        Request $request,
        UserNotification $notification,
        NotificationBellService $notificationBell
    ): JsonResponse {
        $user = $request->user();

        abort_unless(
            $user,
            401,
            'Authentication is required.'
        );

        Gate::authorize(
            'delete',
            $notification
        );

        $deleted = $notificationBell
            ->deleteOwnedNotificationGroup(
                $user,
                $notification
            );

        $bell = $notificationBell->forUser($user);

        return response()
            ->json([
                'message' =>
                    'Notification removed from your account only.',
                'data' => [
                    'deleted_count' => $deleted,
                    'unread_count' =>
                        (int) ($bell['unread_count'] ?? 0),
                    'notifications' => collect(
                        $bell['notifications'] ?? []
                    )->values()->all(),
                ],
            ])
            ->header(
                'Cache-Control',
                'no-store, private'
            );
    }
    private function markNotificationGroupAsRead(
        UserNotification $notification
    ): void {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        $updates = [];

        if (Schema::hasColumn('notifications', 'is_read')) {
            $updates['is_read'] = true;
        }

        if (Schema::hasColumn('notifications', 'read_at')) {
            $updates['read_at'] = now();
        }

        if ($updates === []) {
            return;
        }

        DB::transaction(function () use ($notification, $updates): void {
            $query = UserNotification::query()
                ->where('user_id', (int) $notification->user_id);

            if (
                Schema::hasColumn('notifications', 'source_id')
                && ! empty($notification->source_id)
            ) {
                $query
                    ->where('type', $notification->type)
                    ->where('source_id', $notification->source_id);
            } else {
                $query->where('id', (int) $notification->id);
            }

            $query->update($updates);
        });
    }

    private function targetFor(
        string $role,
        UserNotification $notification
    ): array {
        $type = strtolower(trim((string) $notification->type));
        $sourceId = ! empty($notification->source_id)
            ? (int) $notification->source_id
            : null;

        if ($type === 'staff_chat') {
            if (!$sourceId || !in_array($role, ['admin','official','dao','deru'], true)) return $this->target('dashboard');
            $peer = DB::table('staff_chat_messages as m')->join('users as u','u.id','=','m.sender_id')
                ->where('m.id',$sourceId)->where('m.recipient_id',$notification->user_id)
                ->where('u.is_active',true)->whereIn('u.role',['admin','official','dao','deru'])
                ->whereNotExists(function ($q) {
                    $q->selectRaw('1')->from('staff_chat_history_preferences as h')
                        ->whereColumn('h.user_id','m.recipient_id')->whereColumn('h.peer_id','m.sender_id')
                        ->whereColumn('h.hidden_through_id','>=','m.id');
                })->value('m.sender_id');
            return $peer ? $this->target('staffChat',(int) $peer) : $this->target('dashboard');
        }

        if ($type === 'user_registration') {
            return $role === 'admin'
                ? $this->target('userManagement', $sourceId)
                : $this->target('dashboard');
        }

        if (in_array($type, ['account_activated', 'account_deactivated'], true)) {
            return $this->target('dashboard');
        }

        if (in_array($type, [
            'mobile_emergency_received',
            'mobile_emergency_acknowledged',
            'mobile_emergency_resolved',
        ], true)) {
            $owned = $sourceId && MobileEmergencyAlert::query()
                ->whereKey($sourceId)->where('user_id', $notification->user_id)->exists();
            return $owned && in_array($role, ['admin', 'official', 'dao', 'resident', 'deru'], true)
                ? $this->target('distressSignal', $sourceId)
                : $this->target('dashboard');
        }
        if ($type === 'mobile_emergency') {
            return in_array($role, ['admin', 'official', 'dao', 'deru'], true)
                ? $this->target('distressSignal', $sourceId)
                : $this->target('dashboard');
        }

        // Historical notifications must never open the retired Case Management module.
        if (in_array($type, ['case_created', 'case_updated', 'case_deleted'], true)) {
            return $this->target('dashboard');
        }

        if (in_array($type, ['announcement', 'calamity'], true)) {
            return $this->target('announcements', $sourceId);
        }

        if (
            in_array(
                $type,
                [
                    'resident_complaint',
                    'resident_complaint_update',
                    'resident_complaint_status_update',
                    'resident_complaint_proof',
                ],
                true
            )
        ) {
            return in_array($role, ['admin', 'official', 'dao', 'resident'], true)
                ? $this->target('residentComplaints', $sourceId)
                : $this->target('dashboard');
        }

        if ($type === 'tanod_task_response') {
            return $this->tanodTaskResponseTarget(
                $role,
                $sourceId
            );
        }
        if (
            in_array(
                $type,
                [
                    'tanod_task',
                    'tanod_task_assigned',
                    'tanod_task_update',
                    'task_assigned',
                    'task_update',
                ],
                true
            )
        ) {
            return in_array($role, ['admin', 'tanod'], true)
                ? $this->target('tanodTasks', $sourceId)
                : $this->target('dashboard');
        }

        if ($type === 'tanod_alert') {
            return in_array($role, ['admin', 'tanod'], true)
                ? $this->target('tanodAlerts', $sourceId)
                : $this->target('dashboard');
        }

        if (
            in_array(
                $type,
                [
                    'incident',
                    'incident_reported',
                    'incident_update',
                    'incident_message',
                    'incident_updated',
                    'incident_status_update',
                    'status_update',
                    'assigned_incident',
                    'incident_assigned',
                    'new_assigned_incident',
                    'dispatch',
                    'escalation',
                    'emergency',
                    'resolved',
                    'community_problem',
                    'community',
                ],
                true
            )
        ) {
            return $this->target('incidents', $sourceId);
        }

        return $this->target('dashboard');
    }

    private function target(
        string $module,
        ?int $sourceId = null
    ): array {
        return [
            'module' => $module,
            'source_id' => $sourceId,
        ];
    }

    private function tanodTaskResponseTarget(
        string $role,
        ?int $taskId
    ): array {
        if (! $taskId) {
            return $this->target('dashboard');
        }

        if (
            in_array(
                $role,
                ['admin', 'tanod'],
                true
            )
        ) {
            return $this->target(
                'tanodTasks',
                $taskId
            );
        }

        if (
            in_array(
                $role,
                ['official', 'dao'],
                true
            )
            && Schema::hasTable('tanod_tasks')
            && Schema::hasColumn(
                'tanod_tasks',
                'incident_id'
            )
        ) {
            $incidentId = DB::table('tanod_tasks')
                ->where('id', $taskId)
                ->value('incident_id');

            if (
                $incidentId
                && Schema::hasTable('incidents')
                && DB::table('incidents')
                    ->where(
                        'id',
                        (int) $incidentId
                    )
                    ->exists()
            ) {
                return $this->target(
                    'incidents',
                    (int) $incidentId
                );
            }
        }

        return $this->target('dashboard');
    }
}
