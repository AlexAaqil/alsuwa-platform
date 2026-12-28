<?php

namespace Modules\Finance\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CRM\Models\Company;
use Modules\Finance\Enums\PaymentMethod;
use Modules\Finance\Http\Requests\PaymentRequest;
use Modules\Finance\Http\Resources\PaymentResource;
use Modules\Finance\Models\Invoice;
use Modules\Finance\Models\Payment;

class PaymentController extends Controller
{
    public function index(Request $request): Response
    {
        $term = $request->string('search')->toString();
        $companyId = $request->integer('company') ?: null;
        $standalone = $request->string('standalone')->toString();

        $payments = Payment::query()
            ->with(['invoice:id,uuid,reference', 'company:id,uuid,name', 'recordedBy:id,name'])
            ->search($term)
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($standalone === 'yes', fn ($q) => $q->whereNull('invoice_id'))
            ->when($standalone === 'no', fn ($q) => $q->whereNotNull('invoice_id'))
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('app/finance/payments/Index', [
            'payments' => PaymentResource::collection($payments),
            'filters' => [
                'search' => $term,
                'company' => $companyId,
                'standalone' => $standalone,
            ],
            'methods' => collect(PaymentMethod::cases())
                ->map(fn (PaymentMethod $m) => ['value' => $m->value, 'label' => $m->label()])
                ->values(),
            'companies' => $this->companyOptions(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('app/finance/payments/Create', [
            'methods' => collect(PaymentMethod::cases())
                ->map(fn (PaymentMethod $m) => ['value' => $m->value, 'label' => $m->label()])
                ->values(),
            'companies' => $this->companyOptions(),
            'invoices' => $this->invoiceOptions(),
            'defaults' => [
                'payment_date' => now()->toDateString(),
                'currency' => \Modules\System\Models\Setting::get('currency', 'KES'),
                'method' => PaymentMethod::BankTransfer->value,
                'invoice_id' => $request->integer('invoice') ?: null,
                'company_id' => $request->integer('company') ?: null,
            ],
        ]);
    }

    public function store(PaymentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['recorded_by'] = $request->user()?->id;

        $payment = Payment::create($data);

        // Recalculate the linked invoice (if any)
        if ($payment->invoice_id) {
            $payment->invoice->recalculateTotals();
            $payment->invoice->refreshStatus();
        }

        return redirect()
            ->route('finance.payments.index')
            ->with('success', 'Payment recorded.');
    }

    public function edit(Payment $payment): Response
    {
        return Inertia::render('app/finance/payments/Edit', [
            'payment' => new PaymentResource($payment),
            'methods' => collect(PaymentMethod::cases())
                ->map(fn (PaymentMethod $m) => ['value' => $m->value, 'label' => $m->label()])
                ->values(),
            'companies' => $this->companyOptions(),
            'invoices' => $this->invoiceOptions(),
        ]);
    }

    public function update(PaymentRequest $request, Payment $payment): RedirectResponse
    {
        $originalInvoiceId = $payment->invoice_id;

        $payment->update($request->validated());

        // Recalculate old invoice (if it was linked) and new invoice (if linked)
        if ($originalInvoiceId) {
            $oldInvoice = Invoice::find($originalInvoiceId);
            if ($oldInvoice) {
                $oldInvoice->recalculateTotals();
                $oldInvoice->refreshStatus();
            }
        }

        if ($payment->invoice_id) {
            $payment->invoice->recalculateTotals();
            $payment->invoice->refreshStatus();
        }

        return redirect()
            ->route('finance.payments.index')
            ->with('success', 'Payment updated.');
    }

    public function destroy(Payment $payment): RedirectResponse
    {
        $invoice = $payment->invoice;

        $payment->delete();

        if ($invoice) {
            $invoice->recalculateTotals();
            $invoice->refreshStatus();
        }

        return redirect()
            ->route('finance.payments.index')
            ->with('success', 'Payment removed.');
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

    private function invoiceOptions(): array
    {
        return Invoice::query()
            ->whereNotIn('status', ['cancelled'])
            ->where('balance_due', '>', 0)
            ->orderByDesc('issue_date')
            ->get(['id', 'uuid', 'reference', 'title', 'balance_due', 'currency'])
            ->map(fn (Invoice $i) => [
                'id' => $i->id,
                'uuid' => $i->uuid,
                'reference' => $i->reference,
                'title' => $i->title,
                'balance_due' => $i->balance_due,
                'currency' => $i->currency,
            ])
            ->values()
            ->all();
    }
}