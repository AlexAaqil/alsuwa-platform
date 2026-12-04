<?php

namespace Modules\User\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Traits\HasRoles;
use Modules\Support\Concerns\HasUuid;
use Modules\User\Enums\UserStatuses;

/**
 * @method bool hasRole(string|array $roles)
 */

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable, HasRoles;
    use HasUuid;

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected string $guard_name = 'web';
    
    protected $guarded = [];

    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    protected $appends = [
        'status_label',
        'image_url',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'status' => UserStatuses::class,
        ];
    }

    public const ROLE_SORT_PRIORITY = [
        'super_admin' => 0,
        'admin' => 1,
        // add more roles as needed
    ];

    /**
     * Sort users by role priority, then by name.
     *
     * Users with no roles are pushed to the end (priority 999).
     * Uses a correlated subquery so the order is applied in SQL, not PHP —
     * it survives pagination and keeps queries efficient.
     */
    public function scopeSortedByRole(Builder $query): Builder
    {
        $cases = collect(self::ROLE_SORT_PRIORITY)
            ->map(fn ($priority, $role) => "WHEN '{$role}' THEN {$priority}")
            ->implode(' ');

        return $query
            ->orderByRaw("
                COALESCE((
                    SELECT MIN(CASE roles.name {$cases} ELSE 999 END)
                    FROM roles
                    INNER JOIN model_has_roles ON model_has_roles.role_id = roles.uuid
                    WHERE model_has_roles.model_uuid = users.uuid
                    AND model_has_roles.model_type = ?
                ), 999) ASC
            ", [self::class])
            ->orderBy('users.name');
    }

    public function isActive(): bool
    {
        return $this->status === UserStatuses::ACTIVE;
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->isActive();
    }

    public function getStatusLabelAttribute(): ?string
    {
        return $this->status?->label();
    }

    public function getImageUrlAttribute(): ?string
    {
        if ($this->image && Storage::disk('public')->exists('users/' . $this->image)) {
            return asset('storage/users/' . $this->image);
        }
        
        return asset('assets/images/default-image.png');
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        return $query->where(function($query) use ($term) {
            $query->where('name', 'LIKE', "%{$term}%")
                ->orWhere('email', 'LIKE', "%{$term}%");
        });
    }
}
