<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Status extends Model
{
    use HasFactory;

    protected $fillable = [
        'status_name',
        'description',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function displayName(?string $name): string
    {
        return strcasecmp(trim((string) $name), 'Closed') === 0 ? 'Resolved' : (string) $name;
    }

    public function getStatusNameAttribute($value): string
    {
        return self::displayName($value);
    }

    public function scopeSelectable($query)
    {
        return $query->whereRaw("LOWER(TRIM(status_name)) <> 'closed'");
    }

    public static function filterIds(int $id): array
    {
        $status = self::query()->find($id);
        if ($status && strcasecmp($status->status_name, 'Resolved') === 0) {
            return self::query()->whereRaw("LOWER(TRIM(status_name)) IN ('resolved','closed')")->pluck('id')->all();
        }
        return [$id];
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(IncidentStatusHistory::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('status_name');
    }
}
