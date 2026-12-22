<?php

namespace Modules\CRM\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeadResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'full_name' => $this->fullName(),
            'company_name' => $this->company_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'mobile' => $this->mobile,
            'pipeline_stage' => $this->pipeline_stage->value,
            'pipeline_stage_label' => $this->pipeline_stage->label(),
            'pipeline_stage_color' => $this->pipeline_stage->color(),
            'source' => $this->source->value,
            'source_label' => $this->source->label(),
            'estimated_value' => $this->estimated_value,
            'currency' => $this->currency,
            'is_active' => $this->is_active,
            'owner' => $this->owner ? [
                'id' => $this->owner->id,
                'name' => $this->owner->name,
            ] : null,
            'company' => $this->company ? [
                'id' => $this->company->id,
                'uuid' => $this->company->uuid,
                'name' => $this->company->name,
            ] : null,
        ];
    }
}


                