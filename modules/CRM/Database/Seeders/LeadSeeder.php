<?php

namespace Modules\CRM\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\CRM\Enums\LeadSource;
use Modules\CRM\Enums\LeadStage;
use Modules\CRM\Models\Lead;

class LeadSeeder extends Seeder
{
    public function run(): void
    {
        $leads = [
            [
                'first_name' => 'Fatima', 'last_name' => 'Hassan',
                'email' => 'fatima@savannah-retail.co.ke',
                'phone' => '+254 700 200 001',
                'company_name' => 'Savannah Retail',
                'pipeline_stage' => LeadStage::Lead,
                'source' => LeadSource::WebsiteForm,
                'estimated_value' => 250000,
                'notes' => 'Submitted contact form asking about POS hardware.',
            ],
            [
                'first_name' => 'David', 'last_name' => 'Kiprop',
                'email' => 'david@highland-fresh.co.ke',
                'phone' => '+254 700 200 002',
                'company_name' => 'Highland Fresh Produce',
                'pipeline_stage' => LeadStage::Qualified,
                'source' => LeadSource::Referral,
                'estimated_value' => 480000,
                'notes' => 'Referred by Nairobi Coffee Co. Wants inventory + invoicing.',
            ],
            [
                'first_name' => 'Mary', 'last_name' => 'Achieng',
                'email' => 'mary@lakeviewhotels.co.ke',
                'phone' => '+254 700 200 003',
                'company_name' => 'Lakeview Hotels',
                'pipeline_stage' => LeadStage::Proposal,
                'source' => LeadSource::Event,
                'estimated_value' => 1200000,
                'notes' => 'Met at Kenya Hospitality Expo. Proposal sent.',
            ],
            [
                'first_name' => 'Samuel', 'last_name' => 'Njoroge',
                'email' => 'samuel@coastalfreight.co.ke',
                'phone' => '+254 700 200 004',
                'company_name' => 'Coastal Freight',
                'pipeline_stage' => LeadStage::Negotiation,
                'source' => LeadSource::ColdOutreach,
                'estimated_value' => 800000,
                'notes' => 'Negotiating on price. Wants to start in Q1.',
            ],
            [
                'first_name' => 'Lucy', 'last_name' => 'Muthoni',
                'email' => 'lucy@brightsmile.co.ke',
                'phone' => '+254 700 200 005',
                'company_name' => 'BrightSmile Dental',
                'pipeline_stage' => LeadStage::Lost,
                'source' => LeadSource::WebsiteForm,
                'estimated_value' => 150000,
                'lost_reason' => 'Chose a cheaper vendor.',
            ],
        ];

        foreach ($leads as $data) {
            Lead::updateOrCreate(
                ['email' => $data['email']],
                $data + [
                    'currency' => 'KES',
                    'is_active' => true,
                ],
            );
        }
    }
}