<?php

namespace Modules\System\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\System\Models\Setting;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'company_name' => 'Alsuwa',
            'company_tagline' => '',
            'company_address' => 'Nairobi, Kenya',
            'company_email' => 'info@alsuwa.co.ke',
            'company_phone' => '+254 745 744 261',
            'company_website' => 'alsuwa.com',

            'invoice_payment_instructions' => 'Payment via bank transfer to: Alsuwa Ltd, Bank Name, Account Number. Please include the invoice reference.',
            'invoice_terms' => 'Payment due within 30 days of invoice date.',
            'quotation_terms' => 'This quotation is valid for 30 days from the issue date.',

            'tax_rate' => '16',
            'currency' => 'KES',
        ];

        foreach ($defaults as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }
    }
}