// الخطط الصحية، أنواع الرياضة، وحاسبة السعرات (معادلة Mifflin-St Jeor)

export const healthPlans = {
    weight_loss: { label: 'إنقاص الوزن', hint: 'سعرات أقل وشبع أطول', emoji: '⚖️', group: 'health' },
    low_sodium: { label: 'ضغط الدم', hint: 'قليل الملح (نظام DASH)', emoji: '🫀', group: 'health' },
    heart: { label: 'الكوليسترول والقلب', hint: 'دهون مشبعة أقل', emoji: '❤️', group: 'health' },
    diabetes: { label: 'السكري', hint: 'كربوهيدرات محسوبة وبدون سكر مضاف', emoji: '🩸', group: 'health' },
    high_protein: { label: 'عالي البروتين', hint: 'لبناء العضل', emoji: '💪', group: 'style' },
    healthy: { label: 'صحي وخفيف', hint: 'أقل من 450 سعرة', emoji: '🥗', group: 'style' },
    mediterranean: { label: 'متوسطي', hint: 'خضار وسمك وزيت زيتون', emoji: '🫒', group: 'style' },
    keto: { label: 'كيتو', hint: 'كربوهيدرات منخفضة جدًا', emoji: '🥑', group: 'style' },
    vegetarian: { label: 'نباتي', hint: 'بدون لحوم وأسماك', emoji: '🥦', group: 'style' },
    vegan: { label: 'نباتي صرف', hint: 'بدون أي منتج حيواني', emoji: '🌱', group: 'style' },
};

export const goals = {
    lose: { label: 'نزول وزن', emoji: '📉', adjust: -500 },
    maintain: { label: 'تثبيت الوزن', emoji: '⚖️', adjust: 0 },
    gain: { label: 'زيادة عضل', emoji: '📈', adjust: 300 },
};

// factor: معامل النشاط، protein: غرام لكل كيلو، carbs: يفضّل كربوهيدرات أعلى للطاقة
export const activities = {
    none: { label: 'قليل الحركة', hint: 'عمل مكتبي', emoji: '🛋️', factor: 1.2, protein: 1.2 },
    walking: { label: 'مشي', hint: '30–60 دقيقة يوميًا', emoji: '🚶', factor: 1.375, protein: 1.3 },
    cardio: { label: 'جري وكارديو', hint: '3–5 مرات بالأسبوع', emoji: '🏃', factor: 1.55, protein: 1.4, carbs: true },
    strength: { label: 'حديد ومقاومة', hint: 'جيم وتمارين أوزان', emoji: '🏋️', factor: 1.55, protein: 2.0 },
    hiit: { label: 'كروس فت / HIIT', hint: 'تمارين عالية الشدة', emoji: '🔥', factor: 1.65, protein: 1.8, carbs: true },
    endurance: { label: 'سباحة ودراجات', hint: 'رياضات تحمّل', emoji: '🚴', factor: 1.725, protein: 1.6, carbs: true },
    team: { label: 'كرة قدم وسلة', hint: 'رياضات جماعية', emoji: '⚽', factor: 1.6, protein: 1.6, carbs: true },
    yoga: { label: 'يوغا وبيلاتس', hint: 'مرونة وتوازن', emoji: '🧘', factor: 1.375, protein: 1.3 },
};

/** يحسب السعرات والبروتين والماء اليومي */
export function calcTargets(b) {
    const { sex = 'm', age, weight, height, activity = 'none', goal = 'maintain' } = b;
    if (!age || !weight || !height) return null;
    const bmr = 10 * weight + 6.25 * height - 5 * age + (sex === 'm' ? 5 : -161);
    const act = activities[activity] ?? activities.none;
    const tdee = bmr * act.factor;
    const floor = sex === 'm' ? 1500 : 1200;
    const kcal = Math.max(floor, Math.round((tdee + goals[goal].adjust) / 50) * 50);
    const protein = Math.round(weight * Math.max(act.protein, goal === 'lose' ? 1.6 : 0));
    const bmi = weight / (height / 100) ** 2;
    return { bmr: Math.round(bmr), tdee: Math.round(tdee), kcal, protein, water: (weight * 0.035).toFixed(1), bmi: bmi.toFixed(1) };
}

/** نصائح ثابتة لكل خطة/رياضة — تظهر دائمًا حتى بدون الذكاء الاصطناعي */
export const tips = {
    weight_loss: ['اجعل نصف صحنك خضار، وربعه بروتين، وربعه نشويات.', 'اشرب كوب ماء قبل كل وجبة.', 'قلّل الرز في الكبسة إلى كوب للشخص وزِد السلطة.'],
    low_sodium: ['استخدم نصف كمية الملح في الوصفات، وعوّضها بالليمون والثوم والكمون.', 'تجنّب مكعبات المرق والصويا والمخللات.', 'اختر الأجبان قليلة الملح واغسل البقوليات المعلبة.'],
    heart: ['استبدل السمن والزبدة بزيت الزيتون.', 'اختر صدور الدجاج والسمك أكثر من اللحم الأحمر.', 'كُل الشوفان والعدس والبقوليات — أليافها تخفض الكوليسترول.'],
    diabetes: ['ابدأ الوجبة بالسلطة ثم البروتين ثم النشويات لتقليل ارتفاع السكر.', 'التمر: 2–3 حبات مع اللبن أو المكسرات بدل الحلويات.', 'وزّع الكربوهيدرات على الوجبات ولا تتجاوز ربع الصحن.'],
    strength: ['وزّع البروتين على كل الوجبات (25–40غ للوجبة).', 'وجبة فيها بروتين ونشويات خلال ساعتين بعد التمرين.'],
    cardio: ['كُل نشويات سهلة الهضم (موز، تمر، شوفان) قبل الجري بساعة.', 'عوّض السوائل والأملاح بعد التمرين الطويل.'],
    endurance: ['زِد النشويات في أيام التمرين الطويل.', 'اللبن والتمر بعد التمرين ممتازين للاستشفاء.'],
    hiit: ['لا تتمرن على معدة فاضية تمامًا — موزة أو تمرتين قبلها.', 'بروتين + نشويات بعد التمرين مباشرة.'],
    team: ['وجبة نشويات خفيفة قبل المباراة بساعتين إلى ثلاث.', 'اشرب ماء بانتظام قبل وأثناء اللعب.'],
    walking: ['المشي 20 دقيقة بعد العشاء يساعد على ضبط السكر.'],
    yoga: ['وجبات خفيفة قبل الحصة بساعتين على الأقل.'],
};
