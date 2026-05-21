<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryZone extends Model
{
    use HasFactory;

    protected $fillable = [
        'name_en',
        'name_ar',
        'country',
        'delivery_rate',
        'estimated_delivery_days',
        'is_active',
        'sort_order'
    ];

    protected $casts = [
        'delivery_rate' => 'decimal:2',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'estimated_delivery_days' => 'integer'
    ];

    /**
     * Get active zones.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get zones by country.
     */
    public function scopeByCountry($query, string $country)
    {
        return $query->where('country', $country);
    }

    /**
     * Get zones ordered by sort order.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order', 'asc')->orderBy('name_en', 'asc');
    }

    /**
     * Get zone name by locale.
     */
    public function getName(string $locale = 'en'): string
    {
        return $locale === 'ar' ? $this->name_ar : $this->name_en;
    }

    /**
     * Find zone by name (English or Arabic).
     */
    public static function findByName(string $name, string $country = 'Egypt')
    {
        return self::where('country', $country)
            ->where(function($query) use ($name) {
                $query->where('name_en', 'like', "%{$name}%")
                      ->orWhere('name_ar', 'like', "%{$name}%");
            })
            ->first();
    }

    /**
     * Get delivery rate for a zone.
     */
    public static function getDeliveryRate(string $zoneName, string $country = 'Egypt'): float
    {
        $zone = self::findByName($zoneName, $country);
        
        if ($zone && $zone->is_active) {
            return (float) $zone->delivery_rate;
        }

        // Return default rate if zone not found
        return 10.00;
    }
}
