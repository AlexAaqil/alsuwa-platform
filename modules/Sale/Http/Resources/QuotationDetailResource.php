<?php

namespace Modules\Sale\Http\Resources;

use Illuminate\Http\Request;

class QuotationDetailResource extends QuotationResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'items' => $this->whenLoaded('items',
                fn () => QuotationItemResource::collection($this->items)->toArray($request),
            ),
        ]);
    }
}