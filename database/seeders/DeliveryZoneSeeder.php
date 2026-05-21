<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\DeliveryZone;
use Illuminate\Support\Facades\DB;

class DeliveryZoneSeeder extends Seeder
{
    public function run(): void
    {
        $zones = [
            ['name_en' => 'Cairo', 'name_ar' => 'القاهرة', 'rate' => 10, 'days' => 2],
            ['name_en' => 'Giza', 'name_ar' => 'الجيزة', 'rate' => 10, 'days' => 2],
            ['name_en' => 'Alexandria', 'name_ar' => 'الإسكندرية', 'rate' => 15, 'days' => 3],
            ['name_en' => 'Dakahlia', 'name_ar' => 'الدقهلية', 'rate' => 15, 'days' => 3],
            ['name_en' => 'Red Sea', 'name_ar' => 'البحر الأحمر', 'rate' => 30, 'days' => 5],
            ['name_en' => 'Beheira', 'name_ar' => 'البحيرة', 'rate' => 15, 'days' => 3],
            ['name_en' => 'Fayoum', 'name_ar' => 'الفيوم', 'rate' => 15, 'days' => 3],
            ['name_en' => 'Gharbia', 'name_ar' => 'الغربية', 'rate' => 15, 'days' => 3],
            ['name_en' => 'Ismailia', 'name_ar' => 'الإسماعيلية', 'rate' => 20, 'days' => 4],
            ['name_en' => 'Menofia', 'name_ar' => 'المنوفية', 'rate' => 15, 'days' => 3],
            ['name_en' => 'Minya', 'name_ar' => 'المنيا', 'rate' => 20, 'days' => 4],
            ['name_en' => 'Qaliubiya', 'name_ar' => 'القليوبية', 'rate' => 10, 'days' => 2],
            ['name_en' => 'New Valley', 'name_ar' => 'الوادي الجديد', 'rate' => 30, 'days' => 7],
            ['name_en' => 'Suez', 'name_ar' => 'السويس', 'rate' => 20, 'days' => 4],
            ['name_en' => 'Aswan', 'name_ar' => 'أسوان', 'rate' => 25, 'days' => 5],
            ['name_en' => 'Assiut', 'name_ar' => 'أسيوط', 'rate' => 20, 'days' => 4],
            ['name_en' => 'Beni Suef', 'name_ar' => 'بني سويف', 'rate' => 15, 'days' => 3],
            ['name_en' => 'Port Said', 'name_ar' => 'بورسعيد', 'rate' => 20, 'days' => 4],
            ['name_en' => 'Damietta', 'name_ar' => 'دمياط', 'rate' => 20, 'days' => 4],
            ['name_en' => 'Sharkia', 'name_ar' => 'الشرقية', 'rate' => 15, 'days' => 3],
            ['name_en' => 'South Sinai', 'name_ar' => 'جنوب سيناء', 'rate' => 30, 'days' => 6],
            ['name_en' => 'Kafr El Sheikh', 'name_ar' => 'كفر الشيخ', 'rate' => 15, 'days' => 3],
            ['name_en' => 'Matrouh', 'name_ar' => 'مطروح', 'rate' => 25, 'days' => 5],
            ['name_en' => 'Luxor', 'name_ar' => 'الأقصر', 'rate' => 25, 'days' => 5],
            ['name_en' => 'Qena', 'name_ar' => 'قنا', 'rate' => 20, 'days' => 4],
            ['name_en' => 'North Sinai', 'name_ar' => 'شمال سيناء', 'rate' => 30, 'days' => 6],
            ['name_en' => 'Sohag', 'name_ar' => 'سوهاج', 'rate' => 20, 'days' => 4],
        ];

        foreach ($zones as $index => $zone) {
            DeliveryZone::create([
                'name_en' => $zone['name_en'],
                'name_ar' => $zone['name_ar'],
                'country' => 'Egypt',
                'delivery_rate' => $zone['rate'],
                'estimated_delivery_days' => $zone['days'],
                'is_active' => true,
                'sort_order' => $index + 1
            ]);
        }

        $this->command->info('✅ Seeded ' . count($zones) . ' Egyptian governorates');
    }
}
