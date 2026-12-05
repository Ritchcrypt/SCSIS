<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserNotification extends Model
{
    use HasFactory;

    protected $table = 'notifications';

    protected $fillable = [
        'user_id',
        'type',
        'source_id',
        'title',
        'message',
        'is_read',
        'read_at',
        'acknowledged_by',
        'acknowledged_at',
    ];

    // Capture the initiating account for website audio only. Never trust a client-supplied actor.
    // Legacy notification contents and mobile push delivery remain unchanged.
    protected static function booted(): void
    {
        static::saving(function (self $notification): void {
            if ($notification->is_read || !\Illuminate\Support\Facades\Schema::hasColumn('notifications', 'web_audio_event')) {
                return;
            }
            $request = app()->bound('request') ? request() : null;
            $mutation = $request && !$request->isMethodSafe();
            if ($notification->exists && !$notification->isDirty(['type','source_id','title','message','is_read'])) {
                // Explicit re-delivery may reuse an already unread row. Read/acknowledgement-only changes are never delivery.
                if (!$mutation || $notification->isDirty(['read_at','acknowledged_by','acknowledged_at'])) return;
            }
            // An account can still receive its own receipt in the bell, but it must not play audio.
            $actor = $mutation ? $request->user()?->id : null;
            if ($notification->source_id && in_array($notification->type, ['mobile_emergency', 'mobile_emergency_received', 'mobile_emergency_acknowledged', 'mobile_emergency_resolved'], true)) {
                $column = match ($notification->type) {
                    'mobile_emergency_acknowledged' => 'acknowledged_by',
                    'mobile_emergency_resolved' => 'resolved_by',
                    default => 'user_id',
                };
                // Fall back to the actual persisted SOS actor only when the request has none.
                $actor ??= MobileEmergencyAlert::query()->whereKey($notification->source_id)->value($column);
            }
            $notification->web_audio_actor_id = $actor;
            $notification->web_audio_event = (string) \Illuminate\Support\Str::uuid();
            $notification->web_audio_event_at = now()->format('Y-m-d H:i:s.u');
        });
        static::saved(function (self $notification): void {
            if ($notification->wasRecentlyCreated || $notification->wasChanged('web_audio_event')) {
                \App\Services\WebsiteAudioDelivery::notification($notification);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'source_id' => 'integer',
            'is_read' => 'boolean',
            'read_at' => 'datetime',
            'acknowledged_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public function scopeUnread(Builder $query): Builder
{
    return $query->where('is_read', false);
}

public function scopeRead(Builder $query): Builder
{
    return $query->where('is_read', true);
}

public function scopeType(Builder $query, ?string $type): Builder
{
    if (! $type || $type === 'all') {
        return $query;
    }

    return $query->where('type', $type);
}

    public function markAsRead(): bool
    {
        return $this->update([
            'is_read' => true,
            'read_at' => now(),
        ]);
    }

    public function acknowledge(int $userId): bool
    {
        return $this->update([
            'is_read' => true,
            'read_at' => $this->read_at ?: now(),
            'acknowledged_by' => $userId,
            'acknowledged_at' => now(),
        ]);
    }

    public function getIsAcknowledgedAttribute(): bool
    {
        return ! is_null($this->acknowledged_at) || (bool) $this->is_read;
    }
}