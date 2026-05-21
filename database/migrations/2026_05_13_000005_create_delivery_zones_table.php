<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_zones', function (Blueprint $table) {
            $table->id();
            $table->string('name_en');
            $table->string('name_ar');
            $table->string('country')->default('Egypt');
            $table->decimal('delivery_rate', 10, 2)->default(10.00);
            $table->integer('estimated_delivery_days')->default(3);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Insert all Egyptian governorates
        $governorates = [
            ['name_en' => 'Cairo', 'name_ar' => 'القاهرة', 'delivery_rate' => 10.00, 'estimated_delivery_days' => 2, 'sort_order' => 1],
            ['name_en' => 'Giza', 'name_ar' => 'الجيزة', 'delivery_rate' => 10.00, 'estimated_delivery_days' => 2, 'sort_order' => 2],
            ['name_en' => 'Alexandria', 'name_ar' => 'الإسكندرية', 'delivery_rate' => 15.00, 'estimated_delivery_days' => 3, 'sort_order' => 3],
            ['name_en' => 'Dakahlia', 'name_ar' => 'الدقهلية', 'delivery_rate' => 15.00, 'estimated_delivery_days' => 3, 'sort_order' => 4],
            ['name_en' => 'Red Sea', 'name_ar' => 'البحر الأحمر', 'delivery_rate' => 25.00, 'estimated_delivery_days' => 5, 'sort_order' => 5],
            ['name_en' => 'Beheira', 'name_ar' => 'البحيرة', 'delivery_rate' => 15.00, 'estimated_delivery_days' => 3, 'sort_order' => 6],
            ['name_en' => 'Fayoum', 'name_ar' => 'الفيوم', 'delivery_rate' => 15.00, 'estimated_delivery_days' => 3, 'sort_order' => 7],
            ['name_en' => 'Gharbia', 'name_ar' => 'الغربية', 'delivery_rate' => 15.00, 'estimated_delivery_days' => 3, 'sort_order' => 8],
            ['name_en' => 'Ismailia', 'name_ar' => 'الإسماعيلية', 'delivery_rate' => 15.00, 'estimated_delivery_days' => 3, 'sort_order' => 9],
            ['name_en' => 'Menofia', 'name_ar' => 'المنوفية', 'delivery_rate' => 12.00, 'estimated_delivery_days' => 2, 'sort_order' => 10],
            ['name_en' => 'Minya', 'name_ar' => 'المنيا', 'delivery_rate' => 20.00, 'estimated_delivery_days' => 4, 'sort_order' => 11],
            ['name_en' => 'Qaliubiya', 'name_ar' => 'القليوبية', 'delivery_rate' => 10.00, 'estimated_delivery_days' => 2, 'sort_order' => 12],
            ['name_en' => 'New Valley', 'name_ar' => 'الوادي الجديد', 'delivery_rate' => 30.00, 'estimated_delivery_days' => 7, 'sort_order' => 13],
            ['name_en' => 'Suez', 'name_ar' => 'السويس', 'delivery_rate' => 15.00, 'estimated_delivery_days' => 3, 'sort_order' => 14],
            ['name_en' => 'Aswan', 'name_ar' => 'أسوان', 'delivery_rate' => 25.00, 'estimated_delivery_days' => 5, 'sort_order' => 15],
            ['name_en' => 'Assiut', 'name_ar' => 'أسيوط', 'delivery_rate' => 20.00, 'estimated_delivery_days' => 4, 'sort_order' => 16],
            ['name_en' => 'Beni Suef', 'name_ar' => 'بني سويف', 'delivery_rate' => 15.00, 'estimated_delivery_days' => 3, 'sort_order' => 17],
            ['name_en' => 'Port Said', 'name_ar' => 'بورسعيد', 'delivery_rate' => 15.00, 'estimated_delivery_days' => 3, 'sort_order' => 18],
            ['name_en' => 'Damietta', 'name_ar' => 'دمياط', 'delivery_rate' => 15.00, 'estimated_delivery_days' => 3, 'sort_order' => 19],
            ['name_en' => 'Sharkia', 'name_ar' => 'الشرقية', 'delivery_rate' => 15.00, 'estimated_delivery_days' => 3, 'sort_order' => 20],
            ['name_en' => 'South Sinai', 'name_ar' => 'جنوب سيناء', 'delivery_rate' => 30.00, 'estimated_delivery_days' => 7, 'sort_order' => 21],
            ['name_en' => 'Kafr El Sheikh', 'name_ar' => 'كفر الشيخ', 'delivery_rate' => 15.00, 'estimated_delivery_days' => 3, 'sort_order' => 22],
            ['name_en' => 'Matrouh', 'name_ar' => 'مطروح', 'delivery_rate' => 25.00, 'estimated_delivery_days' => 5, 'sort_order' => 23],
            ['name_en' => 'Luxor', 'name_ar' => 'الأقصر', 'delivery_rate' => 25.00, 'estimated_delivery_days' => 5, 'sort_order' => 24],
            ['name_en' => 'Qena', 'name_ar' => 'قنا', 'delivery_rate' => 20.00, 'estimated_delivery_days' => 4, 'sort_order' => 25],
            ['name_en' => 'North Sinai', 'name_ar' => 'شمال سيناء', 'delivery_rate' => 30.00, 'estimated_delivery_days' => 7, 'sort_order' => 26],
            ['name_en' => 'Sohag', 'name_ar' => 'سوهاج', 'delivery_rate' => 20.00, 'estimated_delivery_days' => 4, 'sort_order' => 27],
        ];

        foreach ($governorates as $governorate) {
            DB::table('delivery_zones')->insert([
                'name_en' => $governorate['name_en'],
                'name_ar' => $governorate['name_ar'],
                'country' => 'Egypt',
                'delivery_rate' => $governorate['delivery_rate'],
                'estimated_delivery_days' => $governorate['estimated_delivery_days'],
                'is_active' => true,
                'sort_order' => $governorate['sort_order'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_zones');
    }
};
