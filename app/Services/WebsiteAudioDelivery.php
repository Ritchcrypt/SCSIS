<?php

namespace App\Services;

use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

/** Short-lived website-only delivery events; no notification body or private data. */
final class WebsiteAudioDelivery
{
    public static function notification(UserNotification $notification): void
    {
        if ($notification->is_read || !$notification->web_audio_event) return;
        $actor = $notification->web_audio_actor_id;
        // An unauthenticated SOS receipt is also an acknowledgement to its own sender.
        if (!$actor && $notification->type === 'mobile_emergency_received') return;
        try {
            self::emit((int) $notification->user_id, $actor ? (int) $actor : null,
                app(FirebasePushService::class)->resolveAlertTier($notification),
                $notification->type === 'mobile_emergency' ? 'emergency' : 'ordinary',
                (string) $notification->web_audio_event, (int) $notification->id);
        } catch (\Throwable $e) {
            Log::warning('Website audio classification unavailable.', ['exception'=>get_class($e)]);
        }
    }

    public static function emit(int $recipient, ?int $actor, string $tier, string $channel = 'ordinary', ?string $event = null, ?int $subjectId = null): void
    {
        if ($recipient <= 0 || $recipient === $actor || !in_array($tier, ['critical','moderate','low'], true)) return;
        if (!in_array($channel, ['ordinary','emergency','chat'], true)) return;
        try {
            if (!Schema::hasTable('website_audio_deliveries')) return;
            $now = now()->getTimestampMs();
            DB::table('website_audio_deliveries')->insertOrIgnore([
                'user_id' => $recipient, 'event' => $event ?? (string) Str::uuid(),
                'tier' => $tier, 'channel' => $channel, 'issued_at_ms' => $now,
                ...(Schema::hasColumn('website_audio_deliveries','subject_id') ? ['subject_id'=>$subjectId] : []),
            ]);
            // Keep only a short transport history, including when the scheduler is not running.
            DB::table('website_audio_deliveries')->where('user_id', $recipient)
                ->where('issued_at_ms', '<', $now - 86400000)->delete();
        } catch (\Throwable $e) {
            // Audio is auxiliary; never make incident/SOS/chat submission fail because audio failed.
            Log::warning('Website audio delivery unavailable.', ['exception' => get_class($e)]);
        }
    }

    public static function recent(int $userId): ?array
    {
        if (!Schema::hasTable('website_audio_deliveries')) return null;
        if (!Schema::hasColumn('website_audio_deliveries','subject_id')) return [];
        return DB::table('website_audio_deliveries as a')->where('a.user_id', $userId)
            ->where(function ($q) {
                $now = now()->getTimestampMs();
                $q->where('a.issued_at_ms', '>=', $now - 300000)
                    ->orWhere(fn ($critical) => $critical->where('a.tier', 'critical')->where('a.issued_at_ms', '>=', $now - 86400000));
            })
            ->whereNotNull('a.subject_id')
            ->where(function ($q) {
                $q->where(function ($n) {
                    $n->whereIn('a.channel',['ordinary','emergency'])->whereExists(function ($n) {
                        $n->selectRaw('1')->from('notifications as n')->whereColumn('n.id','a.subject_id')->whereColumn('n.user_id','a.user_id')->where(fn ($state) => $state->where('n.is_read',false)->orWhere('a.tier','critical'));
                    });
                })->orWhere(function ($c) {
                    $c->where('a.channel','chat')->whereExists(function ($m) {
                        $m->selectRaw('1')->from('staff_chat_messages as m')->whereColumn('m.id','a.subject_id')->whereColumn('m.recipient_id','a.user_id')->whereNull('m.read_at');
                    });

                });
            })
            ->orderByDesc('a.id')->limit(500)->get(['a.event','a.tier','a.channel','a.issued_at_ms','a.subject_id'])
            ->reverse()->values()->map(fn ($row) => [
                'event' => $row->event, 'tier' => $row->tier, 'channel' => $row->channel,
                'subject_id' => (int) $row->subject_id,
                'issued_at_ms' => (int) $row->issued_at_ms,
            ])->all();
    }
}
