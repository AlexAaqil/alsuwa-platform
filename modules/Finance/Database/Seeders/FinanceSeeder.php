<?php

namespace Modules\Finance\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\CRM\Models\Company;
use Modules\Finance\Enums\InvoiceStatus;
use Modules\Finance\Enums\PaymentMethod;
use Modules\Finance\Models\Expense;
use Modules\Finance\Models\ExpenseCategory;
use Modules\Finance\Models\Invoice;
use Modules\Finance\Models\InvoiceItem;
use Modules\Finance\Models\Payment;
use Modules\Sale\Models\Order;
use Modules\User\Models\User;

class FinanceSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->first();
        $coffee = Company::where('name_normalized', 'nairobicoffeeco')->first();

        // ── Expense categories ──
        $categories = [
            ['name' => 'Hosting & Domains', 'description' => 'Server costs, domain registrations.'],
            ['name' => 'Marketing', 'description' => 'Ads, campaigns, content.'],
            ['name' => 'Office', 'description' => 'Rent, utilities, supplies.'],
            ['name' => 'Salaries', 'description' => 'Payroll.'],
            ['name' => 'Equipment', 'description' => 'Hardware and tools.'],
            ['name' => 'Transport', 'description' => 'Travel, delivery.'],
            ['name' => 'Professional Services', 'description' => 'Legal, accounting, consulting.'],
            ['name' => 'Other', 'description' => 'Miscellaneous.'],
        ];

        $categoryMap = [];
        foreach ($categories as $cat) {
            $categoryMap[$cat['name']] = ExpenseCategory::updateOrCreate(
                ['slug' => \Illuminate\Support\Str::slug($cat['name'])],
                ['name' => $cat['name'], 'description' => $cat['description'], 'is_active' => true],
            );
        }

        // ── Invoice from an existing order ──
        $order = Order::first();
        if ($order && ! Invoice::where('order_id', $order->id)->exists()) {
            $invoice = Invoice::create([
                'title' => $order->title,
                'description' => $order->description,
                'company_id' => $order->company_id,
                'lead_id' => $order->lead_id,
                'order_id' => $order->id,
                'status' => InvoiceStatus::Partial,
                'issue_date' => now()->subDays(10)->toDateString(),
                'due_date' => now()->addDays(20)->toDateString(),
                'tax_rate' => $order->tax_rate,
                'subtotal' => $order->subtotal,
                'discount_total' => $order->discount_total,
                'tax_amount' => $order->tax_amount,
                'total' => $order->total,
                'currency' => $order->currency,
                'notes' => $order->notes,
                'terms' => $order->terms,
                'created_by' => $admin?->id,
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

            // Partial payment against this invoice
            Payment::create([
                'invoice_id' => $invoice->id,
                'company_id' => $invoice->company_id,
                'amount' => round((float) $invoice->total / 2, 2),
                'currency' => $invoice->currency,
                'payment_date' => now()->subDays(5)->toDateString(),
                'method' => PaymentMethod::BankTransfer,
                'reference_number' => 'BT-2026-0001',
                'notes' => 'Initial deposit — 50% of invoice.',
                'recorded_by' => $admin?->id,
            ]);

            $invoice->recalculateTotals();
            $invoice->refreshStatus();
        }

        // ── Standalone payment (not tied to an invoice) ──
        if ($coffee) {
            Payment::create([
                'company_id' => $coffee->id,
                'amount' => 15000,
                'currency' => 'KES',
                'payment_date' => now()->subDays(3)->toDateString(),
                'method' => PaymentMethod::Mpesa,
                'reference_number' => 'QK7Y8Z9ABC',
                'notes' => 'Small consulting job — no invoice raised.',
                'recorded_by' => $admin?->id,
            ]);
        }

        // ── Expenses ──
        $expenses = [
            ['category' => 'Hosting & Domains', 'vendor' => 'AWS', 'description' => 'Monthly hosting for production apps', 'amount' => 45000, 'date' => now()->subDays(15)],
            ['category' => 'Marketing', 'vendor' => 'Google Ads', 'description' => 'Search ads — December', 'amount' => 30000, 'date' => now()->subDays(10)],
            ['category' => 'Office', 'vendor' => 'Regus', 'description' => 'Office rent — December', 'amount' => 80000, 'date' => now()->subDays(5)],
            ['category' => 'Equipment', 'vendor' => 'Apple', 'description' => 'New MacBook for developer', 'amount' => 220000, 'date' => now()->subDays(2)],
        ];

        foreach ($expenses as $e) {
            Expense::updateOrCreate(
                ['reference' => 'EXP-2026-' . str_pad((string) (Expense::where('reference', 'like', 'EXP-2026-%')->count() + 1), 4, '0', STR_PAD_LEFT)],
                [
                    'expense_date' => $e['date']->toDateString(),
                    'expense_category_id' => $categoryMap[$e['category']]->id,
                    'vendor' => $e['vendor'],
                    'description' => $e['description'],
                    'amount' => $e['amount'],
                    'currency' => 'KES',
                    'payment_method' => 'bank_transfer',
                    'recorded_by' => $admin?->id,
                ]
            );
        }
    }
}