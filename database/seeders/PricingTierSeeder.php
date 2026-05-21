<?php

namespace Database\Seeders;

use App\Models\PricingTier;
use Illuminate\Database\Seeder;

class PricingTierSeeder extends Seeder
{
    public function run(): void
    {
        $tiers = [
            [
                'name' => 'Starter',
                'percentage' => 5.00,
                'description' => 'Perfect for small businesses just getting started',
                'is_active' => true,
            ],
            [
                'name' => 'Professional',
                'percentage' => 3.50,
                'description' => 'For growing businesses with more products and users',
                'is_active' => true,
            ],
            [
                'name' => 'Enterprise',
                'percentage' => 2.00,
                'description' => 'Full-featured plan for large operations',
                'is_active' => true,
            ],
            [
                'name' => 'Free Trial',
                'percentage' => 0.00,
                'description' => 'Free trial period for new vendors',
                'is_active' => true,
            ],
        ];

        foreach ($tiers as $tier) {
            PricingTier::firstOrCreate(
                ['name' => $tier['name']],
                $tier
            );
        }
    }
}
