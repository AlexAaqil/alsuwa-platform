<?php

namespace Modules\Project\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Project\Enums\TaskPriority;
use Modules\Project\Enums\TaskStatus;
use Modules\Support\Concerns\BelongsToUser;
use Modules\Support\Concerns\HasUuid;
use Modules\User\Models\User;

class ProjectTask extends Model
{
    use HasFactory, SoftDeletes;
    use HasUuid;
    use BelongsToUser;

    protected $guarded = [];

    protected $casts = [
        'status' => TaskStatus::class,
        'priority' => TaskPriority::class,
        'due_date' => 'date',
        'completed_at' => 'date',
    ];

    protected static function booted(): void
    {
        static::saving(function (ProjectTask $task) {
            if ($task->status === TaskStatus::Done && ! $task->completed_at) {
                $task->completed_at = now();
            }

            if ($task->status !== TaskStatus::Done && $task->completed_at) {
                $task->completed_at = null;
            }
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(ProjectMilestone::class, 'milestone_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsToUser('assignee_id');
    }

    public function timeLogs(): HasMany
    {
        return $this->hasMany(ProjectTimeLog::class, 'task_id');
    }

    public function isOverdue(): bool
    {
        return ! $this->status->isDone()
            && $this->due_date
            && $this->due_date->isPast();
    }
}