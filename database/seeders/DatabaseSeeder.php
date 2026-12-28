<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);

        $this->call([
            \Modules\User\Database\Seeders\RoleAndPermissionSeeder::class,
            \Modules\User\Database\Seeders\UserSeeder::class,
            
            \Modules\Catalogue\Database\Seeders\CatalogueSeeder::class,

            \Modules\CRM\Database\Seeders\CrmSeeder::class,
            \Modules\CRM\Database\Seeders\LeadSeeder::class,

            \Modules\Project\Database\Seeders\ProjectSeeder::class,

            \Modules\Sale\Database\Seeders\QuotationSeeder::class,
            \Modules\Sale\Database\Seeders\OrderSeeder::class,
            \Modules\Finance\Database\Seeders\FinanceSeeder::class,

            \Modules\System\Database\Seeders\SettingSeeder::class
        ]);
    }
}
