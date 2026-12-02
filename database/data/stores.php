<?php

/*
 | متاجر المملكة العربية السعودية.
 | price_factor: معامل السعر مقارنة بمتوسط السوق (1.00 = المتوسط).
 | القيم تقديرية لأغراض التخطيط، ويمكن تعديل الأسعار الفعلية من لوحة التحكم /admin
 */

return [
    ['slug' => 'othaim', 'name_ar' => 'أسواق العثيم', 'name_en' => 'Othaim Markets', 'type' => 'hyper', 'color' => '#e11d48', 'initials' => 'ع', 'price_factor' => 0.94,
        'tagline' => 'أسعار اقتصادية وفروع في كل مكان', 'cities' => ['riyadh', 'jeddah', 'makkah', 'madinah', 'dammam', 'khobar', 'qassim', 'hail', 'tabuk', 'abha', 'jazan', 'taif', 'ahsa', 'najran']],
    ['slug' => 'panda', 'name_ar' => 'بنده', 'name_en' => 'Panda', 'type' => 'hyper', 'color' => '#16a34a', 'initials' => 'ب', 'price_factor' => 0.99,
        'tagline' => 'أكبر سلسلة تجزئة في المملكة', 'cities' => ['riyadh', 'jeddah', 'makkah', 'madinah', 'dammam', 'khobar', 'qassim', 'hail', 'tabuk', 'abha', 'jazan', 'taif', 'ahsa', 'najran']],
    ['slug' => 'carrefour', 'name_ar' => 'كارفور', 'name_en' => 'Carrefour', 'type' => 'hyper', 'color' => '#1d4ed8', 'initials' => 'ك', 'price_factor' => 1.00,
        'tagline' => 'تشكيلة واسعة وعروض أسبوعية', 'cities' => ['riyadh', 'jeddah', 'makkah', 'madinah', 'dammam', 'khobar', 'qassim', 'tabuk', 'abha', 'taif', 'ahsa']],
    ['slug' => 'lulu', 'name_ar' => 'لولو هايبرماركت', 'name_en' => 'LuLu Hypermarket', 'type' => 'hyper', 'color' => '#0e7490', 'initials' => 'ل', 'price_factor' => 0.96,
        'tagline' => 'خضار وفواكه طازجة يوميًا', 'cities' => ['riyadh', 'jeddah', 'makkah', 'madinah', 'dammam', 'khobar', 'qassim', 'hail', 'tabuk', 'abha', 'jazan', 'ahsa']],
    ['slug' => 'nesto', 'name_ar' => 'نستو هايبرماركت', 'name_en' => 'Nesto', 'type' => 'hyper', 'color' => '#b91c1c', 'initials' => 'ن', 'price_factor' => 0.93,
        'tagline' => 'توفير حقيقي للعائلات', 'cities' => ['riyadh', 'jeddah', 'dammam', 'khobar', 'qassim', 'ahsa']],
    ['slug' => 'danube', 'name_ar' => 'الدانوب', 'name_en' => 'Danube', 'type' => 'super', 'color' => '#7c3aed', 'initials' => 'د', 'price_factor' => 1.09,
        'tagline' => 'جودة عالية ومنتجات مستوردة', 'cities' => ['riyadh', 'jeddah', 'makkah', 'madinah', 'dammam', 'khobar', 'abha', 'taif']],
    ['slug' => 'tamimi', 'name_ar' => 'أسواق التميمي', 'name_en' => 'Tamimi Markets', 'type' => 'super', 'color' => '#c2410c', 'initials' => 'ت', 'price_factor' => 1.12,
        'tagline' => 'لحوم ومخبوزات مميزة', 'cities' => ['riyadh', 'jeddah', 'dammam', 'khobar', 'ahsa']],
    ['slug' => 'farm', 'name_ar' => 'أسواق المزرعة', 'name_en' => 'Farm Superstores', 'type' => 'super', 'color' => '#15803d', 'initials' => 'م', 'price_factor' => 1.01,
        'tagline' => 'سوبرماركت الشرقية المفضل', 'cities' => ['dammam', 'khobar', 'ahsa', 'riyadh', 'jubail']],
    ['slug' => 'alraya', 'name_ar' => 'أسواق الراية', 'name_en' => 'Al Raya', 'type' => 'super', 'color' => '#0f766e', 'initials' => 'ر', 'price_factor' => 0.98,
        'tagline' => 'قريب منك في المنطقة الغربية', 'cities' => ['jeddah', 'makkah', 'madinah', 'taif', 'tabuk', 'jazan']],
    ['slug' => 'bindawood', 'name_ar' => 'بن داود', 'name_en' => 'BinDawood', 'type' => 'super', 'color' => '#a16207', 'initials' => 'ب د', 'price_factor' => 1.05,
        'tagline' => 'في خدمة ضيوف الرحمن', 'cities' => ['jeddah', 'makkah', 'madinah', 'riyadh', 'taif']],
    ['slug' => 'manuel', 'name_ar' => 'مانويل ماركت', 'name_en' => 'Manuel Market', 'type' => 'super', 'color' => '#0369a1', 'initials' => 'م ن', 'price_factor' => 1.15,
        'tagline' => 'منتجات عالمية وفاخرة', 'cities' => ['riyadh', 'jeddah', 'dammam', 'khobar']],
    ['slug' => 'sadhan', 'name_ar' => 'أسواق السدحان', 'name_en' => 'Al Sadhan', 'type' => 'super', 'color' => '#be123c', 'initials' => 'س', 'price_factor' => 0.97,
        'tagline' => 'سوبرماركت الأحياء في الرياض', 'cities' => ['riyadh', 'qassim']],
    ['slug' => 'baqala', 'name_ar' => 'بقالة الحي', 'name_en' => 'Neighborhood Baqala', 'type' => 'baqala', 'color' => '#475569', 'initials' => '🏪', 'price_factor' => 1.10,
        'tagline' => 'تموينات قريبة — أسعار أعلى قليلًا وتشكيلة أصغر', 'has_delivery' => false,
        'cities' => ['riyadh', 'jeddah', 'makkah', 'madinah', 'dammam', 'khobar', 'qassim', 'hail', 'tabuk', 'abha', 'jazan', 'taif', 'ahsa', 'najran', 'jubail']],
    ['slug' => 'minimarket', 'name_ar' => 'ميني ماركت / تموينات', 'name_en' => 'Mini Market', 'type' => 'baqala', 'color' => '#64748b', 'initials' => '🛒', 'price_factor' => 1.06,
        'tagline' => 'سوبرماركت صغير في حيّك', 'has_delivery' => false,
        'cities' => ['riyadh', 'jeddah', 'makkah', 'madinah', 'dammam', 'khobar', 'qassim', 'hail', 'tabuk', 'abha', 'jazan', 'taif', 'ahsa', 'najran', 'jubail']],
];
