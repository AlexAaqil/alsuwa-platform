<?php

namespace Modules\CRM\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\CRM\Models\Company;
use Modules\CRM\Models\Contact;

class CrmSeeder extends Seeder
{
    public function run(): void
    {
        $companies = [
            [
                'name' => 'Nairobi Coffee Co.',
                'industry' => 'Retail',
                'email' => 'info@nairobicoffee.co.ke',
                'phone' => '+254 700 000 001',
                'city' => 'Nairobi',
                'country' => 'Kenya',
                'contacts' => [
                    ['first_name' => 'James', 'last_name' => 'Mwangi', 'email' => 'james@nairobicoffee.co.ke', 'position' => 'Managing Director', 'is_primary' => true],
                    ['first_name' => 'Grace', 'last_name' => 'Wanjiku', 'email' => 'grace@nairobicoffee.co.ke', 'position' => 'Accounts', 'is_primary' => false],
                ],
            ],
            [
                'name' => 'Kisumu Auto Parts',
                'industry' => 'Automotive',
                'email' => 'sales@kisumuautoparts.co.ke',
                'phone' => '+254 700 000 002',
                'city' => 'Kisumu',
                'country' => 'Kenya',
                'contacts' => [
                    ['first_name' => 'Peter', 'last_name' => 'Odhiambo', 'email' => 'peter@kisumuautoparts.co.ke', 'position' => 'Owner', 'is_primary' => true],
                ],
            ],
        ];

        foreach ($companies as $data) {
            $contacts = $data['contacts'];
            unset($data['contacts']);

            $company = Company::updateOrCreate(
                ['name_normalized' => Company::normalizeName($data['name'])],
                $data + ['is_active' => true]
            );

            foreach ($contacts as $contactData) {
                Contact::updateOrCreate(
                    [
                        'company_id' => $company->id,
                        'email' => $contactData['email'],
                    ],
                    $contactData
                );
            }
        }
    }
}