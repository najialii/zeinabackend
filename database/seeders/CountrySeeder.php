<?php

namespace Database\Seeders;

use App\Models\Country;
use Illuminate\Database\Seeder;

class CountrySeeder extends Seeder
{
    public function run(): void
    {
        $countries = [
            [
                'name_en' => 'Saudi Arabia',
                'name_ar' => 'المملكة العربية السعودية',
                'code' => 'SA',
                'phone_code' => '+966',
                'flag_url' => 'https://flagcdn.com/sa.svg',
                'is_active' => true,
            ],
            [
                'name_en' => 'United Arab Emirates',
                'name_ar' => 'الإمارات العربية المتحدة',
                'code' => 'AE',
                'phone_code' => '+971',
                'flag_url' => 'https://flagcdn.com/ae.svg',
                'is_active' => true,
            ],
            [
                'name_en' => 'Egypt',
                'name_ar' => 'مصر',
                'code' => 'EG',
                'phone_code' => '+20',
                'flag_url' => 'https://flagcdn.com/eg.svg',
                'is_active' => true,
            ],
            [
                'name_en' => 'Kuwait',
                'name_ar' => 'الكويت',
                'code' => 'KW',
                'phone_code' => '+965',
                'flag_url' => 'https://flagcdn.com/kw.svg',
                'is_active' => true,
            ],
            [
                'name_en' => 'Qatar',
                'name_ar' => 'قطر',
                'code' => 'QA',
                'phone_code' => '+974',
                'flag_url' => 'https://flagcdn.com/qa.svg',
                'is_active' => true,
            ],
            [
                'name_en' => 'Bahrain',
                'name_ar' => 'البحرين',
                'code' => 'BH',
                'phone_code' => '+973',
                'flag_url' => 'https://flagcdn.com/bh.svg',
                'is_active' => true,
            ],
            [
                'name_en' => 'Oman',
                'name_ar' => 'عمان',
                'code' => 'OM',
                'phone_code' => '+968',
                'flag_url' => 'https://flagcdn.com/om.svg',
                'is_active' => true,
            ],
            [
                'name_en' => 'Jordan',
                'name_ar' => 'الأردن',
                'code' => 'JO',
                'phone_code' => '+962',
                'flag_url' => 'https://flagcdn.com/jo.svg',
                'is_active' => true,
            ],
            [
                'name_en' => 'Lebanon',
                'name_ar' => 'لبنان',
                'code' => 'LB',
                'phone_code' => '+961',
                'flag_url' => 'https://flagcdn.com/lb.svg',
                'is_active' => true,
            ],
            [
                'name_en' => 'United States',
                'name_ar' => 'الولايات المتحدة',
                'code' => 'US',
                'phone_code' => '+1',
                'flag_url' => 'https://flagcdn.com/us.svg',
                'is_active' => true,
            ],
            [
                'name_en' => 'Ethiopia',
                'name_ar' => 'إثيوبيا',
                'code' => 'ET',
                'phone_code' => '+251',
                'flag_url' => 'https://flagcdn.com/et.svg',
                'is_active' => true,
            ],
        ];

        foreach ($countries as $country) {
            Country::updateOrCreate(
                ['code' => $country['code']],
                array_merge($country, ['currency_id' => null])
            );
        }
    }
}
