@extends('layouts.admin')
@section('content')
<div class="space-y-5">
    <div><h1 class="text-3xl font-bold text-slate-900">Response Tasks</h1><p class="text-slate-500">Coordinate response assignments, track replies and close completed work.</p></div>
    @if(session('success')) <div class="rounded-xl bg-green-50 p-3 text-green-800">{{ session('success') }}</div> @endif
    @if($errors->any()) <div class="rounded-xl bg-red-50 p-3 text-red-800">{{ $errors->first() }}</div> @endif
    <details class="rounded-2xl border border-slate-200 bg-white p-5" @if($errors->has('title') || $errors->has('barangay_id')) open @endif>
        <summary class="cursor-pointer font-semibold text-slate-900">Create response task</summary>
        <form method="POST" action="{{ route('official.tasks.store') }}" class="mt-4 grid gap-4 md:grid-cols-2">
            @csrf
            <label class="text-sm font-semibold">Title<input name="title" value="{{ old('title') }}" required maxlength="255" class="mt-1 block w-full rounded-lg border-slate-300"></label>
            <label class="text-sm font-semibold">Barangay<select name="barangay_id" required class="mt-1 block w-full rounded-lg border-slate-300"><option value="">Select barangay</option>@foreach($barangays as $barangay)<option value="{{ $barangay->id }}" @selected((string)old('barangay_id') === (string)$barangay->id)>{{ $barangay->barangay_name }}</option>@endforeach</select></label>
            <label class="text-sm font-semibold md:col-span-2">Description<textarea name="description" maxlength="3000" rows="3" class="mt-1 block w-full rounded-lg border-slate-300">{{ old('description') }}</textarea></label>
            <label class="text-sm font-semibold">Location<input name="location" maxlength="500" value="{{ old('location') }}" class="mt-1 block w-full rounded-lg border-slate-300"></label>
            <label class="text-sm font-semibold">Priority<select name="priority" required class="mt-1 block w-full rounded-lg border-slate-300">@foreach(['low','normal','high','urgent'] as $priority)<option value="{{ $priority }}" @selected(old('priority','normal') === $priority)>{{ ucfirst($priority) }}</option>@endforeach</select></label>
            <label class="text-sm font-semibold">Start<input type="datetime-local" name="task_datetime" value="{{ old('task_datetime') }}" class="mt-1 block w-full rounded-lg border-slate-300"></label>
            <label class="text-sm font-semibold">Due<input type="datetime-local" name="due_at" value="{{ old('due_at') }}" class="mt-1 block w-full rounded-lg border-slate-300"></label>
            <p class="text-xs text-slate-500 md:col-span-2">Offers go to active officials in the selected barangay. If none are available, offers go to all active officials.</p>
            <div><button class="rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white">Create task</button></div>
        </form>
    </details>
    @forelse($tasks as $task)
        @php($rows = $responses->get($task->id, collect()))
        @php($mine = $rows->first(fn($row) => (int)$row->user_id === (int)$userId))
        <article class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-start justify-between gap-3"><div><h2 class="text-lg font-bold text-slate-900">{{ $task->title }}</h2><p class="text-sm text-slate-500">{{ $task->barangay_name ?? 'No barangay' }} · {{ $task->creator_name ?? 'Former account' }} · {{ ucfirst($task->priority) }} priority</p></div><span class="rounded-full bg-slate-100 px-3 py-1 text-sm font-semibold text-slate-700">{{ ucfirst($task->status) }}</span></div>
            @if($task->existing_incident_id)<a class="text-sm font-semibold text-blue-700 underline" href="{{ route('official.incidents.show', $task->incident_id) }}">Incident #{{ $task->incident_id }}</a>@endif
            @if($task->description)<p class="whitespace-pre-wrap break-words text-sm">{{ $task->description }}</p>@endif
            @if($task->location)<p class="text-sm">Location: {{ $task->location }}</p>@endif
            @if($task->task_datetime || $task->due_at)<p class="text-sm">Start: {{ $task->task_datetime ?? 'Not set' }} · Due: {{ $task->due_at ?? 'Not set' }}</p>@endif
            @if($task->fallback_used)<p class="text-sm text-amber-700">Barangay fallback used.</p>@endif
            <p class="text-sm font-semibold">{{ $rows->where('response_status','accepted')->count() }} accepted · {{ $rows->where('response_status','declined')->count() }} declined · {{ $rows->where('response_status','pending')->count() }} pending</p>
            <details><summary class="cursor-pointer text-sm font-semibold">View response records</summary><div class="mt-2 divide-y divide-slate-200">@forelse($rows as $row)<div class="py-2 text-sm"><span class="font-semibold">{{ $row->responder_name ?? 'Former account' }}</span> — {{ ucfirst($row->response_status) }} @if($row->response_note)<p class="break-words text-slate-600">{{ $row->response_note }}</p>@endif</div>@empty<p class="py-2 text-sm text-slate-500">No eligible recipients at creation.</p>@endforelse</div></details>
            @if($mine && $task->status === 'open' && $mine->response_status === 'pending')
                <form method="POST" action="{{ route('official.tasks.respond', $task->id) }}" class="flex flex-wrap items-end gap-2">@csrf @method('PATCH')<label class="text-sm font-semibold">Response note (optional)<input name="response_note" maxlength="1000" class="mt-1 block rounded-lg border-slate-300"></label><button name="response_status" value="accepted" class="rounded-lg bg-green-700 px-4 py-2 text-white">Accept</button><button name="response_status" value="declined" class="rounded-lg bg-slate-700 px-4 py-2 text-white">Decline</button></form>
            @endif
            @if($task->status === 'open' && ($task->incident_id !== null || (int)$task->created_by === (int)$userId))
                <form method="POST" action="{{ route('official.tasks.status', $task->id) }}" class="flex flex-wrap gap-2">@csrf @method('PATCH')<button name="status" value="closed" class="rounded-lg border border-green-700 px-4 py-2 font-semibold text-green-800">Close task</button><button name="status" value="cancelled" class="rounded-lg border border-red-700 px-4 py-2 font-semibold text-red-800">Cancel task</button></form>
            @endif
        </article>
    @empty <div class="rounded-xl border border-slate-200 bg-white p-5 text-slate-500">No response tasks yet.</div> @endforelse
    {{ $tasks->links() }}
</div>
@endsection
