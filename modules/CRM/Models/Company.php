<?php

namespace Modules\CRM\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Modules\Support\Concerns\HasUuid;
use Modules\Support\Concerns\HasSlug;

class Company extends Model
{
    use HasFactory, SoftDeletes;
    use HasUuid, HasSlug;

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Company $company) {
            $company->name_normalized = self::normalizeName($company->name);
        });

        static::updating(function (Company $company) {
            if ($company->isDirty('name')) {
                $company->name_normalized = self::normalizeName($company->name);
            }
        });
    }

    public static function normalizeName(string $name): string
    {
        return Str::lower(preg_replace('/[^a-z0-9]/i', '', $name));
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    public function primaryContact(): HasMany
    {
        return $this->hasMany(Contact::class)->where('is_primary', true);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch($query, ?string $term)
    {
        if (! $term) {
            return $query;
        }

        $operator = in_array(
            $query->getConnection()->getDriverName(),
            ['pgsql', 'postgres', 'postgresql']
        ) ? 'ilike' : 'like';

        return $query->where(function ($q) use ($term, $operator) {
            $q->where('name', $operator, "%{$term}%")
              ->orWhere('industry', $operator, "%{$term}%")
              ->orWhere('email', $operator, "%{$term}%")
              ->orWhere('phone', $operator, "%{$term}%");
        });
    }
}