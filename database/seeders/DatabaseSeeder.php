<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // UserSeeder::class,
            AdminUserSeeder::class,
            PricingTierSeeder::class,
            TenantSeeder::class,
            CategorySeeder::class,
            SubcategorySeeder::class,
            ProductSeeder::class,
            HomeSectionSeeder::class,
            ProductRatingSeeder::class,
        ]);
    }
}
