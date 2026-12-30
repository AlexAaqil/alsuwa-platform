<?php

namespace Modules\Sale\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Modules\Sale\Models\Order;
use Modules\Sale\Models\Quotation;
use Modules\System\Models\Setting;

class DocumentPdfService
{
    public function invoice(\Modules\Finance\Models\Invoice $invoice): \Barryvdh\DomPDF\PDF
    {
        $invoice->loadMissing(['company', 'lead', 'items.product', 'payments']);

        return Pdf::loadView('pdf.invoice', [
            'document' => $invoice,
            'documentTitle' => 'INVOICE',
            'documentReference' => $invoice->reference,
            'company' => $this->companyInfo(),
            'recipient' => $this->recipientInfo($invoice),
            'isPaid' => $invoice->status->value === 'paid',
            'terms' => $invoice->terms ?: Setting::get('invoice_terms'),

            'payment_instructions' => $invoice->payment_instructions
                ?: \Modules\System\Models\Setting::get('invoice_payment_instructions'),
        ]);
    }

    /**
     * Generate a quotation PDF and return the DomPDF instance.
     */
    public function quotation(Quotation $quotation): \Barryvdh\DomPDF\PDF
    {
        $quotation->loadMissing(['company', 'lead', 'items.product']);

        return Pdf::loadView('pdf.quotation', [
            'document' => $quotation,
            'documentTitle' => 'QUOTATION',
            'documentReference' => $quotation->reference,
            'company' => $this->companyInfo(),
            'recipient' => $this->recipientInfo($quotation),
        ]);
    }

    /**
     * Generate an order PDF and return the DomPDF instance.
     */
    public function order(Order $order): \Barryvdh\DomPDF\PDF
    {
        $order->loadMissing(['company', 'lead', 'items.product', 'quotation']);

        return Pdf::loadView('pdf.order', [
            'document' => $order,
            'documentTitle' => 'ORDER CONFIRMATION',
            'documentReference' => $order->reference,
            'company' => $this->companyInfo(),
            'recipient' => $this->recipientInfo($order),
        ]);
    }

    private function companyInfo(): array
    {
        return [
            'name' => Setting::get('company_name', 'Alsuwa'),
            'tagline' => Setting::get('company_tagline', ''),
            'address' => Setting::get('company_address', ''),
            'email' => Setting::get('company_email', ''),
            'phone' => Setting::get('company_phone', ''),
            'website' => Setting::get('company_website', ''),
        ];
    }

    /**
     * Build recipient info from the document's company or lead.
     */
    private function recipientInfo(Quotation|Order|\Modules\Finance\Models\Invoice $document): array
    {
        if ($document->company) {
            return [
                'name' => $document->company->name,
                'contact_name' => null,
                'email' => $document->company->email,
                'phone' => $document->company->phone,
                'address' => collect([
                    $document->company->address,
                    $document->company->city,
                    $document->company->country,
                ])->filter()->implode(', '),
            ];
        }

        if ($document->lead) {
            return [
                'name' => $document->lead->company_name ?: $document->lead->fullName(),
                'contact_name' => $document->lead->fullName(),
                'email' => $document->lead->email,
                'phone' => $document->lead->phone ?? $document->lead->mobile,
                'address' => null,
            ];
        }

        return [
            'name' => 'Valued client',
            'contact_name' => null,
            'email' => null,
            'phone' => null,
            'address' => null,
        ];
    }
}