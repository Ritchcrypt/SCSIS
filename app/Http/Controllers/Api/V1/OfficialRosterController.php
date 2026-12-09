<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\RecordsOperationalActivity;
use App\Models\Barangay;
use App\Services\OfficialRosterService;
use App\Services\SecureUploadService;
use App\Support\DaoBarangays;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

final class OfficialRosterController extends Controller
{
    use RecordsOperationalActivity;

    private function authorizeOfficial(Request $request): void
    {
        abort_unless(($request->user()?->isOfficial() || $request->user()?->isDeru()) && $request->user()->isActive(), 403);
        abort_unless(Schema::hasTable('official_work_duty'), 503, 'Official roster is not available yet.');
    }

    public function index(Request $request, OfficialRosterService $roster): JsonResponse
    {
        $this->authorizeOfficial($request);
        $officials = OfficialRosterService::activeOfficials($request->user()->isDeru())->with('employee.barangay')->orderBy('name')->orderBy('id')->paginate(15);
        $ids = $officials->pluck('id')->all();
        $duties = DB::table('official_work_duty as d')->leftJoin('barangays as b', 'b.id', '=', 'd.barangay_id')
            ->whereIn('d.user_id', $ids)->select('d.*', 'b.barangay_name')->get()->keyBy('user_id');
        $activity = $roster->activity($ids);
        $mine = DB::table('official_work_duty')->where('user_id', $request->user()->id)->first();
        return response()->json(['data' => [
            'officials' => $officials->getCollection()->map(function ($official) use ($duties, $activity) {
                $duty = $duties->get($official->id);
                return [
                    'id' => (int) $official->id,
                    'name' => (string) $official->name,
                    'has_photo' => filled($official->profile_photo_path),
                    'barangay_name' => $duty?->barangay_name ?? $official->employee?->barangay?->barangay_name,
                    'on_duty' => (bool) ($duty?->on_duty ?? false),
                    'open_incidents' => (int) ($activity['incidents']->get($official->id)?->total ?? 0),
                    'distress_signals' => (int) ($activity['sos']->get($official->id)?->total ?? 0),
                ];
            })->values()->all(),
            'total_officials' => $officials->total(),
            'on_duty_count' => OfficialRosterService::onDutyCount($request->user()->isDeru()),
            'current_page' => $officials->currentPage(), 'last_page' => $officials->lastPage(),
            'mine' => ['on_duty' => (bool) ($mine?->on_duty ?? false), 'barangay_id' => $mine?->barangay_id],
            'barangays' => Barangay::query()->whereIn('barangay_name', DaoBarangays::names())->orderBy('barangay_name')->get(['id', 'barangay_name']),
        ]])->header('Cache-Control', 'private, no-store');
    }

    public function duty(Request $request, OfficialRosterService $roster): JsonResponse
    {
        $this->authorizeOfficial($request);
        $data = $request->validate(['on_duty' => ['required', 'boolean'], 'barangay_id' => ['nullable', 'integer', Rule::exists('barangays', 'id')->where(fn ($q) => $q->whereIn('barangay_name', DaoBarangays::names()))]]);
        $roster->setDuty((int) $request->user()->id, (bool) $data['on_duty'], isset($data['barangay_id']) ? (int) $data['barangay_id'] : null);
        $this->recordOperationalActivity('official_roster.duty_updated', 'official_roster', 'Official duty status updated.', $data, $request);
        return response()->json(['message' => 'Duty status updated.']);
    }

    public function photo(Request $request, int $official, SecureUploadService $uploads)
    {
        $this->authorizeOfficial($request);
        abort_unless(Schema::hasColumn('users', 'profile_photo_path'), 404);
        $path = OfficialRosterService::activeOfficials($request->user()->isDeru())->whereKey($official)->value('profile_photo_path');
        $file = $uploads->resolve($path, ['profile-photos'], (array) config('secure_uploads.policies.profile_photo.allowed_mime_types', []));
        abort_unless($file, 404);
        $response = response()->file($file['absolute_path'], ['Content-Type' => $file['mime_type'], 'Content-Disposition' => 'inline', 'X-Content-Type-Options' => 'nosniff']);
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    }
}
