<?php

namespace Modules\Finance\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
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
            'is_overdue' => $this->isOverdue(),
            'issue_date' => $this->issue_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'subtotal' => $this->subtotal,
            'discount_total' => $this->discount_total,
            'tax_rate' => $this->tax_rate,
            'tax_amount' => $this->tax_amount,
            'total' => $this->total,
            'amount_paid' => $this->amount_paid,
            'balance_due' => $this->balance_due,
            'currency' => $this->currency,
            'notes' => $this->notes,
            'terms' => $this->terms,
            'payment_instructions' => $this->payment_instructions,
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
            'order' => $this->order ? [
                'id' => $this->order->id,
                'uuid' => $this->order->uuid,
                'reference' => $this->order->reference,
            ] : null,
            'quotation' => $this->quotation ? [
                'id' => $this->quotation->id,
                'uuid' => $this->quotation->uuid,
                'reference' => $this->quotation->reference,
            ] : null,
            'project' => $this->project ? [
                'id' => $this->project->id,
                'uuid' => $this->project->uuid,
                'name' => $this->project->name,
            ] : null,
            'sent_at' => $this->sent_at?->toIso8601String(),
            'last_sent_at' => $this->last_sent_at?->toIso8601String(),
            'sent_count' => $this->sent_count,
            'sent_to' => $this->sent_to,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancellation_reason' => $this->cancellation_reason,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}