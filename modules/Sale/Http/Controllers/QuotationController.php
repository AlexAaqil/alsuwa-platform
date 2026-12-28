<?php

namespace Modules\Sale\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CRM\Models\Company;
use Modules\CRM\Models\Lead;
use Modules\Sale\Enums\QuotationStatus;
use Modules\Sale\Http\Requests\QuotationRequest;
use Modules\Sale\Http\Resources\QuotationDetailResource;
use Modules\Sale\Http\Resources\QuotationResource;
use Modules\Sale\Models\Quotation;
use Modules\User\Models\User;

class QuotationController extends Controller
{
    public function index(Request $request): Response
    {
        $term = $request->string('search')->toString();
        $status = $request->string('status')->toString();
        $companyId = $request->integer('company') ?: null;

        $quotations = Quotation::query()
            ->with(['company:id,uuid,name', 'lead:id,uuid,first_name,last_name'])
            ->search($term)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('app/sales/quotations/Index', [
            'quotations' => QuotationResource::collection($quotations),
            'filters' => [
                'search' => $term,
                'status' => $status,
                'company' => $companyId,
            ],
            'options' => $this->options(),
            'companies' => $this->companyOptions(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('app/sales/quotations/Create', [
            'options' => $this->options(),
            'companies' => $this->companyOptions(),
            'leads' => $this->leadOptions(),
            'defaults' => [
                'issue_date' => now()->toDateString(),
                'valid_until' => now()->addDays(30)->toDateString(),
                'tax_rate' => 16.00,     // ← will come from Settings later
                'currency' => 'KES',
                'company_id' => $request->integer('company') ?: null,
                'lead_id' => $request->integer('lead') ?: null,
            ],
        ]);
    }

    public function store(QuotationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()?->id;
        $data['status'] = QuotationStatus::Draft->value;

        $quotation = Quotation::create($data);

        return redirect()
            ->route('sales.quotations.show', $quotation->uuid)
            ->with('success', 'Quotation created. Add line items below.');
    }

    public function show(Quotation $quotation): Response
    {
        $quotation->load([
            'lead:id,uuid,first_name,last_name',
            'createdBy:id,name',
            'items.product:id,uuid,name',
            'company:id,uuid,name,email', 
            'lead:id,uuid,first_name,last_name,email'
        ]);

        $invoice = \Modules\Finance\Models\Invoice::where('quotation_id', $quotation->id)->first(['id', 'uuid', 'reference', 'status']);

        $order = \Modules\Sale\Models\Order::where('quotation_id', $quotation->id)
        ->first(['id', 'uuid', 'reference', 'status']);

        return Inertia::render('app/sales/quotations/Show', [
            'quotation' => (new QuotationDetailResource($quotation))->resolve(),
            'options' => $this->options(),
            'products' => $this->productOptions(),
            'order' => $order ? [
                'id' => $order->id,
                'uuid' => $order->uuid,
                'reference' => $order->reference,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
            ] : null,
            'invoice' => $invoice ? [
                'id' => $invoice->id,
                'uuid' => $invoice->uuid,
                'reference' => $invoice->reference,
                'status' => $invoice->status->value,
                'status_label' => $invoice->status->label(),
            ] : null,
        ]);
    }

    public function edit(Quotation $quotation): Response
    {
        $quotation->load(['company:id,uuid,name,email', 'lead:id,uuid,first_name,last_name,email']);

        return Inertia::render('app/sales/quotations/Edit', [
            'quotation' => (new QuotationDetailResource($quotation))->resolve(),
            'options' => $this->options(),
            'companies' => $this->companyOptions(),
            'leads' => $this->leadOptions(),
        ]);
    }

    public function update(QuotationRequest $request, Quotation $quotation): RedirectResponse
    {
        if (! $quotation->isEditable()) {
            return back()->with('error', 'This quotation is no longer editable.');
        }

        $quotation->update($request->validated());
        $quotation->recalculateTotals();

        return redirect()
            ->route('sales.quotations.show', $quotation->uuid)
            ->with('success', 'Quotation updated.');
    }

    public function destroy(Quotation $quotation): RedirectResponse
    {
        $quotation->delete();

        return redirect()
            ->route('sales.quotations.index')
            ->with('success', 'Quotation removed.');
    }

    public function sendToClient(Request $request, Quotation $quotation): RedirectResponse
    {
        $validated = $request->validate([
            'to_email' => ['required', 'email', 'max:255'],
        ]);

        $pdf = app(\Modules\Sale\Services\DocumentPdfService::class)->quotation($quotation);

        \Illuminate\Support\Facades\Mail::to($validated['to_email'])
            ->send(new \Modules\Sale\Mail\QuotationSentMail($quotation, $pdf));

        $quotation->recordSent($validated['to_email']);

        return back()->with('success', "Quotation sent to {$validated['to_email']}.");
    }

    public function markSent(Quotation $quotation): RedirectResponse
    {
        if ($quotation->status !== QuotationStatus::Draft) {
            return back()->with('error', 'Only draft quotations can be marked sent.');
        }

        $quotation->recordSent($quotation->company?->email);

        return back()->with('success', 'Quotation marked as sent.');
    }

    public function markAccepted(Quotation $quotation): RedirectResponse
    {
        if (! in_array($quotation->status, [QuotationStatus::Sent, QuotationStatus::Draft], true)) {
            return back()->with('error', 'Only draft or sent quotations can be accepted.');
        }

        $quotation->update([
            'status' => QuotationStatus::Accepted,
            'accepted_at' => now(),
            'accepted_by' => Auth::user()?->id,
        ]);

        return back()->with('success', 'Quotation accepted.');
    }

    public function markRejected(Quotation $quotation): RedirectResponse
    {
        if (! in_array($quotation->status, [QuotationStatus::Sent, QuotationStatus::Draft], true)) {
            return back()->with('error', 'Only draft or sent quotations can be rejected.');
        }

        $quotation->update([
            'status' => QuotationStatus::Rejected,
            'rejected_at' => now(),
        ]);

        return back()->with('success', 'Quotation marked as rejected.');
    }

    public function reopen(Quotation $quotation): RedirectResponse
    {
        if ($quotation->status === QuotationStatus::Draft) {
            return back()->with('error', 'This quotation is already a draft.');
        }

        $quotation->update([
            'status' => QuotationStatus::Draft,
            'sent_at' => null,
            'accepted_at' => null,
            'accepted_by' => null,
            'rejected_at' => null,
        ]);

        return back()->with('success', 'Quotation reopened as draft.');
    }

    public function downloadPdf(Quotation $quotation): \Symfony\Component\HttpFoundation\Response
    {
        $pdf = app(\Modules\Sale\Services\DocumentPdfService::class)->quotation($quotation);

        return $pdf->download("{$quotation->reference}.pdf");
    }

    private function options(): array
    {
        return [
            'statuses' => collect(QuotationStatus::cases())
                ->map(fn (QuotationStatus $s) => [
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

    private function leadOptions(): array
    {
        return Lead::query()
            ->whereNull('company_id')      // leads that aren't yet companies
            ->orderBy('first_name')
            ->get(['id', 'uuid', 'first_name', 'last_name'])
            ->map(fn (Lead $l) => [
                'id' => $l->id,
                'uuid' => $l->uuid,
                'name' => $l->fullName(),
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