<?php

namespace Modules\Sale\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Modules\Sale\Http\Requests\OrderItemRequest;
use Modules\Sale\Models\Order;
use Modules\Sale\Models\OrderItem;

class OrderItemController extends Controller
{
    public function store(OrderItemRequest $request, Order $order): RedirectResponse
    {
        if (! $order->isEditable()) {
            return back()->with('error', 'Items cannot be changed on a closed order.');
        }

        $data = $request->validated();
        $data['order_id'] = $order->id;
        $data['sort_order'] = $data['sort_order'] ?? $order->items()->max('sort_order') + 1;

        OrderItem::create($data);
        $order->recalculateTotals();

        return back()->with('success', 'Item added.');
    }

    public function update(OrderItemRequest $request, Order $order, OrderItem $item): RedirectResponse
    {
        abort_if($item->order_id !== $order->id, 404);

        if (! $order->isEditable()) {
            return back()->with('error', 'Items cannot be changed on a closed order.');
        }

        $item->update($request->validated());
        $order->recalculateTotals();

        return back()->with('success', 'Item updated.');
    }

    public function destroy(Order $order, OrderItem $item): RedirectResponse
    {
        abort_if($item->order_id !== $order->id, 404);

        if (! $order->isEditable()) {
            return back()->with('error', 'Items cannot be changed on a closed order.');
        }

        $item->delete();
        $order->recalculateTotals();

        return back()->with('success', 'Item removed.');
    }
}