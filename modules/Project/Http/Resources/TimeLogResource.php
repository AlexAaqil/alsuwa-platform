<?php

namespace Modules\Project\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TimeLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'project_id' => $this->project_id,
            'task_id' => $this->task_id,
            'user_id' => $this->user_id,
            'log_date' => $this->log_date?->toDateString(),
            'minutes' => $this->minutes,
            'notes' => $this->notes,
            'is_billable' => $this->is_billable,
            'user' => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ] : null,
            'task' => $this->whenLoaded('task', fn () => $this->task ? [
                'id' => $this->task->id,
                'uuid' => $this->task->uuid,
                'title' => $this->task->title,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}