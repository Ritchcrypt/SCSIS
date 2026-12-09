<?php

namespace App\Http\Controllers;

use App\Models\MobileEmergencyAlert;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\WebsiteEmergencyTypes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MobileEmergencyAlertController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $this->authorizeResponder($request);

        $pulse = [
            'latest' => (int) MobileEmergencyAlert::query()->max('id'),
            'active' => MobileEmergencyAlert::query()->where('status', 'active')->count(),
        ];
        if ($request->boolean('sos_pulse')) {
            return response()->json($pulse)->header('Cache-Control', 'private, no-store');
        }
        $rawName = $request->query('q');
        $name = is_string($rawName) ? mb_substr(trim($rawName), 0, 255) : '';
        $rawStatus = $request->query('status');
        $status = in_array($rawStatus, ['active', 'acknowledged', 'resolved'], true) ? $rawStatus : '';
        $rawField = $request->query('search_field');
        $field = is_string($rawField) && array_key_exists($rawField, MobileEmergencyAlert::SEARCH_FIELDS) ? $rawField : ($name === '' ? 'all' : 'name');
        $alerts = MobileEmergencyAlert::query()
            ->websiteListFilter($name, $status, $field)
            ->with('user:id,name,role')
            ->latest('triggered_at')
            ->latest('id')
            ->paginate(20)->appends(array_filter(['q' => $name, 'status' => $status, 'search_field' => $field], fn ($value) => $value !== ''));

        return view('emergency-alerts.index', [
            'alerts' => $alerts,
            'pulse' => $pulse,
            'searchName' => $name,
            'searchStatus' => $status,
            'searchField' => $field,
            'searchFields' => MobileEmergencyAlert::SEARCH_FIELDS,
        ]);
    }

    public function manageEmergencyTypes(Request $request): RedirectResponse
    {
        $actor = $this->authorizeResponder($request);
        abort_unless($actor->isAdmin(), 403);
        abort_unless(WebsiteEmergencyTypes::available(), 503);
        $action = $request->validate(['type_action'=>['required','in:add,remove']])['type_action'];
        if ($action === 'add') {
            $label = $request->validate(['type_label'=>['required','string','max:100']])['type_label'];
            $key = WebsiteEmergencyTypes::add($label);
            $label = WebsiteEmergencyTypes::options()[$key];
        } else {
            $key = $request->validate(['type_key'=>['required','string','max:64']])['type_key'];
            $label = WebsiteEmergencyTypes::remove($key);
        }
        app(\App\Services\ActivityLogger::class)->record('distress_signal.emergency_type_updated', 'configuration', 'Emergency type updated.', $actor, null, ['action'=>$action,'type'=>$label], $request);
        return redirect()->route('distress-signal.create')->with('success', $action === 'add' ? 'Emergency type saved.' : 'Emergency type removed.');
    }

    public function show(Request $request, MobileEmergencyAlert $emergencyAlert): View
    {
        $actor = $this->authorizeResponder($request);

        $emergencyAlert->load([
            'user',
            'acknowledgedBy',
            'resolvedBy',
        ]);

        return view('emergency-alerts.show', [
            'alert' => $emergencyAlert,
            'emergencyAddress' => \App\Support\DistressAddressLookup::find($emergencyAlert),
            'rosterOnDuty' => \App\Services\OfficialRosterService::onDutyCount(),
            'responderOnDuty' => (bool) app(\App\Services\OfficialRosterService::class)->dutyMap([$actor->id])->get($actor->id, false),
        ]);
    }

    public function reporterPhoto(Request $request, MobileEmergencyAlert $emergencyAlert, \App\Services\SecureUploadService $uploads): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $this->authorizeResponder($request);
        $reporter = $emergencyAlert->user;
        abort_unless($reporter && filled($reporter->profile_photo_path), 404);
        $file = $uploads->resolve($reporter->profile_photo_path, ['profile-photos'], (array) config('secure_uploads.policies.profile_photo.allowed_mime_types', []));
        abort_unless($file && in_array($file['mime_type'], ['image/jpeg','image/png','image/webp'], true), 404);
        $response = response()->file($file['absolute_path'], ['Content-Type' => $file['mime_type'], 'X-Content-Type-Options' => 'nosniff']);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');
        return $response;
    }

    public function acknowledge(Request $request, MobileEmergencyAlert $emergencyAlert): RedirectResponse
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

        return back()->with('success', 'Mobile SOS acknowledged.');
    }

    public function resolve(Request $request, MobileEmergencyAlert $emergencyAlert): RedirectResponse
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

        return back()->with('success', 'Mobile SOS resolved.');
    }


    public function destroy(
        Request $request,
        MobileEmergencyAlert $emergencyAlert
    ): RedirectResponse {
        $user = $this->authorizeResponder($request);

        $this->deleteAlertIds([(int) $emergencyAlert->id]);

        return redirect()
            ->to($this->indexUrl($user))
            ->with('success', 'Distress signal deleted.');
    }

    public function destroyAll(Request $request): RedirectResponse
    {
        $this->authorizeResponder($request);

        $ids = MobileEmergencyAlert::query()
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $deleted = $this->deleteAlertIds($ids);

        return back()->with(
            'success',
            $deleted === 1
                ? '1 distress signal deleted.'
                : "{$deleted} distress signals deleted."
        );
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
            // Incoming responder alerts open the Distress Signal record.
            // Remove only those source links so deleted SOS records cannot
            // leave stale responder bell items. Reporter lifecycle messages
            // remain as the sender's notification history and open Dashboard.
            UserNotification::query()
                ->where('type', 'mobile_emergency')
                ->whereIn('source_id', $ids)
                ->delete();

            return MobileEmergencyAlert::query()
                ->whereIn('id', $ids)
                ->delete();
        });
    }

    private function indexUrl(User $user): string
    {
        return $user->isAdmin()
            ? route('admin.mobile-sos.index')
            : route($user->isDeru() ? 'deru.mobile-sos.index' : 'official.mobile-sos.index');
    }
    private function authorizeResponder(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403, 'Authentication is required.');
        abort_unless(
            $user->isActive() && ($user->isAdmin() || $user->isOfficial() || $user->isDeru()),
            403,
            'Only active Admin and Official accounts may manage Mobile SOS alerts.'
        );

        return $user;
    }
}
