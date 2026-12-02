<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Services\PriceService;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach (require database_path('data/stores.php') as $i => $s) {
            Store::updateOrCreate(['slug' => $s['slug']], $s + ['sort' => $i]);
        }

        $data = require database_path('data/products.php');
        foreach ($data['categories'] as $i => [$slug, $name, $emoji, $section]) {
            Category::updateOrCreate(['slug' => $slug], ['name_ar' => $name, 'emoji' => $emoji, 'section' => $section, 'sort' => $i]);
        }
        $cats = Category::pluck('id', 'slug');

        foreach ($data['products'] as [$key, $name, $cat, $unit, $pack, $label, $price, $emoji, $tags, $allergens, $staple]) {
            Product::updateOrCreate(['key' => $key], [
                'name_ar' => $name, 'category_id' => $cats[$cat], 'unit' => $unit, 'pack_size' => $pack,
                'pack_label' => $label, 'base_price' => $price, 'emoji' => $emoji, 'tags' => $tags,
                'allergens' => $allergens, 'is_staple' => $staple,
            ]);
        }

        $prices = app(PriceService::class);
        // لا نمسح الأسعار المعدلة يدويًا عند إعادة التشغيل في كل نشر
        $prices->regenerate(null, keepManual: true);
        if (\App\Models\StorePrice::whereNotNull('offer_price')->doesntExist()) {
            $prices->rotateOffers();
        }
    }
}
