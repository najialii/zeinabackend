<?php

namespace App\Services;

use App\Models\HomeSection;
use App\Models\Banner;
use App\Models\Product;
use App\Models\Category;
use App\Models\Subcategory;

class HomePageService
{
    /**
     * Get all active home sections with their associated data
     * 
     * @param string|null $countryId Optional country filter
     * @return array
     */
    public function getHomePage($countryId = null)
    {
        $query = HomeSection::active()->ordered();

        if ($countryId) {
            $query->where(function($q) use ($countryId) {
                $q->where('country_id', $countryId)
                  ->orWhereNull('country_id');
            });
        }

        $sections = $query->get();

        return $sections->map(function($section) {
            return $this->buildSectionData($section);
        })->toArray();
    }

    /**
     * Build section data with associated content
     * 
     * @param HomeSection $section
     * @return array
     */
    protected function buildSectionData(HomeSection $section)
    {
        $data = [
            'id' => $section->id,
            'name' => $section->name,
            'type' => $section->type,
            'component_type' => $section->getComponentType(),
            'title_en' => $section->title_en,
            'title_ar' => $section->title_ar,
            'description_en' => $section->description_en,
            'description_ar' => $section->description_ar,
            'settings' => $section->settings,
            'sort_order' => $section->sort_order,
            'is_active' => $section->is_active,
        ];

        // Attach data based on section type
        $sectionData = $section->getData();
        
        if ($sectionData !== null) {
            $data['data'] = $this->formatSectionData($section->type, $sectionData);
        }

        return $data;
    }

    /**
     * Format section data based on type
     * 
     * @param string $type
     * @param mixed $data
     * @return mixed
     */
    protected function formatSectionData($type, $data)
    {
        return match($type) {
            'hero_slider' => $this->formatBanners($data),
            'promotional_banner' => $this->formatBanner($data),
            'product_slider', 'product_row' => $this->formatProducts($data),
            'banner' => $this->formatBanners($data),
            default => $data,
        };
    }

    /**
     * Format a single banner
     */
    protected function formatBanner($banner)
    {
        if (!$banner) {
            return null;
        }

        // Get first tag for link
        $firstTag = $banner->tags->first();
        $linkUrl = $firstTag ? "/products?tag={$firstTag->id}" : null;

        return [
            'id' => $banner->id,
            'title_en' => $banner->title_en,
            'title_ar' => $banner->title_ar,
            'description_en' => $banner->description_en,
            'description_ar' => $banner->description_ar,
            'image_url' => $banner->image_url ? url($banner->image_url) : null,
            'mobile_image_url' => $banner->mobile_image_url ? url($banner->mobile_image_url) : null,
            'link_url' => $linkUrl,
            'type' => $banner->type,
            'position' => $banner->position,
            'tags' => $banner->tags->map(function($tag) {
                return [
                    'id' => $tag->id,
                    'name_en' => $tag->name_en,
                    'name_ar' => $tag->name_ar,
                ];
            })->toArray(),
        ];
    }

    /**
     * Format multiple banners
     */
    protected function formatBanners($banners)
    {
        return $banners->map(function($banner) {
            return $this->formatBanner($banner);
        })->toArray();
    }

    /**
     * Format products
     */
    protected function formatProducts($products)
    {
        return $products->map(function($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'description' => $product->description,
                'price' => (float) $product->price,
                'old_price' => $product->old_price ? (float) $product->old_price : null,
                'image_url' => $product->image_url ? url($product->image_url) : null,
                'stock_quantity' => $product->stock_quantity,
                'status' => $product->status,
                'rating' => $product->average_rating ?? 0,
                'reviews_count' => $product->ratings_count ?? 0,
            ];
        })->toArray();
    }

    /**
     * Get specific section by name
     * 
     * @param string $name
     * @return array|null
     */
    public function getSectionByName($name)
    {
        $section = HomeSection::active()
            ->where('name', $name)
            ->first();

        if (!$section) {
            return null;
        }

        return $this->buildSectionData($section);
    }

    /**
     * Get sections by type
     * 
     * @param string $type
     * @return array
     */
    public function getSectionsByType($type)
    {
        $sections = HomeSection::active()
            ->ofType($type)
            ->ordered()
            ->get();

        return $sections->map(function($section) {
            return $this->buildSectionData($section);
        })->toArray();
    }
}
