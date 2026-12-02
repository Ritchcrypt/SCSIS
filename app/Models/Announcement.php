<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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
            default => ucfirst(str_replace('_', ' ', (string) $this->audience)),
        };
    }
}