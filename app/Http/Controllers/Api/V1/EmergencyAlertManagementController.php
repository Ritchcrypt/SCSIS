<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MobileEmergencyAlert;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmergencyAlertManagementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeResponder($request);

        return $this->listAlerts($request);
    }

    public function residentIndex(Request $request): JsonResponse
    {
        $user = $this->authorizeResident($request);
        return $this->listAlerts($request, $user->id);
    }

    public function residentShow(Request $request, MobileEmergencyAlert $emergencyAlert): JsonResponse
    {
        $user = $this->authorizeResident($request);
        abort_unless((int) $emergencyAlert->user_id === (int) $user->id, 404);
        return response()->json(['data' => $this->payload($this->freshAlert($emergencyAlert))]);
    }

    private function authorizeResident(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isActive() && $user->isResident(), 403);
        return $user;
    }

    public function manageEmergencyTypes(Request $request): JsonResponse
    {
        $actor = $this->authorizeResponder($request);
        abort_unless($actor->isAdmin(), 403);
        abort_unless(\App\Support\WebsiteEmergencyTypes::available(), 503);
        $action = $request->validate(['type_action'=>['required','in:add,remove']])['type_action'];
        if ($action === 'add') {
            $label = $request->validate(['type_label'=>['required','string','max:100']])['type_label'];
            $key = \App\Support\WebsiteEmergencyTypes::add($label);
            $label = \App\Support\WebsiteEmergencyTypes::options()[$key];
        } else {
            $key = $request->validate(['type_key'=>['required','string','max:64']])['type_key'];
            $label = \App\Support\WebsiteEmergencyTypes::remove($key);
        }
        app(\App\Services\ActivityLogger::class)->record('distress_signal.emergency_type_updated', 'configuration', 'Emergency type updated.', $actor, null, ['action'=>$action,'type'=>$label], $request);
        return response()->json(['data'=>(object) \App\Support\WebsiteEmergencyTypes::options()]);
    }

    private function listAlerts(Request $request, ?int $ownerId = null): JsonResponse
    {
        $query = MobileEmergencyAlert::query()
            ->with([
                'user:id,name,email,role,contact_number',
                'acknowledgedBy:id,name',
                'resolvedBy:id,name',
            ])
            ->latest('triggered_at')->orderByDesc('id');
        if ($ownerId !== null) {
            $query->where('user_id', $ownerId);
        }

        if ($request->has('page') || $ownerId !== null) {
            $filters = $request->validate([
                'page' => ['sometimes', 'required', 'integer', 'min:1'],
                'q' => ['nullable', 'string', 'max:255'],
                'status' => ['nullable', 'in:active,acknowledged,resolved'],
                'search_field' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(MobileEmergencyAlert::SEARCH_FIELDS))],
            ]);
            $page = $query->websiteListFilter(
                trim((string) ($filters['q'] ?? '')),
                (string) ($filters['status'] ?? ''),
                (string) ($filters['search_field'] ?? 'name')
            )->paginate(20);

            return response()->json([
                'data' => $page->getCollection()->map(fn (MobileEmergencyAlert $alert) => $this->payload($alert))->values(),
                'meta' => [
                    'current_page' => $page->currentPage(),
                    'last_page' => $page->lastPage(),
                    'total' => $page->total(),
                ],
            ]);
        }

        $alerts = $query->limit(100)
            ->get()
            ->map(fn (MobileEmergencyAlert $alert) => $this->payload($alert))
            ->values();

        return response()->json(['data' => $alerts]);
    }

    public function show(Request $request, MobileEmergencyAlert $emergencyAlert): JsonResponse
    {
        $this->authorizeResponder($request);

        $emergencyAlert->load([
            'user:id,name,email,role,contact_number,address,profile_photo_path',
            'acknowledgedBy:id,name',
            'resolvedBy:id,name',
        ]);

        $data = $this->payload($emergencyAlert);
        $data['has_reporter_photo'] = filled($emergencyAlert->user?->profile_photo_path);
        return response()->json(['data' => $data])->header('Cache-Control', 'private, no-store');
    }

    public function acknowledge(Request $request, MobileEmergencyAlert $emergencyAlert): JsonResponse
    {
        $user = $this->authorizeResponder($request);

        DB::transaction(function () use ($emergencyAlert, $user): void {
            $locked = MobileEmergencyAlert::query()
                ->lockForUpdate()
                ->findOrFail($emergencyAlert->id);

            if ($locked->status === 'resolved') {
                return;
            }

            $locked->forceFill([
                'status' => 'acknowledged',
                'acknowledged_by' => $locked->acknowledged_by ?: $user->id,
                'acknowledged_at' => $locked->acknowledged_at ?: now(),
            ])->save();
        });

        return response()->json([
            'message' => 'Distress signal acknowledged.',
            'data' => $this->responderPayload($this->freshAlert($emergencyAlert)),
        ]);
    }

    public function resolve(Request $request, MobileEmergencyAlert $emergencyAlert): JsonResponse
    {
        $user = $this->authorizeResponder($request);

        DB::transaction(function () use ($emergencyAlert, $user): void {
            $locked = MobileEmergencyAlert::query()
                ->lockForUpdate()
                ->findOrFail($emergencyAlert->id);

            if ($locked->status === 'resolved') {
                return;
            }

            $locked->forceFill([
                'status' => 'resolved',
                'acknowledged_by' => $locked->acknowledged_by ?: $user->id,
                'acknowledged_at' => $locked->acknowledged_at ?: now(),
                'resolved_by' => $user->id,
                'resolved_at' => now(),
            ])->save();
        });

        return response()->json([
            'message' => 'Distress signal resolved.',
            'data' => $this->responderPayload($this->freshAlert($emergencyAlert)),
        ]);
    }


    public function destroy(
        Request $request,
        MobileEmergencyAlert $emergencyAlert
    ): JsonResponse {
        $this->authorizeResponder($request);

        $deleted = $this->deleteAlertIds([(int) $emergencyAlert->id]);

        return response()->json([
            'message' => $deleted > 0
                ? 'Distress signal deleted.'
                : 'Distress signal was already removed.',
            'data' => [
                'deleted_count' => $deleted,
            ],
        ]);
    }

    public function destroyAll(Request $request): JsonResponse
    {
        $this->authorizeResponder($request);

        $ids = MobileEmergencyAlert::query()
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $deleted = $this->deleteAlertIds($ids);

        return response()->json([
            'message' => $deleted === 1
                ? '1 distress signal deleted.'
                : "{$deleted} distress signals deleted.",
            'data' => [
                'deleted_count' => $deleted,
            ],
        ]);
    }

    private function deleteAlertIds(array $ids): int
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $ids),
            fn (int $id): bool => $id > 0
        )));

        if ($ids === []) {
            return 0;
        }

        return DB::transaction(function () use ($ids): int {
            UserNotification::query()
                ->where('type', 'mobile_emergency')
                ->whereIn('source_id', $ids)
                ->delete();

            return MobileEmergencyAlert::query()
                ->whereIn('id', $ids)
                ->delete();
        });
    }
    private function authorizeResponder(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401, 'Authentication is required.');
        abort_unless(
            $user->isActive() && ($user->isAdmin() || $user->isOfficial() || $user->isDeru()),
            403,
            'Only active administrators and officials may manage distress signals.'
        );

        return $user;
    }

    private function freshAlert(MobileEmergencyAlert $alert): MobileEmergencyAlert
    {
        return $alert->fresh([
            'user:id,name,email,role,contact_number,address,profile_photo_path',
            'acknowledgedBy:id,name',
            'resolvedBy:id,name',
        ]);
    }

    private function responderPayload(MobileEmergencyAlert $alert): array
    {
        $data = $this->payload($alert);
        $data['has_reporter_photo'] = filled($alert->user?->profile_photo_path);
        return $data;
    }

    private function payload(MobileEmergencyAlert $alert): array
    {
        return [
            'id' => $alert->id,
            'alert_code' => $alert->alert_code,
            'status' => $alert->status,
            'identified' => $alert->user_id !== null,
            'display_name' => $alert->display_name,
            'user' => $alert->user ? [
                'id' => $alert->user->id,
                'name' => $alert->user->name,
                'email' => $alert->user->email,
                'role' => $alert->user->role,
                'contact_number' => $alert->user->contact_number,
                'address' => $alert->user->address,
            ] : null,
            'emergency_details' => $alert->emergency_details,
            'contact_number' => $alert->contact_number,
            'latitude' => $alert->latitude,
            'longitude' => $alert->longitude,
            'accuracy_meters' => $alert->accuracy_meters,
            'location_source' => $alert->location_source,
            'triggered_at' => $alert->triggered_at?->toIso8601String(),
            'reported_at' => $alert->website_reported_at?->toIso8601String(),
            'reported_location_address' => $alert->reported_location_address,
            'acknowledged_at' => $alert->acknowledged_at?->toIso8601String(),
            'acknowledged_by' => $alert->acknowledgedBy ? [
                'id' => $alert->acknowledgedBy->id,
                'name' => $alert->acknowledgedBy->name,
            ] : null,
            'resolved_at' => $alert->resolved_at?->toIso8601String(),
            'resolved_by' => $alert->resolvedBy ? [
                'id' => $alert->resolvedBy->id,
                'name' => $alert->resolvedBy->name,
            ] : null,
        ];
    }
}
