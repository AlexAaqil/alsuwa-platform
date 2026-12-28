<?php

namespace Modules\Sale\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Modules\Sale\Http\Requests\QuotationItemRequest;
use Modules\Sale\Models\Quotation;
use Modules\Sale\Models\QuotationItem;

class QuotationItemController extends Controller
{
    public function store(QuotationItemRequest $request, Quotation $quotation): RedirectResponse
    {
        if (! $quotation->isEditable()) {
            return back()->with('error', 'Items cannot be changed on a closed quotation.');
        }

        $data = $request->validated();
        $data['quotation_id'] = $quotation->id;
        $data['sort_order'] = $data['sort_order'] ?? $quotation->items()->max('sort_order') + 1;

        QuotationItem::create($data);
        $quotation->recalculateTotals();

        return back()->with('success', 'Item added.');
    }

    public function update(QuotationItemRequest $request, Quotation $quotation, QuotationItem $item): RedirectResponse
    {
        abort_if($item->quotation_id !== $quotation->id, 404);

        if (! $quotation->isEditable()) {
            return back()->with('error', 'Items cannot be changed on a closed quotation.');
        }

        $item->update($request->validated());
        $quotation->recalculateTotals();

        return back()->with('success', 'Item updated.');
    }

    public function destroy(Quotation $quotation, QuotationItem $item): RedirectResponse
    {
        abort_if($item->quotation_id !== $quotation->id, 404);

        if (! $quotation->isEditable()) {
            return back()->with('error', 'Items cannot be changed on a closed quotation.');
        }

        $item->delete();
        $quotation->recalculateTotals();

        return back()->with('success', 'Item removed.');
    }
}