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

    public const SEARCH_FIELDS = [
        'all' => 'All fields', 'name' => 'Name', 'emergency' => 'Emergency',
        'number' => 'Mobile Number', 'status' => 'Status', 'triggered' => 'Triggered',
    ];

    /** All search predicates stay inside the caller's authorized/owner-scoped query. */
    public function scopeWebsiteListFilter(\Illuminate\Database\Eloquent\Builder $query, string $name, string $status, string $field = 'name'): \Illuminate\Database\Eloquent\Builder
    {
        if ($status === 'active') {
            $query->whereIn('status', ['active', 'acknowledged']);
        } elseif (in_array($status, ['acknowledged', 'resolved'], true)) {
            $query->where('status', $status);
        }
        if ($name === '') return $query;
        if (!array_key_exists($field, self::SEARCH_FIELDS)) $field = 'name';
        $pattern = '%'.strtr(mb_strtolower($name), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $query->where(function ($matches) use ($field, $pattern) {
            if (in_array($field, ['all', 'name'], true)) {
                $matches->orWhere(function ($names) use ($pattern) {
                    $names->whereHas('user', fn ($user) => $user->whereRaw("LOWER(TRIM(name)) LIKE ? ESCAPE '!'", [$pattern]))
                        ->orWhere(function ($fallback) use ($pattern) {
                            $fallback->whereDoesntHave('user', fn ($user) => $user->whereRaw("TRIM(COALESCE(name, '')) <> ''"))
                                ->whereRaw("LOWER(COALESCE(NULLIF(TRIM(reporter_name), ''), CASE WHEN LOWER(TRIM(source)) = 'website' THEN 'Unidentified website reporter' ELSE 'Unidentified mobile user' END)) LIKE ? ESCAPE '!'", [$pattern]);
                        });
                });
            }
            if (in_array($field, ['all', 'emergency'], true)) {
                $matches->orWhereRaw("LOWER(COALESCE(emergency_details, '')) LIKE ? ESCAPE '!'", [$pattern]);
            }
            if (in_array($field, ['all', 'number'], true)) {
                $matches->orWhereRaw("LOWER(COALESCE(contact_number, '')) LIKE ? ESCAPE '!'", [$pattern]);
            }
            if (in_array($field, ['all', 'status'], true)) {
                $matches->orWhereRaw("LOWER(status) LIKE ? ESCAPE '!'", [$pattern]);
            }
            if (in_array($field, ['all', 'triggered'], true)) {
                // Same reliable timestamp rule as getWebsiteReportedAtAttribute; never search an overwritten trigger.
                $date = '(CASE WHEN triggered_at IS NOT NULL AND (acknowledged_at IS NULL OR triggered_at <= acknowledged_at) AND (resolved_at IS NULL OR triggered_at <= resolved_at) THEN triggered_at WHEN created_at IS NOT NULL AND (acknowledged_at IS NULL OR created_at <= acknowledged_at) AND (resolved_at IS NULL OR created_at <= resolved_at) THEN created_at ELSE NULL END)';
                $matches->orWhereRaw("LOWER(COALESCE(CAST($date AS CHAR), 'Unknown')) LIKE ? ESCAPE '!'", [$pattern]);
                if ($matches->getModel()->getConnection()->getDriverName() === 'mysql') {
                    $matches->orWhereRaw("LOWER(DATE_FORMAT($date, '%b %d, %Y %h:%i %p')) LIKE ? ESCAPE '!'", [$pattern]);
                } elseif ($matches->getModel()->getConnection()->getDriverName() === 'sqlite') {
                    $month = "substr('JanFebMarAprMayJunJulAugSepOctNovDec', (CAST(strftime('%m', $date) AS INTEGER)-1)*3+1, 3)";
                    $hour = "printf('%02d', (CAST(strftime('%H', $date) AS INTEGER)+11)%12+1)";
                    $ampm = "CASE WHEN CAST(strftime('%H', $date) AS INTEGER)<12 THEN 'AM' ELSE 'PM' END";
                    $matches->orWhereRaw("LOWER($month || strftime(' %d, %Y ', $date) || $hour || strftime(':%M ', $date) || $ampm) LIKE ? ESCAPE '!'", [$pattern]);
                }
            }
        });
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
