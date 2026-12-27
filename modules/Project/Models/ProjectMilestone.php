<?php

namespace Modules\Project\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Support\Concerns\HasUuid;

class ProjectMilestone extends Model
{
    use HasFactory, SoftDeletes;
    use HasUuid;

    protected $guarded = [];

    protected $casts = [
        'due_date' => 'date',
        'completed_at' => 'date',
        'is_completed' => 'boolean',
        'is_billable' => 'boolean',
        'amount' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (ProjectMilestone $milestone) {
            // If is_completed flips to true and completed_at is empty, set it now.
            if ($milestone->is_completed && ! $milestone->completed_at) {
                $milestone->completed_at = now();
            }

            // If is_completed flips to false, clear completed_at.
            if (! $milestone->is_completed && $milestone->completed_at) {
                $milestone->completed_at = null;
            }
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class, 'milestone_id');
    }

    public function isOverdue(): bool
    {
        return ! $this->is_completed
            && $this->due_date
            && $this->due_date->isPast();
    }
}