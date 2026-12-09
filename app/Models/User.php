<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Notifications\BrevoPasswordResetNotification;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /** Both website and mobile reset links open the shared Laravel reset form. */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new BrevoPasswordResetNotification($token));
    }

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'status',
        'contact_number',
        'barangay_id',
        'address',
        'date_of_birth',
        'age_attested_at',
        'is_active',
        'registration_review_status',
        'theme_mode',
        'theme_custom_color',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'mfa_secret',
        'mfa_recovery_codes',
    ];

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (empty($user->role)) {
                $user->role = 'resident';
            }

            if (
                Schema::hasColumn('users', 'is_active')
                && $user->is_active === null
            ) {
                $user->is_active = true;
            }

            if (
                Schema::hasColumn('users', 'status')
                && $user->status === null
            ) {
                $user->status = true;
            }

            if (
                Schema::hasColumn('users', 'theme_mode')
                && empty($user->theme_mode)
            ) {
                $user->theme_mode = 'system';
            }
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'status' => 'boolean',
            'date_of_birth' => 'date',
            'age_attested_at' => 'datetime',
            'mfa_enabled_at' => 'datetime',
        ];
    }

    public function getResidentAgeAttribute(): ?int
    {
        if (! $this->date_of_birth) {
            return null;
        }

        try {
            return (int) $this->date_of_birth->age;
        } catch (\Throwable) {
            return null;
        }
    }
    public function initials(): string
    {
        $name = trim((string) $this->name);

        if ($name === '') {
            $name = trim((string) $this->email);
        }

        $words = preg_split('/\s+/', $name);

        if (! $words || count($words) === 0) {
            return 'U';
        }

        $initials = '';

        foreach ($words as $word) {
            if ($word !== '') {
                $initials .= strtoupper(
                    mb_substr($word, 0, 1)
                );
            }

            if (strlen($initials) >= 2) {
                break;
            }
        }

        return $initials ?: 'U';
    }

    public function resident(): HasOne
    {
        return $this->hasOne(Resident::class);
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function reportedIncidents(): HasMany
    {
        return $this->hasMany(
            Incident::class,
            'reporter_id'
        );
    }

    public function createdAnnouncements(): HasMany
    {
        return $this->hasMany(
            Announcement::class,
            'created_by'
        );
    }

    public function systemNotifications(): HasMany
    {
        return $this->hasMany(
            UserNotification::class,
            'user_id'
        );
    }

    public function uploadedEvidence(): HasMany
    {
        return $this->hasMany(
            Evidence::class,
            'uploaded_by'
        );
    }

    public function statusUpdates(): HasMany
    {
        return $this->hasMany(
            IncidentStatusHistory::class,
            'updated_by'
        );
    }

    public function hasRole(string|array $roles): bool
    {
        $roles = is_array($roles)
            ? $roles
            : [$roles];

        return in_array(
            $this->role,
            $roles,
            true
        );
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isDeru(): bool
    {
        return $this->hasRole('deru');
    }

    public function isResident(): bool
    {
        return $this->hasRole('resident');
    }

    public function isTanod(): bool
    {
        return $this->hasRole('tanod');
    }

    public function isOfficial(): bool
    {
        return $this->hasRole([
            'official',
            'dao',
        ]);
    }

    public function isActive(): bool
    {
        if (Schema::hasColumn('users', 'is_active')) {
            return (bool) $this->is_active;
        }

        return (bool) $this->status;
    }
}