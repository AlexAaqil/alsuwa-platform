<?php

namespace Modules\Project\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Support\Concerns\BelongsToUser;
use Modules\Support\Concerns\HasUuid;

class ProjectTimeLog extends Model
{
    use HasFactory;
    use HasUuid;
    use BelongsToUser;

    protected $guarded = [];

    protected $casts = [
        'log_date' => 'date',
        'minutes' => 'integer',
        'is_billable' => 'boolean',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(ProjectTask::class, 'task_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsToUser('user_id');
    }
}