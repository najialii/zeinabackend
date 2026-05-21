<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\User;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\DeliveryPerson;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        // Get or create customers
        $customers = User::where('role', 'customer')->get();
        
        if ($customers->isEmpty()) {
            $this->command->info('No customers found. Creating 3 test customers...');
            for ($i = 1; $i <= 3; $i++) {
                $customers->push(User::create([
                    'name' => fake()->name(),
                    'email' => 'customer' . $i . '@example.com',
                    'password' => bcrypt('password'),
                    'role' => 'customer',
                    'phone' => fake()->phoneNumber(),
                    'email_verified_at' => now(),
                ]));
            }
        }
        
        $products = Product::all();
        $tenants = Tenant::all();
        $deliveryPerson = DeliveryPerson::first();

        if ($products->isEmpty() || $tenants->isEmpty()) {
            $this->command->warn('Not enough data to create orders. Need products and tenants.');
            return;
        }

        $statuses = ['pending', 'confirmed', 'preparing', 'ready', 'out_for_delivery', 'delivered'];
        $paymentMethods = ['cash_on_delivery', 'credit_card', 'online'];

        // Create 15 orders
        $existingCount = Order::count();
        for ($i = 1; $i <= 15; $i++) {
            $orderNum = $existingCount + $i;
            $customer = $customers->random();
            $tenant = $tenants->random();
            $status = $statuses[array_rand($statuses)];
            $orderProducts = $products->random(rand(1, 3));
            
            $subtotal = 0;
            foreach ($orderProducts as $product) {
                $subtotal += $product->price * rand(1, 3);
            }
            
            $shippingCost = rand(5, 15);
            $totalAmount = $subtotal + $shippingCost;

            $order = Order::create([
                'order_number' => 'ORD-' . str_pad($orderNum, 6, '0', STR_PAD_LEFT),
                'user_id' => $customer->id,
                'status' => $status,
                'payment_method' => $paymentMethods[array_rand($paymentMethods)],
                'payment_status' => in_array($status, ['delivered']) ? 'paid' : 'pending',
                'subtotal_amount' => $subtotal,
                'shipping_cost' => $shippingCost,
                'total_amount' => $totalAmount,
                'shipping_name' => $customer->name,
                'shipping_email' => $customer->email,
                'shipping_phone' => $customer->phone ?? '+1234567890',
                'shipping_address' => fake()->streetAddress(),
                'shipping_city' => fake()->city(),
                'shipping_state' => fake()->state(),
                'shipping_postal_code' => fake()->postcode(),
                'shipping_country' => 'US',
                'admin_notes' => rand(0, 1) ? fake()->sentence() : null,
                'delivery_person_id' => in_array($status, ['ready', 'out_for_delivery', 'delivered']) && $deliveryPerson ? $deliveryPerson->id : null,
                'assigned_at' => in_array($status, ['ready', 'out_for_delivery', 'delivered']) ? now()->subDays(rand(0, 5)) : null,
                'delivered_at' => $status === 'delivered' ? now()->subDays(rand(0, 3)) : null,
                'created_at' => now()->subDays(rand(0, 30)),
                'updated_at' => now()->subDays(rand(0, 5)),
            ]);

            // Add order items
            foreach ($orderProducts as $product) {
                $quantity = rand(1, 3);
                $order->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'price_at_purchase' => $product->price,
                ]);
            }

            $this->command->info("Created order: {$order->order_number} - Status: {$status}");
        }

        $this->command->info('Orders seeded successfully!');
    }
}
