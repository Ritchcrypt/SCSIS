<?php

namespace App\Http\Controllers;

use App\Models\MobileEmergencyAlert;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/** Temporary, opt-in sharing. The SOS location and audit record are never modified. */
class DistressLiveResponderController extends Controller
{
    private const TTL = 60;
    private const FRESH = 30;

    private function response(array $data, int $code = 200): JsonResponse
    {
        return response()->json($data, $code)->header('Cache-Control', 'private, no-store');
    }

    private function key(MobileEmergencyAlert $alert): string
    {
        return 'sos-live-responder-v2:'.$alert->getKey();
    }

    private function state(MobileEmergencyAlert $alert): ?array
    {
        $value = Cache::store('database')->get($this->key($alert));
        if (!is_string($value)) return null;
        try {
            $data = json_decode(Crypt::decryptString($value), true, 512, JSON_THROW_ON_ERROR);
            return is_array($data) ? $data : null;
        } catch (\Illuminate\Contracts\Encryption\DecryptException|\JsonException $exception) {
            // Old key/corrupt cache: fail closed, do not disclose data.
            return null;
        }
    }

    private function saveState(MobileEmergencyAlert $alert, array $state): void
    {
        if (!Cache::store('database')->put($this->key($alert), Crypt::encryptString(json_encode($state, JSON_THROW_ON_ERROR)), self::TTL)) {
            throw new \RuntimeException('Live sharing cache write failed.');
        }
    }

    private function isResponder(User $user): bool
    {
        return $user->isActive() && ($user->isAdmin() || $user->isOfficial() || $user->isDeru());
    }

    private function shareable(MobileEmergencyAlert $alert): bool
    {
        return $alert->user_id !== null && (
            ($alert->source === 'website' && $alert->installation_id === 'website-user-'.(int) $alert->user_id)
            || ($alert->source === 'mobile' && $alert->device_id !== null)
        );
    }

    private function sessions(MobileEmergencyAlert $alert): array
    {
        $sessions = $this->state($alert) ?? [];
        $now = now()->timestamp;
        return array_filter($sessions, static fn ($entry) => is_array($entry)
            && (int) ($entry['updated_at'] ?? 0) > $now - self::TTL);
    }

    private function sessionStatus(?array $session): string
    {
        if (!$session) return 'not_sharing';
        if (empty($session['fix'])) return 'waiting';
        return now()->timestamp - (int) $session['fix']['captured_at'] >= self::FRESH ? 'stale' : 'live';
    }

    private function isReporter(User $user, MobileEmergencyAlert $alert): bool
    {
        return $user->isActive() && ($user->isResident() || $user->isOfficial() || $user->isAdmin() || $user->isDeru())
            && (int) $alert->user_id === (int) $user->id
            && $this->shareable($alert);
    }

