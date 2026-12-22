<?php

namespace Modules\CRM\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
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
            'name' => $this->name,
            'industry' => $this->industry,
            'email' => $this->email,
            'phone' => $this->phone,
            'city' => $this->city,
            'is_active' => $this->is_active,
            'contacts_count' => $this->contacts_count,
        ];
    }
}
