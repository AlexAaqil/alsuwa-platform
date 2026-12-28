<?php

namespace Modules\Finance\Http\Resources;

use Illuminate\Http\Request;

class InvoiceDetailResource extends InvoiceResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'items' => $this->whenLoaded('items',
                fn () => InvoiceItemResource::collection($this->items)->toArray($request),
            ),
            'payments' => $this->whenLoaded('payments',
                fn () => PaymentResource::collection($this->payments)->toArray($request),
            ),
        ]);
    }
}