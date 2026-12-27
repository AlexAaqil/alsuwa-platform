<?php

namespace Modules\Project\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'notes' => $this->notes,
            'project_type' => $this->project_type->value,
            'project_type_label' => $this->project_type->label(),
            'project_type_color' => $this->project_type->color(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'status_color' => $this->status->color(),
            'delivery_status' => $this->delivery_status?->value,
            'delivery_status_label' => $this->delivery_status?->label(),
            'delivery_status_color' => $this->delivery_status?->color(),
            'start_date' => $this->start_date?->toDateString(),
            'deadline' => $this->deadline?->toDateString(),
            'project_value' => $this->project_value,
            'project_cost' => $this->project_cost,
            'currency' => $this->currency,
            'billable' => $this->billable,
            'is_active' => $this->is_active,
            'is_overdue' => $this->deadline && ! $this->status->isTerminal() && $this->deadline->isPast(),
            'minutes_logged' => $this->whenLoaded('timeLogs', fn () => (int) $this->timeLogs->sum('minutes')),
            'company' => $this->company ? [
                'id' => $this->company->id,
                'uuid' => $this->company->uuid,
                'name' => $this->company->name,
            ] : null,
            'lead' => $this->lead ? [
                'id' => $this->lead->id,
                'name' => $this->lead->name,
            ] : null,
            'milestones_count' => $this->whenCounted('milestones'),
            'tasks_count' => $this->whenCounted('tasks'),
        ];
    }
}