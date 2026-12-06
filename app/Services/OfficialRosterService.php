<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Shared official roster read/write model. Employee IDs and user IDs are not interchangeable. */
final class OfficialRosterService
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
    public function setDuty(int $userId, bool $onDuty, ?int $barangayId): void
    {
        $now = now();
        DB::table('official_work_duty')->upsert([[
            'user_id' => $userId, 'barangay_id' => $barangayId,
            'shift' => 'unspecified', 'on_duty' => $onDuty,
            'created_at' => $now, 'updated_at' => $now,
        ]], ['user_id'], ['barangay_id', 'on_duty', 'updated_at']);
    }

    public function dutyMap(array $userIds): Collection
    {
        if ($userIds === [] || ! Schema::hasTable('official_work_duty')) {
            return collect();
        }

        return DB::table('official_work_duty')->whereIn('user_id', $userIds)
            ->pluck('on_duty', 'user_id');
    }

    public function activity(array $userIds): array
    {
        $incidents = collect();
        $sos = collect();
        if ($userIds !== [] && Schema::hasTable('incidents') && Schema::hasTable('employees') && Schema::hasTable('statuses')) {
            $incidents = DB::table('incidents as i')->join('employees as e', 'e.id', '=', 'i.assigned_to')
                ->leftJoin('statuses as s', 's.id', '=', 'i.status_id')
                ->whereIn('e.user_id', $userIds)
                ->where(function ($query): void {
                    $query->whereNull('s.status_name')->orWhereRaw("LOWER(TRIM(s.status_name)) NOT IN ('resolved','completed','closed','cancelled','canceled','rejected')");
                })
                ->groupBy('e.user_id')->selectRaw('e.user_id as user_id, COUNT(*) as total, MAX(i.id) as latest_id')
                ->get()->keyBy('user_id');
        }
        if ($userIds !== [] && Schema::hasTable('mobile_emergency_alerts')) {
            $sos = DB::table('mobile_emergency_alerts')->whereIn('acknowledged_by', $userIds)
                ->where('status', 'acknowledged')->groupBy('acknowledged_by')
                ->selectRaw('acknowledged_by as user_id, COUNT(*) as total, MAX(id) as latest_id')
                ->get()->keyBy('user_id');
        }
        return ['incidents' => $incidents, 'sos' => $sos];
    }
}
