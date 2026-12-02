<?php

use App\Services\TanodDutyScheduleService;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Activity-log retention
|--------------------------------------------------------------------------
|
| Automatic pruning remains disabled until
| ACTIVITY_LOG_PRUNING_ENABLED=true.
|
| The command still requires --force and runs without overlapping
| executions.
|
*/

Schedule::command('activity-logs:prune --force')
    ->dailyAt(
        (string) config(
            'activity.prune_time',
            '02:30'
        )
    )
    ->when(
        fn (): bool => (bool) config(
            'activity.pruning_enabled',
            false
        )
    )
    ->withoutOverlapping();

/*
|--------------------------------------------------------------------------
| Production off-site backups
|--------------------------------------------------------------------------
|
| The command is a no-op unless BACKUP_ENABLED=true. The Railway runtime
| must run Laravel's scheduler for this schedule to execute automatically.
|
*/

Schedule::command('backup:production')
    ->dailyAt(
        (string) config(
            'backup.schedule_time',
            '03:15'
        )
    )
    ->timezone(
        (string) config(
            'app.timezone',
            'Asia/Manila'
        )
    )
    ->when(
        fn (): bool => (bool) config(
            'backup.enabled',
            false
        )
    )
    ->withoutOverlapping(180);

/*
|--------------------------------------------------------------------------
| Tanod scheduled duty activation
|--------------------------------------------------------------------------
|
| Date Appointed / Duty Start + Shift defines the scheduled start time.
| A pending schedule activates On Duty once, then disables itself so Admin
| or Official users can freely change the status afterward.
|
*/

Schedule::call(
    fn (): int => app(TanodDutyScheduleService::class)->syncDue()
)
    ->name('tanod-duty-schedule-sync')
    ->everyMinute()
    ->timezone(
        (string) config(
            'app.timezone',
            'Asia/Manila'
        )
    )
    ->withoutOverlapping(5);


/*
|--------------------------------------------------------------------------
| Brevo password reset provider availability (opt-in)
|--------------------------------------------------------------------------
|
| Read-only GET request to Brevo every 15 minutes. Requires the Laravel
| scheduler to actually run. Enable with TABANGNOW_BREVO_MONITOR_ENABLED=true.
| On errors, this emits a redacted Laravel warning (no reset emails sent).
|
*/

Schedule::command('tabangnow:brevo-health --live')
    ->everyFifteenMinutes()
    ->when(fn (): bool => (bool) config('password_reset_monitor.enabled', false))
    ->withoutOverlapping(5);


// Temporary website-only audio delivery metadata, not notification or incident history.
Schedule::call(function (): void {
    if (\Illuminate\Support\Facades\Schema::hasTable('website_audio_deliveries')) {
        \Illuminate\Support\Facades\DB::table('website_audio_deliveries')
            ->where('issued_at_ms', '<', now()->getTimestampMs() - 86400000)->delete();
    }
})->name('website-audio-delivery-prune')->daily()->withoutOverlapping();
