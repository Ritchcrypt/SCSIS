<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Browser-specific operational workflow. Never writes to legacy mobile task tables. */
final class OfficialWorkService
{
    public static function activeOfficials(): Builder
    {
        return User::query()->whereIn('role', ['official', 'dao'])->where('is_active', true);
    }

    public static function onDutyCount(): int
    {
        if (! Schema::hasTable('official_work_duty')) {
            return 0;
        }
        return DB::table('official_work_duty')->where('on_duty', true)
            ->whereIn('user_id', self::activeOfficials()->select('id'))->count();
    }

    public function create(User $actor, array $data, ?int $incidentId = null): int
    {
        return DB::transaction(function () use ($actor, $data, $incidentId): int {
            $eligible = self::activeOfficials();
            // Use an explicit operational assignment, never the residential barangay.
            $barangay = $data['barangay_id'] ?? null;
            $local = (clone $eligible)->where(function ($q) use ($barangay): void {
                $q->whereIn('id', DB::table('official_work_duty')->where('barangay_id', $barangay)->select('user_id'))
                    ->orWhere(function ($fallback) use ($barangay): void {
                        $fallback->whereNotIn('id', DB::table('official_work_duty')->whereNotNull('barangay_id')->select('user_id'))
                            ->whereHas('employee', fn ($employee) => $employee->where('barangay_id', $barangay));
                    });
            });
            $recipients = $barangay ? $local->pluck('id') : collect();
            $fallback = $recipients->isEmpty();
            if ($fallback) {
                $recipients = $eligible->pluck('id');
            }
            $now = now();
            $id = DB::table('official_work_tasks')->insertGetId([
                'created_by' => $actor->id, 'incident_id' => $incidentId,
                'barangay_id' => $barangay, 'title' => $data['title'],
                'description' => $data['description'] ?? null, 'location' => $data['location'] ?? null,
                'task_datetime' => !empty($data['task_datetime']) ? \Illuminate\Support\Carbon::parse($data['task_datetime'])->toDateTimeString() : null,
                'due_at' => !empty($data['due_at']) ? \Illuminate\Support\Carbon::parse($data['due_at'])->toDateTimeString() : null,
                'priority' => $data['priority'] ?? 'normal', 'status' => 'open',
                'fallback_used' => $fallback, 'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach ($recipients as $recipient) {
                DB::table('official_work_responses')->insert([
                    'task_id' => $id, 'user_id' => $recipient, 'response_status' => 'pending',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                // An incident-triggered task already has an incident notification; do not ring twice.
                if ($incidentId === null) WebsiteAudioDelivery::emit((int) $recipient, (int) $actor->id,
                    match ($data['priority'] ?? 'normal') {'urgent','high'=>'critical', 'low'=>'low', default=>'moderate'}, 'task', null, $id);
            }
            return $id;
        });
    }

    public function fromIncident(Incident $incident, User $actor): void
    {
        $this->create($actor, [
            'barangay_id' => $incident->barangay_id,
            'title' => mb_substr((string) ($incident->incident_title ?? $incident->title ?? 'Incident Response Task'), 0, 255),
            'description' => $incident->incident_description ?? $incident->description,
            'location' => mb_substr((string) ($incident->location_address ?? ''), 0, 500),
            'task_datetime' => now(),
            'priority' => $incident->severity_needs_assessment ? 'normal' : match ($incident->priority) {
                'critical' => 'urgent', 'high' => 'high', 'low' => 'low', default => 'normal',
            },
        ], (int) $incident->id);
    }
}
