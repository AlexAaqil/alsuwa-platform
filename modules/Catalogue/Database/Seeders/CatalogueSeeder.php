<?php

namespace Modules\Catalogue\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalogue\Enums\BillingFrequency;
use Modules\Catalogue\Enums\ItemType;
use Modules\Catalogue\Enums\PricingMode;
use Modules\Catalogue\Models\Product;
use Modules\Catalogue\Models\ProductCategory;

class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Point of Sale', 'description' => 'POS hardware and software.'],
            ['name' => 'Ecommerce', 'description' => 'Online stores and marketplaces.'],
            ['name' => 'ERP', 'description' => 'Enterprise resource planning.'],
            ['name' => 'Web Development', 'description' => 'Custom websites and web apps.'],
            ['name' => 'Support & Maintenance', 'description' => 'Retainers and SLAs.'],
            ['name' => 'Integrations', 'description' => 'APIs and third-party connections.'],
            ['name' => 'Design', 'description' => 'Visual design and branding.'],
        ];

        $categoryByName = collect($categories)->mapWithKeys(function ($c) {
            $category = ProductCategory::updateOrCreate(
                ['slug' => \Illuminate\Support\Str::slug($c['name'])],
                [
                    'name' => $c['name'],
                    'description' => $c['description'],
                    'is_active' => true,
                ]
            );

            return [$c['name'] => $category];
        });

        $items = [
            // [name, sku, type, freq, mode, price, categories[]]
            ['POS System', 'POS', ItemType::Product, BillingFrequency::OneOff, PricingMode::Fixed, 120000, ['Point of Sale']],
            ['Ecommerce Platform', 'ECOM', ItemType::Service, BillingFrequency::OneOff, PricingMode::QuotationBased, null, ['Ecommerce', 'Web Development']],
            ['ERP Implementation', 'ERP', ItemType::Service, BillingFrequency::OneOff, PricingMode::QuotationBased, null, ['ERP']],
            ['Web Development', 'WEBDEV', ItemType::Service, BillingFrequency::OneOff, PricingMode::QuotationBased, null, ['Web Development']],
            ['Support Retainer', 'SUP', ItemType::Service, BillingFrequency::Monthly, PricingMode::Fixed, 25000, ['Support & Maintenance']],
            ['Maintenance', 'MAINT', ItemType::Service, BillingFrequency::Monthly, PricingMode::Fixed, 15000, ['Support & Maintenance']],
            ['API Integration', 'API', ItemType::Service, BillingFrequency::OneOff, PricingMode::QuotationBased, null, ['Integrations']],
            ['Visual Design', 'VDESIGN', ItemType::Service, BillingFrequency::OneOff, PricingMode::QuotationBased, null, ['Design']],
        ];

        foreach ($items as [$name, $sku, $type, $freq, $mode, $price, $categoryNames]) {
            $product = Product::updateOrCreate(
                ['sku' => $sku],
                [
                    'name' => $name,
                    'description' => null,
                    'type' => $type,
                    'billing_frequency' => $freq,
                    'pricing_mode' => $mode,
                    'unit_price' => $price,
                    'currency' => 'KES',
                    'is_active' => true,
                ]
            );

            $product->categories()->sync(
                collect($categoryNames)
                    ->map(fn ($n) => $categoryByName[$n]->id)
                    ->all()
            );
        }
    }
}