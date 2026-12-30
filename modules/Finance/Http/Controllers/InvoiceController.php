<?php

namespace Modules\Finance\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CRM\Models\Company;
use Modules\Finance\Enums\InvoiceStatus;
use Modules\Finance\Http\Requests\InvoiceRequest;
use Modules\Finance\Http\Resources\InvoiceDetailResource;
use Modules\Finance\Http\Resources\InvoiceResource;
use Modules\Finance\Mail\InvoiceSentMail;
use Modules\Finance\Models\Invoice;
use Modules\Finance\Models\InvoiceItem;
use Modules\Sale\Models\Order;
use Modules\Sale\Models\Quotation;

class InvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        $term = $request->string('search')->toString();
        $status = $request->string('status')->toString();
        $companyId = $request->integer('company') ?: null;
        $onlyOverdue = $request->boolean('overdue');

        $invoices = Invoice::query()
            ->with(['company:id,uuid,name', 'lead:id,uuid,first_name,last_name', 'order:id,uuid,reference'])
            ->search($term)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($onlyOverdue, fn ($q) => $q
                ->whereNotIn('status', ['paid', 'cancelled'])
                ->where('due_date', '<', now()->toDateString())
                ->where('balance_due', '>', 0)
            )
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('app/finance/invoices/Index', [
            'invoices' => InvoiceResource::collection($invoices),
            'filters' => [
                'search' => $term,
                'status' => $status,
                'company' => $companyId,
                'overdue' => $onlyOverdue,
            ],
            'options' => $this->options(),
            'companies' => $this->companyOptions(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('app/finance/invoices/Create', [
            'options' => $this->options(),
            'companies' => $this->companyOptions(),
            'defaults' => [
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(30)->toDateString(),
                'tax_rate' => (float) \Modules\System\Models\Setting::get('tax_rate', 16),
                'currency' => \Modules\System\Models\Setting::get('currency', 'KES'),
                'company_id' => $request->integer('company') ?: null,
            ],
        ]);
    }

    public function store(InvoiceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()?->id;
        $data['status'] = InvoiceStatus::Draft->value;

        $invoice = Invoice::create($data);

        return redirect()
            ->route('finance.invoices.show', $invoice->uuid)
            ->with('success', 'Invoice created. Add line items below.');
    }

    public function show(Invoice $invoice): Response
    {
        $invoice->load([
            'company:id,uuid,name,email',
            'lead:id,uuid,first_name,last_name,email',
            'order:id,uuid,reference',
            'quotation:id,uuid,reference',
            'project:id,uuid,name',
            'createdBy:id,name',
            'cancelledBy:id,name',
            'items.product:id,uuid,name',
            'payments.recordedBy:id,name',
        ]);

        return Inertia::render('app/finance/invoices/Show', [
            'invoice' => (new InvoiceDetailResource($invoice))->resolve(),
            'options' => $this->options(),
            'products' => $this->productOptions(),
        ]);
    }

    public function edit(Invoice $invoice): Response
    {
        return Inertia::render('app/finance/invoices/Edit', [
            'invoice' => (new InvoiceResource($invoice))->resolve(),
            'options' => $this->options(),
            'companies' => $this->companyOptions(),
        ]);
    }

    public function update(InvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        if (! $invoice->isEditable()) {
            return back()->with('error', 'This invoice is no longer editable.');
        }

        $invoice->update($request->validated());
        $invoice->recalculateTotals();

        return redirect()
            ->route('finance.invoices.show', $invoice->uuid)
            ->with('success', 'Invoice updated.');
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        $invoice->delete();

        return redirect()
            ->route('finance.invoices.index')
            ->with('success', 'Invoice removed.');
    }

    public function markIssued(Invoice $invoice): RedirectResponse
    {
        if ($invoice->status !== InvoiceStatus::Draft) {
            return back()->with('error', 'Only draft invoices can be issued.');
        }

        $invoice->update([
            'status' => InvoiceStatus::Issued,
        ]);

        return back()->with('success', 'Invoice issued.');
    }

    public function cancel(Request $request, Invoice $invoice): RedirectResponse
    {
        if ($invoice->status->isTerminal()) {
            return back()->with('error', 'This invoice is already closed.');
        }

        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:500'],
        ]);

        $invoice->update([
            'status' => InvoiceStatus::Cancelled,
            'cancelled_by' => Auth::user()?->id,
            'cancelled_at' => now(),
            'cancellation_reason' => $validated['cancellation_reason'],
        ]);

        return back()->with('success', 'Invoice cancelled.');
    }

    public function reopen(Invoice $invoice): RedirectResponse
    {
        if (! $invoice->status->isTerminal()) {
            return back()->with('error', 'This invoice is already open.');
        }

        $invoice->update([
            'status' => InvoiceStatus::Issued,
            'paid_at' => null,
            'cancelled_by' => null,
            'cancelled_at' => null,
            'cancellation_reason' => null,
        ]);
        $invoice->refreshStatus();

        return back()->with('success', 'Invoice reopened.');
    }

    public function sendToClient(Request $request, Invoice $invoice): RedirectResponse
    {
        $validated = $request->validate([
            'to_email' => ['required', 'email', 'max:255'],
        ]);

        $pdf = app(\Modules\Sale\Services\DocumentPdfService::class)->invoice($invoice);

        Mail::to($validated['to_email'])
            ->send(new InvoiceSentMail($invoice, $pdf));

        $invoice->recordSent($validated['to_email']);

        return back()->with('success', "Invoice sent to {$validated['to_email']}.");
    }

    public function downloadPdf(Invoice $invoice): \Symfony\Component\HttpFoundation\Response
    {
        $pdf = app(\Modules\Sale\Services\DocumentPdfService::class)->invoice($invoice);

        return $pdf->download("{$invoice->reference}.pdf");
    }

    public function previewPdf(Invoice $invoice): \Symfony\Component\HttpFoundation\Response
    {
        $pdf = app(\Modules\Sale\Services\DocumentPdfService::class)->invoice($invoice);

        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$invoice->reference.'.pdf"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma'              => 'no-cache',
        ]);
    }

    /**
     * Generate an invoice from a delivered/in-progress order.
     */
    public function generateFromOrder(Order $order): RedirectResponse
    {
        if ($order->status->value === 'cancelled') {
            return back()->with('error', 'Cannot invoice a cancelled order.');
        }

        $existing = Invoice::where('order_id', $order->id)->first();
        if ($existing) {
            return redirect()
                ->route('finance.invoices.show', $existing->uuid)
                ->with('info', 'This order already has an invoice — showing it.');
        }

        $invoice = Invoice::create([
            'title' => $order->title,
            'description' => $order->description,
            'company_id' => $order->company_id,
            'lead_id' => $order->lead_id,
            'order_id' => $order->id,
            'quotation_id' => $order->quotation_id,
            'status' => InvoiceStatus::Issued,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'tax_rate' => $order->tax_rate,
            'subtotal' => $order->subtotal,
            'discount_total' => $order->discount_total,
            'tax_amount' => $order->tax_amount,
            'total' => $order->total,
            'currency' => $order->currency,
            'notes' => $order->notes,
            'terms' => $order->terms ?? \Modules\System\Models\Setting::get('invoice_terms'),
            'payment_instructions' => \Modules\System\Models\Setting::get('invoice_payment_instructions'),
            'created_by' => Auth::user()?->id,
        ]);

        foreach ($order->items as $item) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'product_id' => $item->product_id,
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit' => $item->unit,
                'unit_price' => $item->unit_price,
                'discount_percent' => $item->discount_percent,
                'line_total' => $item->line_total,
                'sort_order' => $item->sort_order,
            ]);
        }

        $invoice->recalculateTotals();

        return redirect()
            ->route('finance.invoices.show', $invoice->uuid)
            ->with('success', 'Invoice generated from order.');
    }

    /**
     * Generate an invoice from an accepted quotation (skip order step).
     */
    public function generateFromQuotation(Quotation $quotation): RedirectResponse
    {
        if ($quotation->status->value !== 'accepted') {
            return back()->with('error', 'Only accepted quotations can be invoiced.');
        }

        $existing = Invoice::where('quotation_id', $quotation->id)->first();
        if ($existing) {
            return redirect()
                ->route('finance.invoices.show', $existing->uuid)
                ->with('info', 'This quotation already has an invoice — showing it.');
        }

        $invoice = Invoice::create([
            'title' => $quotation->title,
            'description' => $quotation->description,
            'company_id' => $quotation->company_id,
            'lead_id' => $quotation->lead_id,
            'quotation_id' => $quotation->id,
            'status' => InvoiceStatus::Issued,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'tax_rate' => $quotation->tax_rate,
            'subtotal' => $quotation->subtotal,
            'discount_total' => $quotation->discount_total,
            'tax_amount' => $quotation->tax_amount,
            'total' => $quotation->total,
            'currency' => $quotation->currency,
            'notes' => $quotation->notes,
            'terms' => $quotation->terms ?? \Modules\System\Models\Setting::get('invoice_terms'),
            'payment_instructions' => \Modules\System\Models\Setting::get('invoice_payment_instructions'),
            'created_by' => Auth::user()?->id,
        ]);

        foreach ($quotation->items as $item) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'product_id' => $item->product_id,
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit' => $item->unit,
                'unit_price' => $item->unit_price,
                'discount_percent' => $item->discount_percent,
                'line_total' => $item->line_total,
                'sort_order' => $item->sort_order,
            ]);
        }

        $invoice->recalculateTotals();

        return redirect()
            ->route('finance.invoices.show', $invoice->uuid)
            ->with('success', 'Invoice generated from quotation.');
    }

    private function options(): array
    {
        return [
            'statuses' => collect(InvoiceStatus::cases())
                ->map(fn (InvoiceStatus $s) => [
                    'value' => $s->value,
                    'label' => $s->label(),
                    'color' => $s->color(),
                    'is_terminal' => $s->isTerminal(),
                ])->values(),
        ];
    }

    private function companyOptions(): array
    {
        return Company::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'uuid', 'name'])
            ->map(fn (Company $c) => [
                'id' => $c->id,
                'uuid' => $c->uuid,
                'name' => $c->name,
            ])
            ->values()
            ->all();
    }

    private function productOptions(): array
    {
        return \Modules\Catalogue\Models\Product::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'uuid', 'name', 'unit_price', 'currency'])
            ->map(fn ($p) => [
                'id' => $p->id,
                'uuid' => $p->uuid,
                'name' => $p->name,
                'unit_price' => $p->unit_price,
                'currency' => $p->currency,
            ])
            ->values()
            ->all();
    }
}