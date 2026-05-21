<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\DeliveryPerson;
use Illuminate\Support\Facades\Hash;

class DeliveryManUserSeeder extends Seeder
{
    public function run(): void
    {
        // Create a delivery man user
        $user = User::create([
            'name' => 'Delivery Person 1',
            'email' => 'delivery@example.com',
            'password' => Hash::make('password'),
            'role' => 'delivery',
            'email_verified_at' => now(),
        ]);

        // Link to existing delivery person or create new one
        $deliveryPerson = DeliveryPerson::first();
        
        if ($deliveryPerson) {
            $deliveryPerson->user_id = $user->id;
            $deliveryPerson->save();
        } else {
            DeliveryPerson::create([
                'user_id' => $user->id,
                'name' => 'Delivery Person 1',
                'phone' => '+1234567890',
                'is_active' => true,
            ]);
        }

        $this->command->info('Delivery man user created: delivery@example.com / password');
    }
}
