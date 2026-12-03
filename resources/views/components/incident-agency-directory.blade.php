@if (\App\Support\WebsiteEscalationAgencies::ready())
    <details class="tn-agency-editor mx-6 mb-4 rounded-xl border border-slate-300 p-3" @if($errors->has('agency_name') || $errors->has('reason_title') || $errors->has('reason_description')) open @endif>
        <summary class="tn-agency-summary cursor-pointer text-sm font-bold"><span>Add / remove agencies</span><span class="tn-agency-chevron" aria-hidden="true">▾</span></summary>
        <form method="POST" action="{{ route($routePrefix.'incidents.agencies.update', $incident) }}" class="mt-3 grid gap-3">
            @csrf
            <input type="hidden" name="agency_action" value="add">
            <label class="min-w-0 text-sm font-semibold">Agency name<input name="agency_name" maxlength="80" required value="{{ old('agency_action') === 'add' ? old('agency_name') : '' }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></label>
            @if (\App\Support\WebsiteEscalationAgencies::presetsReady())
                <label class="text-sm font-semibold">Premade reason title (optional)<input name="reason_title" maxlength="100" value="{{ old('reason_title') }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></label>
                <label class="text-sm font-semibold">Premade description (optional)<textarea name="reason_description" maxlength="2000" rows="3" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('reason_description') }}</textarea></label>
            @endif
            <button type="submit" class="justify-self-start rounded-xl bg-blue-700 px-4 py-2 text-sm font-bold text-white">Add / update agency</button>
        </form>
        <form method="POST" action="{{ route($routePrefix.'incidents.agencies.update', $incident) }}" class="mt-4 grid gap-2 border-t border-slate-200 pt-3" data-confirm="Remove this agency from the available escalation choices? Previous records will remain.">
            @csrf
            <input type="hidden" name="agency_action" value="remove">
            <label for="tnExistingAgency" class="text-sm font-semibold">Existing agency</label>
            <div class="tn-agency-remove-row">
                <select id="tnExistingAgency" name="agency_name" required class="block w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2 text-sm"><option value="">Agency</option>@foreach($agencyOptions as $value=>$label)<option value="{{ $value }}" @selected(old('agency_action') === 'remove' && old('agency_name') === $value)>{{ $label }}</option>@endforeach</select>
                <button type="submit" class="rounded-xl border border-red-300 px-4 py-2 text-sm font-bold text-red-700">Remove agency</button>
            </div>
        </form>
        @error('agency_name')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
        @error('reason_title')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
        @error('reason_description')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
    </details>
@else
    <p class="mx-6 mb-6 rounded-xl border border-amber-300 p-3 text-sm">Run the agency directory migration to enable Add / Remove Agency. The original choices remain available.</p>
@endif
