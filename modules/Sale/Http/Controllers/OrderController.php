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
use Modules\Sale\Enums\OrderStatus;
use Modules\Sale\Enums\QuotationStatus;
use Modules\Sale\Http\Requests\OrderRequest;
use Modules\Sale\Http\Resources\OrderDetailResource;
use Modules\Sale\Http\Resources\OrderResource;
use Modules\Sale\Models\Order;
use Modules\Sale\Models\OrderItem;
use Modules\Sale\Models\Quotation;
use Modules\User\Models\User;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $term = $request->string('search')->toString();
        $status = $request->string('status')->toString();
        $companyId = $request->integer('company') ?: null;

        $orders = Order::query()
            ->with(['company:id,uuid,name', 'lead:id,uuid,first_name,last_name', 'quotation:id,uuid,reference'])
            ->search($term)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('app/sales/orders/Index', [
            'orders' => OrderResource::collection($orders),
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
        return Inertia::render('app/sales/orders/Create', [
            'options' => $this->options(),
            'companies' => $this->companyOptions(),
            'leads' => $this->leadOptions(),
            'defaults' => [
                'order_date' => now()->toDateString(),
                'expected_delivery' => now()->addDays(30)->toDateString(),
                'tax_rate' => 16.00,
                'currency' => 'KES',
                'company_id' => $request->integer('company') ?: null,
                'lead_id' => $request->integer('lead') ?: null,
            ],
        ]);
    }

    public function store(OrderRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()?->id;
        $data['status'] = OrderStatus::Pending->value;

        $order = Order::create($data);

        return redirect()
            ->route('sales.orders.show', $order->uuid)
            ->with('success', 'Order created. Add line items below.');
    }

    public function show(Order $order): Response
    {
        $order->load([
            'lead:id,uuid,first_name,last_name',
            'quotation:id,uuid,reference',
            'createdBy:id,name',
            'cancelledBy:id,name',
            'items.product:id,uuid,name',
            'company:id,uuid,name,email', 
            'lead:id,uuid,first_name,last_name,email'
        ]);

        $invoice = \Modules\Finance\Models\Invoice::where('order_id', $order->id)->first(['id', 'uuid', 'reference', 'status']);

        return Inertia::render('app/sales/orders/Show', [
            'order' => (new OrderDetailResource($order))->resolve(),
            'options' => $this->options(),
            'products' => $this->productOptions(),
            'invoice' => $invoice ? [
                'id' => $invoice->id,
                'uuid' => $invoice->uuid,
                'reference' => $invoice->reference,
                'status' => $invoice->status->value,
                'status_label' => $invoice->status->label(),
            ] : null,
        ]);
    }

    public function edit(Order $order): Response
    {
        $order->load(['company:id,uuid,name,email', 'lead:id,uuid,first_name,last_name,email']);

        return Inertia::render('app/sales/orders/Edit', [
            'order' => (new OrderResource($order))->resolve(),
            'options' => $this->options(),
            'companies' => $this->companyOptions(),
            'leads' => $this->leadOptions(),
        ]);
    }

    public function update(OrderRequest $request, Order $order): RedirectResponse
    {
        if (! $order->isEditable()) {
            return back()->with('error', 'This order is no longer editable.');
        }

        $order->update($request->validated());
        $order->recalculateTotals();

        return redirect()
            ->route('sales.orders.show', $order->uuid)
            ->with('success', 'Order updated.');
    }

    public function destroy(Order $order): RedirectResponse
    {
        $order->delete();

        return redirect()
            ->route('sales.orders.index')
            ->with('success', 'Order removed.');
    }

    public function markInProgress(Order $order): RedirectResponse
    {
        if ($order->status !== OrderStatus::Pending) {
            return back()->with('error', 'Only pending orders can be marked in progress.');
        }

        $order->update(['status' => OrderStatus::InProgress]);

        return back()->with('success', 'Order marked in progress.');
    }

    public function markDelivered(Order $order): RedirectResponse
    {
        if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::InProgress], true)) {
            return back()->with('error', 'Only pending or in-progress orders can be marked delivered.');
        }

        $order->update([
            'status' => OrderStatus::Delivered,
            'delivered_at' => now()->toDateString(),
        ]);

        return back()->with('success', 'Order marked delivered.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        if ($order->status->isTerminal()) {
            return back()->with('error', 'This order is already closed.');
        }

        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:500'],
        ]);

        $order->update([
            'status' => OrderStatus::Cancelled,
            'cancelled_by' => $request->user()?->id,
            'cancelled_at' => now(),
            'cancellation_reason' => $validated['cancellation_reason'],
        ]);

        return back()->with('success', 'Order cancelled.');
    }

    public function reopen(Order $order): RedirectResponse
    {
        if (! $order->status->isTerminal()) {
            return back()->with('error', 'This order is already open.');
        }

        $order->update([
            'status' => OrderStatus::Pending,
            'delivered_at' => null,
            'cancelled_by' => null,
            'cancelled_at' => null,
            'cancellation_reason' => null,
        ]);

        return back()->with('success', 'Order reopened.');
    }

    /**
     * Convert an accepted quotation into an order.
     */
    public function convertFromQuotation(Quotation $quotation): RedirectResponse
    {
        if ($quotation->status !== QuotationStatus::Accepted) {
            return back()->with('error', 'Only accepted quotations can be converted to orders.');
        }

        // Prevent double-conversion
        $existing = Order::where('quotation_id', $quotation->id)->first();
        if ($existing) {
            return redirect()
                ->route('sales.orders.show', $existing->uuid)
                ->with('info', 'This quotation was already converted — showing the existing order.');
        }

        $order = Order::create([
            'title' => $quotation->title,
            'description' => $quotation->description,
            'company_id' => $quotation->company_id,
            'lead_id' => $quotation->lead_id,
            'quotation_id' => $quotation->id,
            'status' => OrderStatus::Pending,
            'order_date' => now()->toDateString(),
            'tax_rate' => $quotation->tax_rate,
            'subtotal' => $quotation->subtotal,
            'discount_total' => $quotation->discount_total,
            'tax_amount' => $quotation->tax_amount,
            'total' => $quotation->total,
            'currency' => $quotation->currency,
            'notes' => $quotation->notes,
            'terms' => $quotation->terms,
            'created_by' => Auth::user()?->id,
        ]);

        // Copy items
        foreach ($quotation->items as $item) {
            OrderItem::create([
                'order_id' => $order->id,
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

        return redirect()
            ->route('sales.orders.show', $order->uuid)
            ->with('success', 'Quotation converted to order.');
    }

    /**
     * Create a project to deliver this order.
     */
    public function createProject(Request $request, Order $order): RedirectResponse
    {
        if ($order->status === OrderStatus::Cancelled) {
            return back()->with('error', 'Cannot create a project for a cancelled order.');
        }

        $project = \Modules\Project\Models\Project::create([
            'name' => $order->title,
            'description' => $order->description,
            'company_id' => $order->company_id,
            'project_type' => 'client',
            'status' => 'planned',
            'delivery_status' => 'not_started',
            'start_date' => now()->toDateString(),
            'deadline' => $order->expected_delivery?->toDateString(),
            'project_value' => $order->total,
            'project_cost' => null,
            'currency' => $order->currency,
            'billable' => true,
            'lead_id' => $request->user()?->id,
            'created_by' => $request->user()?->id,
            'is_active' => true,
        ]);

        return redirect()
            ->route('projects.show', $project->uuid)
            ->with('success', 'Project created from order.');
    }

    public function downloadPdf(Order $order): \Symfony\Component\HttpFoundation\Response
    {
        $pdf = app(\Modules\Sale\Services\DocumentPdfService::class)->order($order);

        return $pdf->download("{$order->reference}.pdf");
    }

    public function sendToClient(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'to_email' => ['required', 'email', 'max:255'],
        ]);

        $pdf = app(\Modules\Sale\Services\DocumentPdfService::class)->order($order);

        \Illuminate\Support\Facades\Mail::to($validated['to_email'])
            ->send(new \Modules\Sale\Mail\OrderSentMail($order, $pdf));

        $order->recordSent($validated['to_email']);

        return back()->with('success', "Order sent to {$validated['to_email']}.");
    }

    private function options(): array
    {
        return [
            'statuses' => collect(OrderStatus::cases())
                ->map(fn (OrderStatus $s) => [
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
            ->whereNull('company_id')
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