<?php

namespace Modules\Project\Http\Resources;

use Illuminate\Http\Request;

class ProjectDetailResource extends ProjectResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'notes' => $this->notes,
            'created_by' => $this->createdBy ? [
                'id' => $this->createdBy->id,
                'name' => $this->createdBy->name,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'milestones' => $this->whenLoaded('milestones',
                fn () => MilestoneResource::collection($this->milestones)->toArray($request),
            ),
            'tasks' => $this->whenLoaded('tasks',
                fn () => TaskResource::collection($this->tasks)->toArray($request),
            ),
            'time_logs' => $this->whenLoaded('timeLogs',
                fn () => TimeLogResource::collection($this->timeLogs)->toArray($request),
            ),
        ]);
    }
}