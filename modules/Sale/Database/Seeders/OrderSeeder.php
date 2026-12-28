<?php

namespace Modules\Sale\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\CRM\Models\Company;
use Modules\Sale\Enums\OrderStatus;
use Modules\Sale\Enums\QuotationStatus;
use Modules\Sale\Models\Order;
use Modules\Sale\Models\OrderItem;
use Modules\Sale\Models\Quotation;
use Modules\User\Models\User;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->first();
        $coffee = Company::where('name_normalized', 'nairobicoffeeco')->first();

        // Find the sent quotation and mark it accepted, then convert it to an order
        $sentQuotation = Quotation::where('status', QuotationStatus::Sent)->first();

        if ($sentQuotation) {
            $sentQuotation->update([
                'status' => QuotationStatus::Accepted,
                'accepted_at' => now()->subDays(2),
                'accepted_by' => $admin?->id,
            ]);

            // Skip if the order already exists (idempotent)
            if (! Order::where('quotation_id', $sentQuotation->id)->exists()) {
                $order = Order::create([
                    'title' => $sentQuotation->title,
                    'description' => $sentQuotation->description,
                    'company_id' => $sentQuotation->company_id,
                    'lead_id' => $sentQuotation->lead_id,
                    'quotation_id' => $sentQuotation->id,
                    'status' => OrderStatus::InProgress,
                    'order_date' => now()->subDays(1)->toDateString(),
                    'expected_delivery' => now()->addDays(20)->toDateString(),
                    'tax_rate' => $sentQuotation->tax_rate,
                    'subtotal' => $sentQuotation->subtotal,
                    'discount_total' => $sentQuotation->discount_total,
                    'tax_amount' => $sentQuotation->tax_amount,
                    'total' => $sentQuotation->total,
                    'currency' => $sentQuotation->currency,
                    'notes' => $sentQuotation->notes,
                    'terms' => $sentQuotation->terms,
                    'created_by' => $admin?->id,
                ]);

                foreach ($sentQuotation->items as $item) {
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
            }
        }

        // A direct order (no quotation) for testing the "create manually" path
        if ($coffee && ! Order::where('reference', 'like', 'ORD-%-0002')->exists()) {
            $direct = Order::create([
                'title' => 'Nairobi Coffee — Annual Support',
                'description' => 'Annual support retainer for Nairobi Coffee systems.',
                'company_id' => $coffee->id,
                'status' => OrderStatus::Pending,
                'order_date' => now()->toDateString(),
                'expected_delivery' => now()->addDays(30)->toDateString(),
                'tax_rate' => 16.00,
                'currency' => 'KES',
                'created_by' => $admin?->id,
            ]);

            OrderItem::create([
                'order_id' => $direct->id,
                'description' => 'Annual support retainer',
                'quantity' => 1,
                'unit' => 'year',
                'unit_price' => 250000,
                'discount_percent' => 0,
                'sort_order' => 0,
            ]);

            $direct->recalculateTotals();
        }
    }
}