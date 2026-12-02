<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RecordsOperationalActivity;
use App\Models\Barangay;
use App\Services\OfficialWorkService;
use App\Support\DaoBarangays;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class OfficialOperationsController extends Controller
{
    use RecordsOperationalActivity;

    private function authorizeOfficial(Request $request): void
    {
        abort_unless($request->user()?->isOfficial() && $request->user()->isActive(), 403);
    }

    public function roster(Request $request): View
    {
        $this->authorizeOfficial($request);
        $officials = OfficialWorkService::activeOfficials()->with('employee.barangay')->orderBy('name')->paginate(15);
        $duties = DB::table('official_work_duty as d')->leftJoin('barangays as b', 'b.id', '=', 'd.barangay_id')->whereIn('d.user_id', $officials->pluck('id'))->select('d.*', 'b.barangay_name')->get()->keyBy('user_id');
        $mine = DB::table('official_work_duty')->where('user_id', $request->user()->id)->first();
        $barangays = Barangay::query()->whereIn('barangay_name', DaoBarangays::names())->orderBy('barangay_name')->get(['id','barangay_name']);
        return view('official.operations.roster', compact('officials', 'duties', 'mine', 'barangays'));
    }

    public function duty(Request $request): RedirectResponse
    {
        $this->authorizeOfficial($request);
        $data = $request->validate(['on_duty' => ['required', 'boolean'], 'barangay_id' => ['nullable', 'integer', Rule::exists('barangays','id')->where(fn ($q) => $q->whereIn('barangay_name', DaoBarangays::names()))]]);
        $now = now();
        DB::table('official_work_duty')->upsert([['user_id' => $request->user()->id, 'barangay_id' => $data['barangay_id'] ?? null, 'shift' => 'unspecified', 'on_duty' => (bool) $data['on_duty'], 'created_at' => $now, 'updated_at' => $now]], ['user_id'], ['barangay_id', 'on_duty', 'updated_at']);
        $this->recordOperationalActivity('official_roster.duty_updated', 'official_roster', 'Official duty status updated.', $data, $request);
        return back()->with('success', 'Duty status updated.');
    }

    public function index(Request $request): View
    {
        $this->authorizeOfficial($request);
        $userId = $request->user()->id;
        // Reviewing this module acknowledges its transient sound events, not task state.
        if (\Illuminate\Support\Facades\Schema::hasTable('website_audio_deliveries')) {
            DB::table('website_audio_deliveries')->where('user_id',$userId)->where('channel','task')->where('issued_at_ms','<=',now()->getTimestampMs())->delete();
        }
        // Officials coordinate incident response; all tasks are operational staff records.
        $tasks = DB::table('official_work_tasks as t')->leftJoin('users as creator', 'creator.id', '=', 't.created_by')->leftJoin('barangays as b', 'b.id', '=', 't.barangay_id')->leftJoin('incidents as i', 'i.id', '=', 't.incident_id')->select('t.*', 'creator.name as creator_name', 'b.barangay_name', 'i.id as existing_incident_id')->latest('t.id')->paginate(15);
        $responses = DB::table('official_work_responses as r')->leftJoin('users as u', 'u.id', '=', 'r.user_id')->whereIn('r.task_id', $tasks->pluck('id'))->select('r.*', 'u.name as responder_name')->get()->groupBy('task_id');
        $barangays = Barangay::query()->whereIn('barangay_name', DaoBarangays::names())->orderBy('barangay_name')->get(['id','barangay_name']);
        return view('official.operations.tasks', compact('tasks', 'responses', 'barangays', 'userId'));
    }

    public function store(Request $request, OfficialWorkService $work): RedirectResponse
    {
        $this->authorizeOfficial($request);
        $data = $request->validate([
            'title' => ['required','string','max:255'], 'description' => ['nullable','string','max:3000'],
            'location' => ['nullable','string','max:500'],
            'barangay_id' => ['required','integer',Rule::exists('barangays','id')->where(fn ($q) => $q->whereIn('barangay_name', DaoBarangays::names()))],
            'task_datetime' => ['nullable','date'], 'due_at' => ['nullable','date','after_or_equal:task_datetime'],
            'priority' => ['required',Rule::in(['low','normal','high','urgent'])],
        ]);
        $id = $work->create($request->user(), $data);
        $this->recordOperationalActivity('official_task.created', 'official_task', 'Response task created.', ['task_id' => $id], $request);
        return redirect()->route('official.tasks.index')->with('success', 'Response task created.');
    }

    public function respond(Request $request, int $task): RedirectResponse
    {
        $this->authorizeOfficial($request);
        $data = $request->validate(['response_status' => ['required', Rule::in(['accepted','declined'])], 'response_note' => ['nullable','string','max:1000']]);
        DB::transaction(function () use ($request, $task, $data): void {
            $record = DB::table('official_work_tasks')->where('id', $task)->lockForUpdate()->first();
            abort_unless($record, 404);
            $response = DB::table('official_work_responses')->where('task_id', $task)->where('user_id', $request->user()->id)->lockForUpdate()->first();
            abort_unless($response, 403);
            if ($record->status !== 'open' || $response->response_status !== 'pending') {
                throw ValidationException::withMessages(['response_status' => 'Only pending responses to open tasks can be changed.']);
            }
            DB::table('official_work_responses')->where('id', $response->id)->update(['response_status' => $data['response_status'], 'response_note' => $data['response_note'] ?? null, 'responded_at' => now(), 'updated_at' => now()]);
            DB::table('official_work_tasks')->where('id', $task)->update(['updated_at' => now()]);
            if (OfficialWorkService::activeOfficials()->whereKey($record->created_by)->exists())
                \App\Services\WebsiteAudioDelivery::emit((int) $record->created_by, (int) $request->user()->id, 'low', 'task', null, $task);
        });
        $this->recordOperationalActivity('official_task.responded', 'official_task', 'Response task answered.', ['task_id' => $task, 'response_status' => $data['response_status']], $request);
        return back()->with('success', 'Response recorded.');
    }

    public function status(Request $request, int $task): RedirectResponse
    {
        $this->authorizeOfficial($request);
        $data = $request->validate(['status' => ['required', Rule::in(['closed','cancelled'])]]);
        DB::transaction(function () use ($request, $task, $data): void {
            $record = DB::table('official_work_tasks')->where('id', $task)->lockForUpdate()->first();
            abort_unless($record, 404);
            // Manual tasks: creator only. Incident-derived tasks: operational officials coordinate.
            abort_unless($record->incident_id !== null || (int) $record->created_by === (int) $request->user()->id, 403);
            if ($record->status !== 'open') {
                throw ValidationException::withMessages(['status' => 'Only open tasks may be closed or cancelled.']);
            }
            DB::table('official_work_tasks')->where('id', $task)->update(['status' => $data['status'], 'updated_at' => now()]);
            $recipients = OfficialWorkService::activeOfficials()->whereIn('id', DB::table('official_work_responses')->where('task_id',$task)->select('user_id'))->pluck('id');
            foreach ($recipients as $recipient) \App\Services\WebsiteAudioDelivery::emit((int)$recipient, (int)$request->user()->id, 'low', 'task', null, $task);
        });
        $this->recordOperationalActivity('official_task.status_updated', 'official_task', 'Response task status changed.', ['task_id' => $task, 'status' => $data['status'], 'previous_status' => 'open', 'new_status' => $data['status']], $request);
        return back()->with('success', 'Task status updated.');
    }
}
