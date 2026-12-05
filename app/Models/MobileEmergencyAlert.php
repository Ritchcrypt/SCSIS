<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MobileEmergencyAlert extends Model
{
    use HasFactory;

    protected $fillable = [
        'alert_code',
        'device_id',
        'user_id',
        'reporter_name',
        'installation_id',
        'request_id',
        'status',
        'emergency_details',
        'contact_number',
        'latitude',
        'longitude',
        'accuracy_meters',
        'location_source',
        'source',
        'ip_hash',
        'user_agent_hash',
        'triggered_at',
        'acknowledged_by',
        'acknowledged_at',
        'resolved_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'accuracy_meters' => 'float',
            'location_captured_at' => 'datetime',
            'triggered_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /** Website list filters; callers retain their existing authorization and ownership scope. */
    public function scopeWebsiteListFilter(\Illuminate\Database\Eloquent\Builder $query, string $name, string $status): \Illuminate\Database\Eloquent\Builder
    {
        if ($status === 'active') {
            $query->whereIn('status', ['active', 'acknowledged']);
        } elseif ($status === 'resolved') {
            $query->where('status', 'resolved');
        }

        if ($name !== '') {
            // Treat LIKE wildcards as literal input, including the escape character.
            $pattern = '%'.strtr(mb_strtolower($name), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(function ($names) use ($pattern) {
                $names->whereHas('user', fn ($user) => $user->whereRaw("LOWER(TRIM(name)) LIKE ? ESCAPE '!'", [$pattern]))
                    ->orWhere(function ($fallback) use ($pattern) {
                        $fallback->whereDoesntHave('user', fn ($user) => $user->whereRaw("TRIM(COALESCE(name, '')) <> ''"))
                            ->whereRaw("LOWER(TRIM(reporter_name)) LIKE ? ESCAPE '!'", [$pattern]);
                    });
            });
        }

        return $query;
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(MobileEmergencyDevice::class, 'device_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /** Website presentation only: distinguish a reliable stored creation time from an inconsistent trigger time. */
    public function getWebsiteReportedAtAttribute(): ?\Illuminate\Support\Carbon
    {
        $trigger = $this->triggered_at;
        $ack = $this->acknowledged_at;
        $resolved = $this->resolved_at;
        $fits = static fn ($time) => $time !== null && (!$ack || $time->lte($ack)) && (!$resolved || $time->lte($resolved));
        if ($fits($trigger)) return $trigger;
        // Existing rows may have had triggered_at overwritten by a status update.
        // Only use the independently stored creation time if consistent.
        return $fits($this->created_at) ? $this->created_at : null;
    }

    public function getDisplayNameAttribute(): string
    {
        $registeredName = trim(
            (string) (
                $this->user?->name
                ?? ''
            )
        );

        if ($registeredName !== '') {
            return $registeredName;
        }

        $submittedName = trim(
            (string) (
                $this->reporter_name
                ?? ''
            )
        );

        if ($submittedName !== '') {
            return $submittedName;
        }

        return strtolower(
            trim(
                (string) $this->source
            )
        ) === 'website'
            ? 'Unidentified website reporter'
            : 'Unidentified mobile user';
    }
}
