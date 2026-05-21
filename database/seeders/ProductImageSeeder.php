<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Product;

class ProductImageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing product images
        DB::table('productimgs')->truncate();

        // Get all products
        $products = Product::all();

        // Beauty/cosmetics themed Unsplash images
        $imageCategories = [
            'perfume' => [
                'https://images.unsplash.com/photo-1541643600914-78b084683601?w=800',
                'https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?w=800',
                'https://images.unsplash.com/photo-1594035910387-fea47794261f?w=800',
                'https://images.unsplash.com/photo-1563170351-be82bc888aa4?w=800',
            ],
            'cosmetics' => [
                'https://images.unsplash.com/photo-1596462502278-27bfdc403348?w=800',
                'https://images.unsplash.com/photo-1522335789203-aabd1fc54bc9?w=800',
                'https://images.unsplash.com/photo-1512496015851-a90fb38ba796?w=800',
                'https://images.unsplash.com/photo-1571781926291-c477ebfd024b?w=800',
            ],
            'skincare' => [
                'https://images.unsplash.com/photo-1556228578-0d85b1a4d571?w=800',
                'https://images.unsplash.com/photo-1570554886111-e80fcca6a029?w=800',
                'https://images.unsplash.com/photo-1608248543803-ba4f8c70ae0b?w=800',
                'https://images.unsplash.com/photo-1620916566398-39f1143ab7be?w=800',
            ],
            'makeup' => [
                'https://images.unsplash.com/photo-1512496015851-a90fb38ba796?w=800',
                'https://images.unsplash.com/photo-1583241800698-c318e4b1e5b7?w=800',
                'https://images.unsplash.com/photo-1596704017254-9b121068ec31?w=800',
                'https://images.unsplash.com/photo-1631214524020-7e18db9a8f92?w=800',
            ],
        ];

        foreach ($products as $product) {
            // Determine which image set to use based on product name/category
            $productName = strtolower($product->name);
            
            if (str_contains($productName, 'perfume') || str_contains($productName, 'oud') || str_contains($productName, 'fragrance')) {
                $images = $imageCategories['perfume'];
            } elseif (str_contains($productName, 'makeup') || str_contains($productName, 'lipstick') || str_contains($productName, 'foundation')) {
                $images = $imageCategories['makeup'];
            } elseif (str_contains($productName, 'cream') || str_contains($productName, 'serum') || str_contains($productName, 'moisturizer')) {
                $images = $imageCategories['skincare'];
            } else {
                $images = $imageCategories['cosmetics'];
            }

            // Add 4 images for each product
            foreach ($images as $index => $imageUrl) {
                DB::table('productimgs')->insert([
                    'product_id' => $product->id,
                    'img_path' => $imageUrl,
                    'sort_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $this->command->info('Added 4 gallery images for ' . $products->count() . ' products');
    }
}
