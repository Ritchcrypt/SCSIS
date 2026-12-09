<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Announcement extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'content',
        'category',
        'priority',
        'audience',
        'is_active',
        'activate_calamity_mode',
        'show_in_weather_feed',
        'posted_by',
        'published_at',
        'photo_path',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'activate_calamity_mode' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function targetBarangays(): BelongsToMany
    {
        return $this->belongsToMany(
            Barangay::class,
            'announcement_barangay'
        )->withTimestamps();
    }

    public static function audiencesFor(User $user): array
    {
        return array_merge(['everyone', 'public', 'all'], match (true) {
            $user->isDeru() => ['deru'],
            $user->isOfficial() => ['official', 'officials', 'dao'],
            $user->isResident() => ['resident', 'residents'],
            $user->isTanod() => ['tanod'],
            default => [],
        });
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->isActive()) return $query->whereRaw('1 = 0');
        if ($user->isAdmin()) return $query;
        $query->where('is_active', true)->whereIn('audience', self::audiencesFor($user));
        if (! Schema::hasTable('announcement_barangay')) return $query;
        if ($user->isDeru() && ! $user->barangay_id) return $query;
        return $query->where(function (Builder $visible) use ($user): void {
            $visible->whereDoesntHave('targetBarangays');
            if ($user->barangay_id) {
                $visible->orWhereHas('targetBarangays', fn (Builder $barangay) =>
                    $barangay->where('barangays.id', (int) $user->barangay_id));
            }
        });
    }

    public function getDisplayCategoryAttribute(): string
    {
        return match ($this->category) {
            'advisory' => 'Advisory',
            'emergency' => 'Emergency',
            'calamity' => 'Calamity',
            'community' => 'Community',
            'health' => 'Health',
            'general' => 'General',
            default => ucfirst(str_replace('_', ' ', (string) $this->category)),
        };
    }

    public function getDisplayPriorityAttribute(): string
    {
        return match ($this->priority) {
            'normal' => 'Normal',
            'important' => 'Important',
            'urgent' => 'Urgent',
            'emergency' => 'Emergency',
            default => ucfirst(str_replace('_', ' ', (string) $this->priority)),
        };
    }

    public function getDisplayAudienceAttribute(): string
    {
        return match ($this->audience) {
            'everyone' => 'All',
            'tanod' => 'Tanod',
            'residents' => 'Residents',
            'admin' => 'Admin',
            'deru' => 'DERU',
            default => ucfirst(str_replace('_', ' ', (string) $this->audience)),
        };
    }
}