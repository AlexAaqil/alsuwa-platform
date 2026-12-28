<?php

namespace Modules\Sale\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\CRM\Models\Company;
use Modules\Sale\Enums\QuotationStatus;
use Modules\Sale\Models\Quotation;
use Modules\Sale\Models\QuotationItem;
use Modules\Catalogue\Models\Product;
use Modules\User\Models\User;

class QuotationSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->first();
        $coffee = Company::where('name_normalized', 'nairobicoffeeco')->first();
        $product = Product::where('sku', 'POS')->first();

        if (! $coffee) {
            return;
        }

        // Draft quotation with two items
        $draft = Quotation::create([
            'title' => 'Nairobi Coffee — POS Rollout',
            'description' => 'Rollout of POS hardware and software across 4 branches.',
            'company_id' => $coffee->id,
            'status' => QuotationStatus::Draft,
            'issue_date' => now()->toDateString(),
            'valid_until' => now()->addDays(30)->toDateString(),
            'tax_rate' => 16.00,
            'currency' => 'KES',
            'created_by' => $admin?->id,
        ]);

        if ($product) {
            QuotationItem::create([
                'quotation_id' => $draft->id,
                'product_id' => $product->id,
                'description' => 'POS System — Branch setup',
                'quantity' => 4,
                'unit' => 'pcs',
                'unit_price' => 120000,
                'discount_percent' => 5,
                'sort_order' => 0,
            ]);
        }

        QuotationItem::create([
            'quotation_id' => $draft->id,
            'description' => 'Installation & training',
            'quantity' => 4,
            'unit' => 'days',
            'unit_price' => 15000,
            'discount_percent' => 0,
            'sort_order' => 1,
        ]);

        $draft->recalculateTotals();

        // Sent quotation
        $sent = Quotation::create([
            'title' => 'Highland Fresh — Inventory & Invoicing',
            'description' => 'Inventory management and invoicing module.',
            'status' => QuotationStatus::Sent,
            'issue_date' => now()->subDays(5)->toDateString(),
            'valid_until' => now()->addDays(25)->toDateString(),
            'tax_rate' => 16.00,
            'currency' => 'KES',
            'created_by' => $admin?->id,
            'sent_at' => now()->subDays(4),
        ]);

        QuotationItem::create([
            'quotation_id' => $sent->id,
            'description' => 'Inventory + Invoicing module',
            'quantity' => 1,
            'unit' => 'project',
            'unit_price' => 480000,
            'discount_percent' => 0,
            'sort_order' => 0,
        ]);

        $sent->recalculateTotals();
    }
}