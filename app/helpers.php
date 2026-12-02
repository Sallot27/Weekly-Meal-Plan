<?php

use App\Models\Household;

if (! function_exists('household')) {
    function household(): ?Household
    {
        return app()->bound('household') ? app('household') : null;
    }
}

if (! function_exists('sar')) {
    /** تنسيق المبالغ بالريال السعودي */
    function sar(float|int|null $v, bool $symbol = true, int $decimals = 2): string
    {
        $v = (float) $v;
        $s = number_format($v, $decimals);
        if ($decimals && str_ends_with($s, '.00')) {
            $s = substr($s, 0, -3);
        }

        return $symbol ? $s.' ر.س' : $s;
    }
}

if (! function_exists('count_word')) {
    function count_word(string $key): string
    {
        return [
            'eggs' => 'بيضة', 'arabic_bread' => 'رغيف', 'tamees' => 'رغيف', 'toast' => 'شريحة', 'burger_bun' => 'خبزة',
            'tortilla' => 'حبة', 'lettuce' => 'حبة', 'parsley' => 'ربطة', 'coriander' => 'ربطة', 'mint' => 'ربطة',
            'green_onion' => 'ربطة', 'stock_cubes' => 'مكعب', 'yeast' => 'كيس',
        ][$key] ?? 'حبة';
    }
}

if (! function_exists('fmt_qty')) {
    /** تحويل الكمية إلى صيغة مطبخية مقروءة: ملاعق، غرام، كيلو، لتر... */
    function fmt_qty(float $qty, string $unit, string $key = ''): string
    {
        $half = fn ($v) => rtrim(rtrim(number_format(max(0.5, round($v * 2) / 2), 1), '0'), '.');
        if ($unit === 'pcs') {
            return $half($qty).' '.count_word($key);
        }
        if ($qty <= 7) return $half($qty / 5).' ملعقة صغيرة';
        if ($qty <= 45) return $half($qty / 15).' ملعقة كبيرة';
        if ($qty >= 1000) return rtrim(rtrim(number_format($qty / 1000, 2), '0'), '.').($unit === 'ml' ? ' لتر' : ' كجم');

        return (round($qty / 5) * 5).($unit === 'ml' ? ' مل' : ' غ');
    }
}
