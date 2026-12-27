<?php

namespace Modules\Project\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MilestoneResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'project_id' => $this->project_id,
            'name' => $this->name,
            'description' => $this->description,
            'due_date' => $this->due_date?->toDateString(),
            'completed_at' => $this->completed_at?->toDateString(),
            'is_completed' => $this->is_completed,
            'is_billable' => $this->is_billable,
            'amount' => $this->amount,
            'sort_order' => $this->sort_order,
            'is_overdue' => $this->due_date && ! $this->is_completed && $this->due_date->isPast(),
            'tasks' => $this->whenLoaded('tasks',
                fn () => TaskResource::collection($this->tasks)->toArray($request),
            ),
        ];
    }
}