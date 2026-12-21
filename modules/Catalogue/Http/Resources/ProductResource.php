<?php

namespace Modules\Catalogue\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Catalogue\Models\ProductCategory;

class ProductResource extends JsonResource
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
            'slug' => $this->slug,
            'sku' => $this->sku,

            'type' => $this->type->value,
            'type_label' => $this->type->label(),

            'billing_frequency' => $this->billing_frequency->value,
            'billing_frequency_label' => $this->billing_frequency->label(),
            'pricing_mode' => $this->pricing_mode->value,
            'pricing_mode_label' => $this->pricing_mode->label(),
            'unit_price' => (float) $this->unit_price,
            'currency' => $this->currency,

            'is_active' => (bool) $this->is_active,

            'categories' => $this->categories->map(fn (ProductCategory $category) => [
                'id' => $category->id,
                'uuid' => $category->uuid,
                'name' => $category->name,
            ]),
        ];
    }
}
