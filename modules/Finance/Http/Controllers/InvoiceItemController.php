<?php

namespace Modules\Finance\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Modules\Finance\Http\Requests\InvoiceItemRequest;
use Modules\Finance\Models\Invoice;
use Modules\Finance\Models\InvoiceItem;

class InvoiceItemController extends Controller
{
    public function store(InvoiceItemRequest $request, Invoice $invoice): RedirectResponse
    {
        if (! $invoice->isEditable()) {
            return back()->with('error', 'Items cannot be changed on a closed invoice.');
        }

        $data = $request->validated();
        $data['invoice_id'] = $invoice->id;
        $data['sort_order'] = $data['sort_order'] ?? $invoice->items()->max('sort_order') + 1;

        InvoiceItem::create($data);
        $invoice->recalculateTotals();

        return back()->with('success', 'Item added.');
    }

    public function update(InvoiceItemRequest $request, Invoice $invoice, InvoiceItem $item): RedirectResponse
    {
        abort_if($item->invoice_id !== $invoice->id, 404);

        if (! $invoice->isEditable()) {
            return back()->with('error', 'Items cannot be changed on a closed invoice.');
        }

        $item->update($request->validated());
        $invoice->recalculateTotals();

        return back()->with('success', 'Item updated.');
    }

    public function destroy(Invoice $invoice, InvoiceItem $item): RedirectResponse
    {
        abort_if($item->invoice_id !== $invoice->id, 404);

        if (! $invoice->isEditable()) {
            return back()->with('error', 'Items cannot be changed on a closed invoice.');
        }

        $item->delete();
        $invoice->recalculateTotals();

        return back()->with('success', 'Item removed.');
    }
}