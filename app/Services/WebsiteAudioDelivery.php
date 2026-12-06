<?php

namespace App\Services;

use App\Models\UserNotification;
use App\Models\MobileEmergencyAlert;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

/** Short-lived website-only delivery events; no notification body or private data. */
final class WebsiteAudioDelivery
{
    public static function notification(UserNotification $notification): void
    {
        if ($notification->is_read || !$notification->web_audio_event || $notification->type === 'staff_chat') return;
        $actor = $notification->web_audio_actor_id;
        try {
            self::emit((int) $notification->user_id, $actor ? (int) $actor : null,
                self::tier($notification),
                $notification->type === 'mobile_emergency' ? 'emergency' : 'ordinary',
                (string) $notification->web_audio_event, (int) $notification->id);
        } catch (\Throwable $e) {
            Log::warning('Website audio classification unavailable.', ['exception'=>get_class($e)]);
        }
    }

    /** Website only: retain the bell/mobile push, but never play a sender's own action. */
    public static function tier(UserNotification $notification): string
    {
        $recipient = (int) $notification->user_id;
        if ($notification->type === 'mobile_emergency_received'
            || (int) $notification->web_audio_actor_id === $recipient) {
            return 'silent';
        }

        if ($notification->type === 'mobile_emergency' && $notification->source_id
            && MobileEmergencyAlert::query()->whereKey($notification->source_id)->where('user_id', $recipient)->exists()) {
            return 'silent';
        }

        return app(FirebasePushService::class)->resolveAlertTier($notification);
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

    /** The issued event's tier must not change when its incident is reassessed later. */
    public static function storedTier(UserNotification $notification): ?string
    {
        try {
            if (!Schema::hasTable('website_audio_deliveries') || !Schema::hasColumn('website_audio_deliveries', 'subject_id')) return null;
            $tier = DB::table('website_audio_deliveries')->where('user_id', (int) $notification->user_id)
                ->where('subject_id', (int) $notification->id)->where('event', (string) $notification->web_audio_event)
                ->whereIn('channel', ['ordinary', 'emergency'])->value('tier');
            return in_array($tier, ['critical', 'moderate', 'low'], true) ? $tier : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function recent(int $userId): ?array
    {
        if (!Schema::hasTable('website_audio_deliveries')) return null;
        if (!Schema::hasColumn('website_audio_deliveries','subject_id')) return [];
        return DB::table('website_audio_deliveries as a')
            ->leftJoin('notifications as policy_n', function ($join) {
                $join->on('policy_n.id', '=', 'a.subject_id')
                    ->on('policy_n.user_id', '=', 'a.user_id')
                    ->on('policy_n.web_audio_event', '=', 'a.event')
                    ->whereIn('a.channel', ['ordinary', 'emergency']);
            })->where('a.user_id', $userId)
            // Read state is not audio acknowledgement. Each browser has its own playback receipt.
            ->where('a.issued_at_ms', '>=', now()->getTimestampMs() - 86400000)
            ->whereNotNull('a.subject_id')
            ->where(function ($q) {
                $q->where(function ($n) {
                    $n->whereIn('a.channel',['ordinary','emergency'])->whereExists(function ($n) {
                        $n->selectRaw('1')->from('notifications as n')->whereColumn('n.id','a.subject_id')->whereColumn('n.user_id','a.user_id')
                            ->where('n.type', '<>', 'mobile_emergency_received')
                            ->where(fn ($actor) => $actor->whereNull('n.web_audio_actor_id')->orWhereColumn('n.web_audio_actor_id', '<>', 'a.user_id')->orWhereColumn('n.web_audio_event', '<>', 'a.event'))
                            ->where(fn ($source) => $source->where('n.type', '<>', 'mobile_emergency')->orWhereNotExists(function ($sos) {
                                $sos->selectRaw('1')->from('mobile_emergency_alerts as sos')->whereColumn('sos.id','n.source_id')->whereColumn('sos.user_id','a.user_id');
                            }));
                    });
                })->orWhere(function ($c) {
                    $c->where('a.channel','chat')->whereExists(function ($m) {
                        $m->selectRaw('1')->from('staff_chat_messages as m')->whereColumn('m.id','a.subject_id')->whereColumn('m.recipient_id','a.user_id')->whereColumn('m.sender_id','<>','a.user_id')
                            ->when(Schema::hasTable('staff_chat_history_preferences'), fn ($query) => $query->whereNotExists(function ($hidden) {
                                $hidden->selectRaw('1')->from('staff_chat_history_preferences as h')
                                    ->whereColumn('h.user_id','m.recipient_id')->whereColumn('h.peer_id','m.sender_id')
                                    ->whereColumn('h.hidden_through_id','>=','m.id');
                            }));
                    });

                });
            })
            ->orderByDesc('a.id')->limit(500)->get(['a.event','a.tier','a.channel','a.issued_at_ms','a.subject_id','policy_n.type as notification_type'])
            ->reverse()->values()->map(fn ($row) => [
                'event' => $row->event,
                'tier' => $row->channel === 'chat' ? 'moderate'
                    : (FirebasePushService::operationalTier((string) $row->notification_type)
                        ?? ($row->notification_type !== null && $row->tier === 'critical' ? 'moderate' : $row->tier)),
                'channel' => $row->channel,
                'subject_id' => (int) $row->subject_id,
                'issued_at_ms' => (int) $row->issued_at_ms,
            ])->all();
    }
}
