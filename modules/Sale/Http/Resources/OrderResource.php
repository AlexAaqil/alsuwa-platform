<?php

namespace Modules\Sale\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'reference' => $this->reference,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'status_color' => $this->status->color(),
            'is_editable' => $this->isEditable(),
            'order_date' => $this->order_date?->toDateString(),
            'expected_delivery' => $this->expected_delivery?->toDateString(),
            'delivered_at' => $this->delivered_at?->toDateString(),
            'is_overdue' => $this->isOverdue(),
            'subtotal' => $this->subtotal,
            'discount_total' => $this->discount_total,
            'tax_rate' => $this->tax_rate,
            'tax_amount' => $this->tax_amount,
            'total' => $this->total,
            'currency' => $this->currency,
            'notes' => $this->notes,
            'terms' => $this->terms,
            'company' => $this->company ? [
                'id' => $this->company->id,
                'uuid' => $this->company->uuid,
                'name' => $this->company->name,
                'email' => $this->company->email,
            ] : null,
            'lead' => $this->lead ? [
                'id' => $this->lead->id,
                'uuid' => $this->lead->uuid,
                'full_name' => $this->lead->fullName(),
                'email' => $this->lead->email,
            ] : null,
            'quotation' => $this->quotation ? [
                'id' => $this->quotation->id,
                'uuid' => $this->quotation->uuid,
                'reference' => $this->quotation->reference,
            ] : null,
            'created_by' => $this->createdBy ? [
                'id' => $this->createdBy->id,
                'name' => $this->createdBy->name,
            ] : null,
            'cancelled_by' => $this->cancelledBy ? [
                'id' => $this->cancelledBy->id,
                'name' => $this->cancelledBy->name,
            ] : null,
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancellation_reason' => $this->cancellation_reason,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}