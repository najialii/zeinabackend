<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductRating;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProductRatingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get some products and users
        $products = Product::limit(5)->get();
        $users = User::limit(10)->get();

        if ($products->isEmpty() || $users->isEmpty()) {
            $this->command->info('No products or users found. Skipping rating seeder.');
            return;
        }

        $arabicComments = [
            'منتج رائع جداً، جودة عالية وسعر مناسب',
            'أنا راضٍ جداً عن هذا المنتج، يستحق الشراء',
            'المنتج وصل بسرعة وبحالة ممتازة',
            'جودة ممتازة، سأشتري منه مرة أخرى',
            'المنتج أفضل من توقعاتي',
            'خدمة العملاء رائعة والمنتج ممتاز',
            'أنصح الجميع بشراء هذا المنتج',
            'المنتج يستحق كل فلس',
            'جودة عالية جداً وسعر معقول',
            'تجربة شراء رائعة من البداية للنهاية',
            'المنتج طبق الأصل من الصورة',
            'أفضل منتج اشتريته من هنا',
            'الجودة والسعر متطابقان مع الوصف',
            'منتج أصلي وموثوق',
            'سعيد جداً بهذا الشراء',
            'المنتج وصل بسرعة وبجودة عالية',
            'أنا معجب جداً بهذا المنتج',
            'يستحق كل نجمة من النجوم الخمس',
            'منتج ممتاز وخدمة ممتازة',
            'أفضل سعر وأفضل جودة',
        ];

        $ratings = [5, 5, 5, 4, 4, 5, 5, 4, 5, 4];

        foreach ($products as $product) {
            // Create 3-5 ratings per product
            $ratingsCount = rand(3, 5);
            $selectedUsers = $users->random(min($ratingsCount, $users->count()));

            foreach ($selectedUsers as $user) {
                // Check if rating already exists
                $existingRating = ProductRating::where('product_id', $product->id)
                    ->where('user_id', $user->id)
                    ->first();

                if (!$existingRating) {
                    ProductRating::create([
                        'product_id' => $product->id,
                        'user_id' => $user->id,
                        'rating' => $ratings[array_rand($ratings)],
                        'comment' => $arabicComments[array_rand($arabicComments)],
                        'helpful_count' => rand(0, 15),
                    ]);
                }
            }
        }

        $this->command->info('Product ratings seeded successfully with Arabic comments!');
    }
}
