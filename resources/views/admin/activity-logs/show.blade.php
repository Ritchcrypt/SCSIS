@extends('layouts.admin')

@section('title', 'Activity Log Details | TabangNow')

@section('content')
@php
    $eventLabel = \App\Support\WebsiteActivityLogLabel::event($activityLog->event);
    $description = \App\Support\WebsiteActivityLogLabel::description($activityLog);
    $details = \App\Support\WebsiteActivityLogLabel::detailRows($displayMetadata);
    $requestDetails = array_filter([
        'IP Address' => $activityLog->ip_address,
        'Request Route' => $activityLog->route_name,
        'Request Method' => $activityLog->request_method,
        'Browser / Device' => $activityLog->user_agent,
    ], static fn ($value) => $value !== null && $value !== '');
    $hasTarget = filled($activityLog->target_name) || filled($activityLog->target_user_id) || filled($activityLog->target_role);
@endphp
<div class="space-y-4">
    <div class="tn-module-title-row">
        @include('components.module-back-button', ['href' => route('admin.activity-logs.index', request()->query()), 'label' => 'Back to Activity Logs'])
        <h2 class="text-2xl font-bold text-slate-900">Activity Details</h2>
    </div>

    <section data-tn-audit-detail class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-5">
            <h3 class="break-words text-xl font-bold text-slate-900">{{ $eventLabel }}</h3>
            @if (filled($description))
                <p class="mt-2 break-words text-sm text-slate-600">{{ $description }}</p>
            @endif
        </div>

        <dl class="divide-y divide-slate-200 text-sm">
            <div class="grid gap-1 py-3 sm:grid-cols-[minmax(10rem,1fr)_3fr] sm:gap-5">
                <dt class="font-semibold text-slate-600">Recorded</dt>
                <dd class="min-w-0 break-words text-slate-900">{{ $activityLog->created_at?->format('M d, Y h:i:s A') ?? '—' }}</dd>
            </div>
            <div class="grid gap-1 py-3 sm:grid-cols-[minmax(10rem,1fr)_3fr] sm:gap-5">
                <dt class="font-semibold text-slate-600">Performed by</dt>
                <dd class="min-w-0 break-words text-slate-900">
                    {{ $activityLog->actor_name ?: 'System / Unknown' }}
                    @if (filled($activityLog->actor_role))
                        <span class="text-slate-600">({{ \App\Support\WebsiteRoleLabel::format($activityLog->actor_role) }})</span>
                    @endif
                    @if (filled($activityLog->actor_id))
                        <span class="text-slate-500">· ID {{ $activityLog->actor_id }}</span>
                    @endif
                </dd>
            </div>
            @if ($hasTarget)
                <div class="grid gap-1 py-3 sm:grid-cols-[minmax(10rem,1fr)_3fr] sm:gap-5">
                    <dt class="font-semibold text-slate-600">Affected user</dt>
                    <dd class="min-w-0 break-words text-slate-900">
                        {{ $activityLog->target_name ?: 'Unknown user' }}
                        @if (filled($activityLog->target_role))
                            <span class="text-slate-600">({{ \App\Support\WebsiteRoleLabel::format($activityLog->target_role) }})</span>
                        @endif
                        @if (filled($activityLog->target_user_id))
                            <span class="text-slate-500">· ID {{ $activityLog->target_user_id }}</span>
                        @endif
                    </dd>
                </div>
            @endif
            <div class="grid gap-1 py-3 sm:grid-cols-[minmax(10rem,1fr)_3fr] sm:gap-5">
                <dt class="font-semibold text-slate-600">Category</dt>
                <dd class="min-w-0 break-words text-slate-900">{{ \Illuminate\Support\Str::headline($activityLog->category) }}</dd>
            </div>
            @foreach ($details['activity'] as $field)
                <div class="grid gap-1 py-3 sm:grid-cols-[minmax(10rem,1fr)_3fr] sm:gap-5">
                    <dt class="min-w-0 break-words font-semibold text-slate-600">{{ $field['label'] }}</dt>
                    <dd class="min-w-0 whitespace-pre-wrap break-words text-slate-900">{{ $field['value'] }}</dd>
                </div>
            @endforeach
            <div class="grid gap-1 py-3 sm:grid-cols-[minmax(10rem,1fr)_3fr] sm:gap-5">
                <dt class="font-semibold text-slate-600">Log ID</dt>
                <dd class="min-w-0 break-words text-slate-900">#{{ $activityLog->id }}</dd>
            </div>
        </dl>

        @if ($requestDetails !== [] || $details['technical'] !== [])
            <details class="mt-3 border-t border-slate-200 pt-4" data-tn-audit-technical>
                <summary class="cursor-pointer font-semibold text-sm text-slate-700">Technical details</summary>
                <dl class="mt-3 divide-y divide-slate-200 text-sm">
                    @foreach ($requestDetails as $label => $value)
                        <div class="grid gap-1 py-3 sm:grid-cols-[minmax(10rem,1fr)_3fr] sm:gap-5">
                            <dt class="font-semibold text-slate-600">{{ $label }}</dt>
                            <dd class="min-w-0 break-words text-slate-900">{{ $value }}</dd>
                        </div>
                    @endforeach
                    @foreach ($details['technical'] as $field)
                        <div class="grid gap-1 py-3 sm:grid-cols-[minmax(10rem,1fr)_3fr] sm:gap-5">
                            <dt class="min-w-0 break-words font-semibold text-slate-600">{{ $field['label'] }}</dt>
                            <dd class="min-w-0 whitespace-pre-wrap break-all text-slate-900">{{ $field['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </details>
        @endif
    </section>
</div>
@endsection
