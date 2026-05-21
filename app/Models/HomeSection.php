<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HomeSection extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'title_en',
        'title_ar',
        'description_en',
        'description_ar',
        'settings',
        'sort_order',
        'is_active',
        'country_id',
    ];

    protected $casts = [
        'settings' => 'array',
        'is_active' => 'boolean',
    ];

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order', 'asc');
    }

    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    // Helper methods
    public function getTitle($locale = 'en')
    {
        return $locale === 'ar' ? $this->title_ar : $this->title_en;
    }

    public function getDescription($locale = 'en')
    {
        return $locale === 'ar' ? $this->description_ar : $this->description_en;
    }

    public function getSetting($key, $default = null)
    {
        return data_get($this->settings, $key, $default);
    }

    public function setSetting($key, $value)
    {
        $settings = $this->settings ?? [];
        data_set($settings, $key, $value);
        $this->settings = $settings;
        return $this;
    }

    /**
     * Get the component type for frontend mapping
     */
    public function getComponentType()
    {
        $typeMap = [
            'hero_slider' => 'HeroSlider',
            'promotional_banner' => 'PromoBanner',
            'product_slider' => 'ProductSlider',
            'product_row' => 'ProductRow',
            'category_scroll' => 'CategoryScroll',
            'banner' => 'Banner',
            'featured_subcategories' => 'FeaturedSubcategories',
            'countdown' => 'CountdownTimer',
            'testimonials' => 'Testimonials',
            'newsletter' => 'Newsletter',
            'custom' => 'CustomSection',
        ];

        return $typeMap[$this->type] ?? 'GenericSection';
    }

    /**
     * Get data for this section based on its type
     * This method is called by the HomePageService
     */
    public function getData()
    {
        return match($this->type) {
            'hero_slider' => $this->getHeroSliderData(),
            'promotional_banner' => $this->getPromotionalBannerData(),
            'product_slider', 'product_row' => $this->getProductData(),
            'banner' => $this->getBannerData(),
            default => null,
        };
    }

    /**
     * Fetch banners where type = 'hero'
     */
    protected function getHeroSliderData()
    {
        return Banner::with('tags')
            ->active()
            ->currentlyValid()
            ->ofType('hero')
            ->ordered()
            ->get();
    }

    /**
     * Fetch a single banner by tag_id from settings
     */
    protected function getPromotionalBannerData()
    {
        $tagId = $this->getSetting('tag_id');
        
        if (!$tagId) {
            return null;
        }

        return Banner::active()
            ->currentlyValid()
            ->whereHas('tags', function($query) use ($tagId) {
                $query->where('tag_id', $tagId);
            })
            ->first();
    }

    /**
     * Fetch products by category_id or tag_id from settings
     */
    protected function getProductData()
    {
        $categoryId = $this->getSetting('category_id');
        $tagId = $this->getSetting('tag_id');
        $limit = $this->getSetting('product_count', 8);

        $query = Product::query()->where('status', 'active');

        if ($categoryId) {
            $query->whereHas('subcategory', function($q) use ($categoryId) {
                $q->where('category_id', $categoryId);
            });
        }

        if ($tagId) {
            $query->where('tag_id', $tagId);
        }

        return $query->orderBy('created_at', 'desc')
                    ->limit($limit)
                    ->get();
    }

    /**
     * Fetch banners for generic banner sections
     */
    protected function getBannerData()
    {
        $tagId = $this->getSetting('tag_id');
        $maxBanners = $this->getSetting('max_banners', 4);

        $query = Banner::with('tags')->active()->currentlyValid()->ofType('promotional');

        if ($tagId) {
            $query->whereHas('tags', function($q) use ($tagId) {
                $q->where('tag_id', $tagId);
            });
        }

        return $query->ordered()
                    ->limit($maxBanners)
                    ->get();
    }
}