    public function show(Request $request, MobileEmergencyAlert $emergencyAlert): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        return DB::transaction(function () use ($user, $emergencyAlert): JsonResponse {
            $alert = MobileEmergencyAlert::query()->lockForUpdate()->findOrFail($emergencyAlert->id);
            $reporter = $this->isReporter($user, $alert);
            $staff = $this->isResponder($user);
            abort_unless($reporter || $staff, 403);
            if ($alert->status === 'resolved') {
                Cache::store('database')->forget($this->key($alert));
                return $this->response(['state'=>'resolved', 'own_state'=>'resolved', 'responders'=>[]]);
            }
            if (!$this->shareable($alert) || !in_array($alert->status, ['active','acknowledged'], true)) {
                return $this->response(['state'=>'not_sharing','own_state'=>'not_sharing','responders'=>[]]);
            }
            $sessions = $this->sessions($alert);
            $reporterSession = $sessions['reporter'] ?? null;
            $own = $staff ? $this->sessionStatus($sessions[$user->id] ?? null) : $this->sessionStatus($reporterSession);
            $reporterFix = null;
            if ($staff && $this->sessionStatus($reporterSession) === 'live') {
                $owner = User::query()->find($alert->user_id);
                if ($owner && $owner->isResident() && $this->isReporter($owner, $alert)) {
                    $fix = $reporterSession['fix'];
                    $reporterFix = ['id'=>(int) $owner->id, 'responder_name'=>$owner->name, 'role'=>'Resident',
                        'latitude'=>$fix['latitude'], 'longitude'=>$fix['longitude'], 'accuracy'=>$fix['accuracy'],
                        'age_seconds'=>max(0, now()->timestamp - (int) $fix['captured_at'])];
                }
            }
            // Only the reporter receives other people's coordinates. Staff only need their own session status.
            if (!$reporter) return $this->response(['state'=>$own,'own_state'=>$own,'responders'=>[],'reporter'=>$reporterFix,'can_share'=>true]);
            $responders = []; $waiting = false; $stale = false;
            unset($sessions['reporter']);
            $accounts = User::query()->whereIn('id', array_keys($sessions))->get()->keyBy('id');
            foreach ($sessions as $id => $session) {
                $account = $accounts->get($id);
                if (!$account || !$this->isResponder($account)) continue;
                $status = $this->sessionStatus($session);
                if ($status === 'waiting') { $waiting = true; continue; }
                if ($status === 'stale') { $stale = true; continue; }
                if ($status !== 'live') continue;
                $fix = $session['fix'];
                $responders[] = ['id'=>(int) $account->id, 'responder_name'=>$account->name,
                    'role'=>\App\Support\WebsiteRoleLabel::format($account->role === 'dao' ? 'official' : $account->role),
                    'latitude'=>$fix['latitude'], 'longitude'=>$fix['longitude'], 'accuracy'=>$fix['accuracy'],
                    'age_seconds'=>max(0, now()->timestamp - (int) $fix['captured_at'])];
            }
            $state = $responders ? 'live' : ($waiting ? 'waiting' : ($stale ? 'stale' : ($alert->status === 'active' ? 'awaiting' : 'not_sharing')));
            return $this->response(['state'=>$state,'own_state'=>$own,'responders'=>$responders,'can_share'=>$staff || $user->isResident()]);
        });
    }

    public function update(Request $request, MobileEmergencyAlert $emergencyAlert): JsonResponse
    {
        return $this->write($request, $emergencyAlert, false);
    }

    public function updateReporter(Request $request, MobileEmergencyAlert $emergencyAlert): JsonResponse
    {
        return $this->write($request, $emergencyAlert, true);
    }

    private function write(Request $request, MobileEmergencyAlert $emergencyAlert, bool $reporter): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && ($reporter
            ? ($user->isResident() && $this->isReporter($user, $emergencyAlert))
            : $this->isResponder($user)), 403);
        $data = $request->validate([
            'action'=>['required','in:start,position,stop'], 'session'=>['required','uuid'],
            'latitude'=>['required_if:action,position','nullable','numeric','between:-90,90'],
            'longitude'=>['required_if:action,position','nullable','numeric','between:-180,180'],
            'accuracy'=>['required_if:action,position','nullable','numeric','between:0,100000'],
            'captured_at'=>['required_if:action,position','nullable','integer','min:1'],
        ]);
        return DB::transaction(function () use ($user, $emergencyAlert, $data, $reporter): JsonResponse {
            $alert = MobileEmergencyAlert::query()->lockForUpdate()->findOrFail($emergencyAlert->id);
            abort_unless($this->shareable($alert) && ($reporter
                ? ($user->isResident() && $this->isReporter($user, $alert))
                : $this->isResponder($user)), 403);
            if (!in_array($alert->status, ['active','acknowledged'], true)) return $this->response(['state'=>$alert->status === 'resolved' ? 'resolved' : 'awaiting'], 409);
            $key = $this->key($alert);
            $sessions = $this->sessions($alert);
            $actor = $reporter ? 'reporter' : (int) $user->id;
            $state = $sessions[$actor] ?? null;
            if ($data['action'] === 'start') {
                // Explicit opt-in per account. A new tab replaces only that account's session.
                $sessions[$actor] = ['session'=>$data['session'], 'fix'=>null, 'updated_at'=>now()->timestamp];
                $this->saveState($alert, $sessions);
                return $this->response(['state'=>'waiting']);
            }
            if (!$state || !hash_equals((string) ($state['session'] ?? ''), $data['session'])) {
                return $this->response(['state'=>'not_sharing'], 409);
            }
            if ($data['action'] === 'stop') {
                unset($sessions[$actor]);
                if ($sessions) $this->saveState($alert, $sessions);
                else Cache::store('database')->forget($key);
                return $this->response(['state'=>'not_sharing']);
            }
            $now = now()->timestamp;
            $captured = (int) $data['captured_at'];
            if ($captured > $now + 5 || $captured <= $now - self::FRESH) return $this->response(['state'=>'stale'], 422);
            $previous = $state['fix']['captured_at'] ?? 0;
            if ($captured < $previous) return $this->response(['state'=>'waiting'], 409);
            // Equal timestamp must not extend the life of an old sample; freshness is always based on capture time.
            $state['fix'] = ['latitude'=>(float) $data['latitude'], 'longitude'=>(float) $data['longitude'],
                'accuracy'=>(float) $data['accuracy'], 'captured_at'=>min($captured, $now)];
            $state['updated_at'] = $now;
            $sessions[$actor] = $state;
            $this->saveState($alert, $sessions);
            return $this->response(['state'=>'live']);
        });
    }
}
