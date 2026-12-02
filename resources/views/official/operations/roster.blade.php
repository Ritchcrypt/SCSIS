@extends('layouts.admin')
@section('content')
<div class="space-y-5">
    <div><h1 class="text-3xl font-bold text-slate-900">Official Roster</h1><p class="text-slate-500">Active officials, assigned barangays and duty status.</p></div>
    @if(session('success')) <div class="rounded-xl bg-green-50 p-3 text-green-800">{{ session('success') }}</div> @endif
    @if($errors->any()) <div class="rounded-xl bg-red-50 p-3 text-red-800">{{ $errors->first() }}</div> @endif
    <form method="POST" action="{{ route('official.roster.duty') }}" class="flex flex-wrap items-end gap-4 rounded-2xl border border-slate-200 bg-white p-5">
        @csrf @method('PATCH')
        <label class="space-y-1 text-sm font-semibold">Operational barangay<select name="barangay_id" class="block rounded-lg border-slate-300"><option value="">Use employee assignment</option>@foreach($barangays as $barangay)<option value="{{ $barangay->id }}" @selected((string)old('barangay_id', $mine->barangay_id ?? '') === (string)$barangay->id)>{{ $barangay->barangay_name }}</option>@endforeach</select></label>
        <label class="space-y-1 text-sm font-semibold">My duty status<select name="on_duty" class="block rounded-lg border-slate-300" required><option value="0" @selected(!old('on_duty', $mine->on_duty ?? false))>Off duty</option><option value="1" @selected((bool) old('on_duty', $mine->on_duty ?? false))>On duty</option></select></label>
        <button class="rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white">Save duty status</button>
    </form>
    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm"><thead class="bg-slate-100 text-slate-700"><tr><th class="p-4">Name</th><th class="p-4">Barangay</th><th class="p-4">Duty status</th></tr></thead><tbody class="divide-y divide-slate-200">
        @forelse($officials as $official)
            @php($duty = $duties->get($official->id))
            <tr><td class="p-4 font-semibold">{{ $official->name }}</td><td class="p-4">{{ $duty->barangay_name ?? $official->employee?->barangay?->barangay_name ?? 'Not assigned' }}</td><td class="p-4"><span class="rounded-full px-3 py-1 {{ ($duty->on_duty ?? false) ? 'bg-green-100 text-green-800' : 'bg-slate-100 text-slate-700' }}">{{ ($duty->on_duty ?? false) ? 'On duty' : 'Off duty' }}</span></td></tr>
        @empty <tr><td colspan="3" class="p-5 text-slate-500">No active officials.</td></tr> @endforelse
        </tbody></table>
    </div>
    {{ $officials->links() }}
</div>
@endsection
