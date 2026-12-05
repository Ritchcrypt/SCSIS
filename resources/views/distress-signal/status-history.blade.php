@php
    $reportedAt = $alert->website_reported_at;
    $history = collect([
        ['status' => 'Resolved', 'at' => $alert->resolved_at, 'actor' => $alert->resolvedBy?->name, 'present' => $alert->resolved_at !== null || $alert->status === 'resolved'],
        ['status' => 'Acknowledged', 'at' => $alert->acknowledged_at, 'actor' => $alert->acknowledgedBy?->name, 'present' => $alert->acknowledged_at !== null || $alert->status === 'acknowledged'],
        ['status' => 'Reported', 'at' => $reportedAt, 'actor' => $alert->display_name, 'present' => true],
    ])->filter(fn ($event) => $event['present'])->values();
@endphp
                <div class="tn-sos-history-shell">
                    <div class="mt-3 tn-history-list tn-sos-history-list" id="tnSosHistory-{{ $alert->id }}" tabindex="0" aria-label="Distress signal status history">
                    @forelse ($history as $event)
                        <div class="tn-history-entry relative border-l-2 border-slate-200 pl-4" data-sos-history-event="{{ strtolower($event['status']) }}">
                            <div class="absolute -left-[7px] top-1 h-3 w-3 rounded-full bg-blue-700" aria-hidden="true"></div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex rounded-full border px-3 py-1 text-xs font-bold tn-history-status">{{ $event['status'] }}</span>
                                @if ($event['at'] && !($event['status'] === 'Acknowledged' && $alert->resolved_at && $event['at']->gt($alert->resolved_at)))
                                    <time class="text-xs font-medium text-slate-500" datetime="{{ $event['at']->toIso8601String() }}">{{ $event['at']->format('M d, Y h:i A') }}</time>
                                    @if ($event['status'] === 'Reported' && (!$alert->triggered_at || !$event['at']->equalTo($alert->triggered_at)))
                                        <span class="text-xs text-slate-500">Record creation time</span>
                                    @endif
                                @else
                                    <span class="text-xs text-slate-500">Time unavailable</span>
                                @endif
                            </div>
                            <p class="mt-2 text-sm font-semibold text-slate-900">{{ $event['status'] === 'Reported' ? 'Reported by' : 'Updated by' }} {{ $event['actor'] ?: 'Not recorded' }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No recorded status history.</p>
                    @endforelse
                </div>
                    <div class="tn-sos-history-controls" aria-label="Scroll status history">
                        <button type="button" data-sos-history-scroll="-1" aria-controls="tnSosHistory-{{ $alert->id }}" aria-label="Scroll status history up">↑</button>
                        <button type="button" data-sos-history-scroll="1" aria-controls="tnSosHistory-{{ $alert->id }}" aria-label="Scroll status history down">↓</button>
                    </div>
                </div>
