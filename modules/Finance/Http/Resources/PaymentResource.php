<?php

namespace Modules\Finance\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'reference' => $this->reference,
            'invoice_id' => $this->invoice_id,
            'company_id' => $this->company_id,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'payment_date' => $this->payment_date?->toDateString(),
            'method' => $this->method->value,
            'method_label' => $this->method->label(),
            'reference_number' => $this->reference_number,
            'notes' => $this->notes,
            'invoice' => $this->whenLoaded('invoice', fn () => $this->invoice ? [
                'id' => $this->invoice->id,
                'uuid' => $this->invoice->uuid,
                'reference' => $this->invoice->reference,
            ] : null),
            'company' => $this->whenLoaded('company', fn () => $this->company ? [
                'id' => $this->company->id,
                'uuid' => $this->company->uuid,
                'name' => $this->company->name,
            ] : null),
            'recorded_by' => $this->recordedBy ? [
                'id' => $this->recordedBy->id,
                'name' => $this->recordedBy->name,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}