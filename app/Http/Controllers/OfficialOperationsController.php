<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RecordsOperationalActivity;
use App\Models\Barangay;
use App\Services\OfficialRosterService;
use App\Support\DaoBarangays;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class OfficialOperationsController extends Controller
{
    use RecordsOperationalActivity;

    private function authorizeOfficial(Request $request): void
    {
        abort_unless(($request->user()?->isOfficial() || $request->user()?->isDeru()) && $request->user()->isActive(), 403);
    }

    public function roster(Request $request): View
    {
        $actor = $request->user();
        $this->authorizeOfficial($request);
        $officials = OfficialRosterService::activeOfficials($request->user()->isDeru())->with('employee.barangay')->orderBy('name')->paginate(15);
        $duties = DB::table('official_work_duty as d')->leftJoin('barangays as b', 'b.id', '=', 'd.barangay_id')->whereIn('d.user_id', $officials->pluck('id'))->select('d.*', 'b.barangay_name')->get()->keyBy('user_id');
        $mine = DB::table('official_work_duty')->where('user_id', $request->user()->id)->first();
        $barangays = Barangay::query()->whereIn('barangay_name', DaoBarangays::names())->orderBy('barangay_name')->get(['id','barangay_name']);
        $roster = app(\App\Services\OfficialRosterService::class);
        $activity = $roster->activity($officials->pluck('id')->all());
        $totalOfficials = $officials->total();
        $onDutyCount = OfficialRosterService::onDutyCount($request->user()->isDeru());
        $canSetDuty = $actor->isOfficial() || $actor->isDeru();
        return view('official.operations.roster', compact('officials', 'duties', 'mine', 'barangays', 'activity', 'totalOfficials', 'onDutyCount', 'canSetDuty'));
    }

    public function duty(Request $request): RedirectResponse
    {
        $this->authorizeOfficial($request);
        $data = $request->validate(['on_duty' => ['required', 'boolean'], 'barangay_id' => ['nullable', 'integer', Rule::exists('barangays','id')->where(fn ($q) => $q->whereIn('barangay_name', DaoBarangays::names()))]]);
        app(OfficialRosterService::class)->setDuty((int) $request->user()->id, (bool) $data['on_duty'], isset($data['barangay_id']) ? (int) $data['barangay_id'] : null);
        $this->recordOperationalActivity('official_roster.duty_updated', 'official_roster', 'Official duty status updated.', $data, $request);
        return back()->with('success', 'Duty status updated.');
    }
}
