<?php

return [
    'currency' => 'ر.س',

    'cities' => [
        'riyadh' => 'الرياض', 'jeddah' => 'جدة', 'makkah' => 'مكة المكرمة', 'madinah' => 'المدينة المنورة',
        'dammam' => 'الدمام', 'khobar' => 'الخبر', 'ahsa' => 'الأحساء', 'jubail' => 'الجبيل', 'qassim' => 'القصيم',
        'hail' => 'حائل', 'tabuk' => 'تبوك', 'abha' => 'أبها وخميس مشيط', 'jazan' => 'جازان', 'taif' => 'الطائف', 'najran' => 'نجران',
    ],

    'meals' => [
        'breakfast' => ['label' => 'الفطور', 'hint' => 'سريع ومتكرر', 'emoji' => '🍳', 'color' => '#fde68a'],
        'lunch' => ['label' => 'الغداء', 'hint' => 'الوجبة الرئيسية', 'emoji' => '🍛', 'color' => '#bbf7d0'],
        'dinner' => ['label' => 'العشاء', 'hint' => 'خفيف أو عائلي', 'emoji' => '🥙', 'color' => '#fed7aa'],
        'snack' => ['label' => 'سناكات', 'hint' => 'إضافات اختيارية', 'emoji' => '🍎', 'color' => '#fecdd3'],
    ],

    'appliances' => [
        'stove' => ['label' => 'موقد / بوتاجاز', 'emoji' => '🔥'],
        'oven' => ['label' => 'فرن', 'emoji' => '♨️'],
        'microwave' => ['label' => 'مايكرويف', 'emoji' => '📟'],
        'airfryer' => ['label' => 'قلاية هوائية', 'emoji' => '🍟'],
        'blender' => ['label' => 'خلاط', 'emoji' => '🥤'],
        'pressure_cooker' => ['label' => 'قدر ضغط', 'emoji' => '🍲'],
    ],

    'diets' => [
        'none' => ['label' => 'بدون قيود', 'hint' => 'كل شيء مناسب', 'emoji' => '🍽️'],
        'healthy' => ['label' => 'صحي وخفيف', 'hint' => 'سعرات أقل', 'emoji' => '🥗'],
        'high_protein' => ['label' => 'عالي البروتين', 'hint' => 'للرياضيين', 'emoji' => '💪'],
        'vegetarian' => ['label' => 'نباتي', 'hint' => 'بدون لحوم وأسماك', 'emoji' => '🥦'],
        'vegan' => ['label' => 'نباتي صرف', 'hint' => 'بدون أي منتج حيواني', 'emoji' => '🌱'],
        'keto' => ['label' => 'كيتو', 'hint' => 'كربوهيدرات منخفضة', 'emoji' => '🥑'],
        'mediterranean' => ['label' => 'متوسطي', 'hint' => 'خضار، سمك، زيت زيتون', 'emoji' => '🫒'],
    ],

    'vibes' => [
        'quick' => ['label' => 'سريع وسهل', 'hint' => 'جاهز في 20 دقيقة', 'emoji' => '⚡'],
        'one_pan' => ['label' => 'قدر واحد', 'hint' => 'غسيل أقل', 'emoji' => '🍳'],
        'batch' => ['label' => 'طبخ بالجملة', 'hint' => 'اطبخ مرة وكُل مرتين', 'emoji' => '📦'],
        'family' => ['label' => 'مفضلات العائلة', 'hint' => 'يحبها الأطفال', 'emoji' => '👨‍👩‍👧‍👦'],
        'traditional' => ['label' => 'أكلات شعبية', 'hint' => 'كبسة، جريش، مرقوق', 'emoji' => '🏺'],
        'light' => ['label' => 'طازج وخفيف', 'hint' => 'خضار أكثر', 'emoji' => '🥬'],
        'comfort' => ['label' => 'أكل البيت الدافئ', 'hint' => 'شوربات وطواجن', 'emoji' => '🍲'],
        'takeout' => ['label' => 'مطاعم في البيت', 'hint' => 'برجر، شاورما، بيتزا', 'emoji' => '🍔'],
    ],

    'allergens' => [
        'dairy' => 'الألبان', 'gluten' => 'الجلوتين (القمح)', 'eggs' => 'البيض', 'tree_nuts' => 'المكسرات',
        'peanuts' => 'الفول السوداني', 'fish' => 'السمك', 'shellfish' => 'القشريات (روبيان)', 'soy' => 'الصويا', 'sesame' => 'السمسم',
    ],

    // عناصر "لا أحبها": كل عنصر يستبعد مجموعة منتجات أو وسم
    'dislikes' => [
        'beef' => ['label' => 'لحم بقري', 'emoji' => '🥩', 'products' => ['minced_beef', 'beef_cubes']],
        'lamb' => ['label' => 'لحم غنم', 'emoji' => '🐑', 'products' => ['lamb_meat']],
        'chicken' => ['label' => 'دجاج', 'emoji' => '🍗', 'products' => ['chicken_whole', 'chicken_breast', 'chicken_thigh']],
        'liver' => ['label' => 'كبدة', 'emoji' => '🫀', 'products' => ['liver']],
        'fish' => ['label' => 'سمك', 'emoji' => '🐟', 'products' => ['fish_fillet']],
        'shrimp' => ['label' => 'روبيان', 'emoji' => '🦐', 'products' => ['shrimp']],
        'tuna' => ['label' => 'تونة', 'emoji' => '🥫', 'products' => ['tuna_can']],
        'eggs' => ['label' => 'بيض', 'emoji' => '🥚', 'products' => ['eggs']],
        'eggplant' => ['label' => 'باذنجان', 'emoji' => '🍆', 'products' => ['eggplant']],
        'zucchini' => ['label' => 'كوسا', 'emoji' => '🥒', 'products' => ['zucchini']],
        'okra' => ['label' => 'بامية', 'emoji' => '🌿', 'products' => ['frozen_okra']],
        'molokhia' => ['label' => 'ملوخية', 'emoji' => '🍃', 'products' => ['frozen_molokhia']],
        'mushroom' => ['label' => 'فطر', 'emoji' => '🍄', 'products' => ['mushrooms']],
        'bell_pepper' => ['label' => 'فلفل رومي', 'emoji' => '🫑', 'products' => ['bell_pepper']],
        'coriander' => ['label' => 'كزبرة', 'emoji' => '🌿', 'products' => ['coriander']],
        'avocado' => ['label' => 'أفوكادو', 'emoji' => '🥑', 'products' => ['avocado']],
        'lentils' => ['label' => 'عدس', 'emoji' => '🫘', 'products' => ['lentils']],
        'beans' => ['label' => 'فول وفاصوليا', 'emoji' => '🫘', 'products' => ['fava_beans', 'white_beans']],
        'chickpeas' => ['label' => 'حمص', 'emoji' => '🧆', 'products' => ['chickpeas_can']],
        'broccoli' => ['label' => 'بروكلي', 'emoji' => '🥦', 'products' => ['broccoli']],
        'cheese' => ['label' => 'أجبان', 'emoji' => '🧀', 'products' => ['cheese_white', 'cheese_cheddar', 'mozzarella', 'cream_cheese', 'halloumi']],
        'raisins' => ['label' => 'زبيب', 'emoji' => '🍇', 'products' => ['raisins']],
        'spicy' => ['label' => 'الأكل الحار', 'emoji' => '🌶️', 'tag' => 'spicy'],
    ],

    'budget' => ['min' => 150, 'max' => 2500, 'step' => 10],
];
