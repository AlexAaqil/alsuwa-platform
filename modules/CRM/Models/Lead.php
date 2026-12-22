<?php

namespace Modules\CRM\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\CRM\Enums\LeadSource;
use Modules\CRM\Enums\LeadStage;
use Modules\Support\Concerns\HasSlug;
use Modules\Support\Concerns\HasUuid;

class Lead extends Model
{
    use HasFactory, SoftDeletes;
    use HasUuid, HasSlug;

    protected $guarded = [];

    protected $casts = [
        'pipeline_stage' => LeadStage::class,
        'source' => LeadSource::class,
        'estimated_value' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Lead $lead) {
            if (empty($lead->slug)) {
                $base = trim(($lead->first_name ?? '') . ' ' . ($lead->last_name ?? ''));
                $lead->slug = \Illuminate\Support\Str::slug($base ?: 'lead') . '-' . substr((string) \Illuminate\Support\Str::uuid(), 0, 8);
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'owner_id', 'id');
    }

    public function fullName(): string
    {
        return trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''));
    }

    public function isTerminal(): bool
    {
        return $this->pipeline_stage->isTerminal();
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeInStage($query, string $stage)
    {
        return $query->where('pipeline_stage', $stage);
    }

    public function scopeSearch($query, ?string $term)
    {
        if (! $term) {
            return $query;
        }

        $operator = in_array(
            $query->getConnection()->getDriverName(),
            ['pgsql', 'postgres', 'postgresql'],
        ) ? 'ilike' : 'like';

        return $query->where(function ($q) use ($term, $operator) {
            $q->where('first_name', $operator, "%{$term}%")
              ->orWhere('last_name', $operator, "%{$term}%")
              ->orWhere('company_name', $operator, "%{$term}%")
              ->orWhere('email', $operator, "%{$term}%")
              ->orWhere('phone', $operator, "%{$term}%")
              ->orWhere('mobile', $operator, "%{$term}%");
        });
    }
}