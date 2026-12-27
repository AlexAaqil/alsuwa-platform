<?php

namespace Modules\Project\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Modules\CRM\Models\Company;
use Modules\Project\Enums\DeliveryStatus;
use Modules\Project\Enums\ProjectStatus;
use Modules\Project\Enums\ProjectType;
use Modules\Support\Concerns\BelongsToUser;
use Modules\Support\Concerns\HasSlug;
use Modules\Support\Concerns\HasUuid;
use Modules\User\Models\User;

class Project extends Model
{
    use HasFactory, SoftDeletes;
    use HasUuid, HasSlug;
    use BelongsToUser;

    protected $guarded = [];

    protected $casts = [
        'project_type' => ProjectType::class,
        'status' => ProjectStatus::class,
        'delivery_status' => DeliveryStatus::class,
        'start_date' => 'date',
        'deadline' => 'date',
        'project_value' => 'decimal:2',
        'project_cost' => 'decimal:2',
        'billable' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Project $project) {
            if (empty($project->slug)) {
                $project->slug = Str::slug($project->name) . '-' . substr((string) Str::uuid(), 0, 8);
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsToUser('lead_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsToUser('created_by');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class)->orderBy('sort_order')->orderBy('due_date');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class);
    }

    public function timeLogs(): HasMany
    {
        return $this->hasMany(ProjectTimeLog::class);
    }

    public function isInternal(): bool
    {
        return $this->project_type === ProjectType::Internal;
    }

    public function isPitch(): bool
    {
        return $this->project_type === ProjectType::Pitch;
    }

    public function isClient(): bool
    {
        return $this->project_type === ProjectType::Client;
    }

    public function totalMinutes(): int
    {
        return (int) $this->timeLogs()->sum('minutes');
    }

    public function totalHours(): float
    {
        return round($this->totalMinutes() / 60, 2);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('project_type', $type);
    }

    public function scopeInStatus($query, string $status)
    {
        return $query->where('status', $status);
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
            $q->where('name', $operator, "%{$term}%")
              ->orWhere('description', $operator, "%{$term}%");
        });
    }
}