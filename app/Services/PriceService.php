<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Store;
use App\Models\StorePrice;
use Carbon\CarbonImmutable;

/**
 * يولّد أسعار كل متجر من السعر المتوسط × معامل المتجر مع تفاوت ثابت بسيط لكل منتج،
 * ويدير عروض الأسبوع. الأسعار تقديرية ويمكن تعديلها يدويًا أو باستيراد CSV من لوحة التحكم.
 */
class PriceService
{
    public static function round(float $v): float
    {
        return max(0.25, round($v * 4) / 4);
    }

    public function priceFor(Store $store, Product $product): float
    {
        $hash = crc32($store->slug.'|'.$product->key);
        $variation = (($hash % 1300) / 10000) - 0.065; // ±6.5%

        return self::round($product->base_price * $store->price_factor * (1 + $variation));
    }

    /** يعيد بناء أسعار متجر (أو كل المتاجر) من المعاملات. */
    public function regenerate(?Store $only = null, bool $keepManual = false): int
    {
        $stores = $only ? collect([$only]) : Store::all();
        $products = Product::all();
        $n = 0;
        foreach ($stores as $store) {
            foreach ($products as $product) {
                $attrs = ['price' => $this->priceFor($store, $product)];
                if ($store->type === 'baqala') {
                    // البقالات الصغيرة لا توفّر بعض الأصناف
                    $attrs['in_stock'] = ! in_array($product->key, ['shrimp', 'fish_fillet', 'halloumi', 'cooking_cream', 'avocado', 'broccoli', 'samosa_sheets', 'peanut_butter', 'jareesh', 'mushrooms']);
                }
                $existing = StorePrice::where(['store_id' => $store->id, 'product_id' => $product->id])->first();
                if ($existing && $keepManual) {
                    continue;
                }
                StorePrice::updateOrCreate(['store_id' => $store->id, 'product_id' => $product->id], $attrs);
                $n++;
            }
        }

        return $n;
    }

    /** عروض الأسبوع: ~12% من المنتجات بخصم 10–30% حتى نهاية الأسبوع (السبت). */
    public function rotateOffers(?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();
        $weekKey = $now->format('o-W');
        $ends = $now->endOfWeek(CarbonImmutable::SATURDAY)->toDateString();
        $count = 0;

        StorePrice::query()->update(['offer_price' => null, 'offer_ends_at' => null]);

        foreach (StorePrice::with(['store', 'product'])->get() as $sp) {
            $h = crc32($weekKey.'|'.$sp->store->slug.'|'.$sp->product->key);
            if ($h % 100 < 12 && $sp->in_stock) {
                $discount = 0.10 + (($h >> 8) % 21) / 100; // 10%..30%
                $sp->update(['offer_price' => self::round($sp->price * (1 - $discount)), 'offer_ends_at' => $ends]);
                $count++;
            }
        }

        return $count;
    }
}
