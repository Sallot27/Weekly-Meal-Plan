@extends('layouts.app', ['nav' => false])
@section('title', 'إعداد خطتك')

@php
    $init = [
        'prefs' => $prefs,
        'stores' => $stores,
        'pantry' => $pantry,
        'config' => [
            'cities' => config('maqadi.cities'), 'meals' => config('maqadi.meals'), 'appliances' => config('maqadi.appliances'),
            'diets' => config('maqadi.diets'), 'vibes' => config('maqadi.vibes'), 'allergens' => config('maqadi.allergens'),
            'dislikes' => collect(config('maqadi.dislikes'))->map(fn ($d) => ['label' => $d['label'], 'emoji' => $d['emoji']]),
        ],
        'days' => \App\Models\MealPlanItem::DAYS,
        'urls' => ['estimate' => route('estimate')],
        'limits' => config('maqadi.budget'),
    ];
@endphp

@section('content')
<div x-data="onboarding(@js($init))" x-init="initWizard()" class="flex min-h-dvh flex-col pt-3">
    {{-- الشريط العلوي والتقدم --}}
    <header class="sticky top-0 z-30 -mx-4 bg-sand-50/95 px-4 pb-3 pt-2 backdrop-blur">
        <div class="flex items-center justify-between">
            <button type="button" @click="step > 0 ? back() : (window.location = '{{ $editing ? route('settings') : route('welcome') }}')"
                    class="grid size-10 place-items-center rounded-full bg-white text-lg ring-1 ring-stone-200">→</button>
            @include('partials.logo')
            <span class="w-10 text-left text-xs text-stone-400" x-text="`${step + 1}/${steps.length}`"></span>
        </div>
        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-stone-200">
            <div class="h-full rounded-full bg-brand-500 transition-all duration-500" :style="`width: ${progress}%`"></div>
        </div>
    </header>

    <main class="flex-1 py-4">
        {{-- 1) المدينة --}}
        <section x-show="current === 'city'" x-transition.opacity>
            <h2 class="text-2xl font-bold">وين تسكن؟</h2>
            <p class="mt-1 text-sm text-stone-500">نعرض لك المتاجر المتوفرة في مدينتك.</p>
            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                <template x-for="[key, name] in Object.entries(config.cities)" :key="key">
                    <button type="button" @click="prefs.city = key" class="tile p-4 text-right" :class="prefs.city === key && 'tile-on'">
                        <div class="text-lg">📍</div>
                        <div class="mt-1 font-semibold" x-text="name"></div>
                        <div class="text-xs text-stone-400" x-text="`${stores.filter(s => s.cities.includes(key)).length} متجر`"></div>
                    </button>
                </template>
            </div>
        </section>

        {{-- 2) المتجر --}}
        <section x-show="current === 'store'" x-transition.opacity>
            <h2 class="text-2xl font-bold">وين تتسوق عادة؟</h2>
            <p class="mt-1 text-sm text-stone-500">
                <span>🇸🇦</span> <span x-text="config.cities[prefs.city]"></span> ·
                <button type="button" class="text-brand-600 underline" @click="step = 0">غيّر المدينة</button>
            </p>
            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                <template x-for="s in cityStores" :key="s.id">
                    <button type="button" @click="prefs.store_id = s.id" class="tile relative p-4 text-center" :class="prefs.store_id === s.id && 'tile-on'">
                        <span x-show="prefs.store_id === s.id" class="absolute left-2 top-2 grid size-5 place-items-center rounded-full bg-brand-500 text-xs text-white">✓</span>
                        <div class="mx-auto grid size-14 place-items-center rounded-2xl text-xl font-bold text-white" :style="`background:${s.color}`" x-text="s.initials"></div>
                        <div class="mt-2 font-semibold" x-text="s.name"></div>
                        <div class="text-[11px] text-stone-400" x-text="s.type"></div>
                        <div class="mt-1 text-[11px]" :class="s.factor < 0.98 ? 'text-brand-600' : (s.factor > 1.05 ? 'text-orange-600' : 'text-stone-500')"
                             x-text="s.factor < 0.98 ? '💰 اقتصادي' : (s.factor > 1.05 ? '✨ ممتاز' : '⚖️ متوسط')"></div>
                    </button>
                </template>
            </div>
            <p class="mt-4 text-xs text-stone-400">تقدر تقارن سعر سلتك في كل المتاجر بعد ما نجهّز الخطة.</p>
        </section>

        {{-- 3) من سيأكل --}}
        <section x-show="current === 'people'" x-transition.opacity>
            <h2 class="text-2xl font-bold">مين بياكل؟</h2>
            <p class="mt-1 text-sm text-stone-500">نضبط كميات كل وجبة على حجم عائلتك تلقائيًا.</p>
            <div class="mt-5 space-y-3">
                @foreach (['adults' => ['الكبار', 'حصة كاملة', '🧑', 1], 'kids' => ['الأطفال', 'نصف حصة (تحت 12 سنة)', '🧒', 0]] as $key => [$label, $hint, $emoji, $min])
                    <div class="card flex items-center gap-3 p-4">
                        <span class="grid size-11 place-items-center rounded-2xl bg-brand-50 text-xl">{{ $emoji }}</span>
                        <div class="flex-1"><div class="font-semibold">{{ $label }}</div><div class="text-xs text-stone-400">{{ $hint }}</div></div>
                        <button type="button" @click="inc('{{ $key }}', -1, {{ $min }})" class="grid size-10 place-items-center rounded-full bg-stone-100 text-xl">−</button>
                        <span class="w-8 text-center text-xl font-bold" x-text="prefs.{{ $key }}"></span>
                        <button type="button" @click="inc('{{ $key }}', 1, {{ $min }})" class="grid size-10 place-items-center rounded-full bg-brand-900 text-xl text-white">+</button>
                    </div>
                @endforeach
                <div class="flex items-center justify-between rounded-3xl bg-brand-50 p-4">
                    <span class="text-stone-600">عدد الحصص لكل وجبة</span>
                    <span class="text-2xl font-bold text-brand-600" x-text="portions"></span>
                </div>
            </div>
        </section>

        {{-- 4) الوجبات --}}
        <section x-show="current === 'meals'" x-transition.opacity>
            <h2 class="text-2xl font-bold">أي وجبات نخطط لها؟</h2>
            <p class="mt-1 text-sm text-stone-500">اختر الوجبات اللي تطبخها في البيت كل أسبوع.</p>
            <div class="mt-5 space-y-3">
                <template x-for="[key, m] in Object.entries(config.meals)" :key="key">
                    <button type="button" @click="toggle('meals', key)" class="tile flex w-full items-center gap-3 p-3 text-right" :class="has('meals', key) && 'tile-on'">
                        <span class="grid size-12 place-items-center rounded-2xl text-2xl" :style="`background:${m.color}`" x-text="m.emoji"></span>
                        <div class="flex-1"><div class="font-semibold" x-text="m.label"></div><div class="text-xs text-stone-400" x-text="m.hint"></div></div>
                        <span class="check" :class="has('meals', key) && 'check-on'">✓</span>
                    </button>
                </template>
            </div>
        </section>

        {{-- 5) الأيام --}}
        <section x-show="current === 'days'" x-transition.opacity>
            <h2 class="text-2xl font-bold">أي أيام تطبخ؟</h2>
            <p class="mt-1 text-sm text-stone-500">نخطط فقط للأيام اللي تختارها — مثلًا لو تتعشون برّا يوم الخميس.</p>
            <div class="mt-6 grid grid-cols-7 gap-1.5">
                <template x-for="(d, i) in days" :key="i">
                    <button type="button" @click="toggle('days', i)" class="tile flex flex-col items-center gap-2 px-0 py-3" :class="has('days', i) && 'tile-on'">
                        <span class="text-[11px] font-semibold sm:text-sm" x-text="d"></span>
                        <span class="check size-5 text-xs" :class="has('days', i) && 'check-on'">✓</span>
                    </button>
                </template>
            </div>
            <p class="mt-3 text-center text-xs text-stone-400" x-text="`التخطيط لـ ${prefs.days.length} أيام هذا الأسبوع`"></p>
            <button type="button" @click="prefs.meal_prep = !prefs.meal_prep" class="card mt-6 flex w-full items-center gap-3 p-4 text-right">
                <span class="grid size-11 place-items-center rounded-2xl bg-amber-100 text-xl">🍱</span>
                <div class="flex-1"><div class="font-semibold">وضع التحضير المسبق</div><div class="text-xs text-stone-400">اطبخ الغداء والعشاء مرة وكُلها يومين — وقت أقل وتوفير أكثر.</div></div>
                <span class="relative h-7 w-12 rounded-full transition" :class="prefs.meal_prep ? 'bg-brand-500' : 'bg-stone-300'">
                    <span class="absolute top-1 size-5 rounded-full bg-white shadow transition-all" :class="prefs.meal_prep ? 'left-1' : 'left-6'"></span>
                </span>
            </button>
        </section>

        {{-- 6) المطبخ --}}
        <section x-show="current === 'kitchen'" x-transition.opacity>
            <h2 class="text-2xl font-bold">وش عندك في المطبخ؟</h2>
            <p class="mt-1 text-sm text-stone-500">اختر الأجهزة المتوفرة — نقترح فقط وصفات تقدر تسويها.</p>
            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                <template x-for="[key, a] in Object.entries(config.appliances)" :key="key">
                    <button type="button" @click="toggle('appliances', key)" class="tile relative p-5 text-center" :class="has('appliances', key) && 'tile-on'">
                        <span x-show="has('appliances', key)" class="absolute left-2 top-2 rounded-full bg-brand-500 px-2 py-0.5 text-[10px] text-white">متوفر</span>
                        <div class="text-4xl" x-text="a.emoji"></div>
                        <div class="mt-2 font-semibold" x-text="a.label"></div>
                    </button>
                </template>
            </div>
        </section>

        {{-- 7) النظام الغذائي --}}
        <section x-show="current === 'diet'" x-transition.opacity>
            <h2 class="text-2xl font-bold">كيف تاكلون؟</h2>
            <div class="mt-5 grid grid-cols-2 gap-3">
                <template x-for="[key, d] in Object.entries(config.diets)" :key="key">
                    <button type="button" @click="prefs.diet = key" class="tile p-4 text-center" :class="prefs.diet === key && 'tile-on'">
                        <div class="text-3xl" x-text="d.emoji"></div>
                        <div class="mt-1 font-semibold" x-text="d.label"></div>
                        <div class="text-[11px] text-stone-400" x-text="d.hint"></div>
                    </button>
                </template>
            </div>
        </section>

        {{-- 8) الأسلوب --}}
        <section x-show="current === 'vibes'" x-transition.opacity>
            <h2 class="text-2xl font-bold">وش الجو اللي تحبونه؟</h2>
            <p class="mt-1 text-sm text-stone-500">اختر كل ما يناسبكم — نرجّح هذي الوصفات.</p>
            <div class="mt-5 grid grid-cols-2 gap-3">
                <template x-for="[key, v] in Object.entries(config.vibes)" :key="key">
                    <button type="button" @click="toggle('vibes', key)" class="tile relative p-4 text-center" :class="has('vibes', key) && 'tile-on'">
                        <span x-show="has('vibes', key)" class="absolute left-2 top-2 grid size-5 place-items-center rounded-full bg-brand-500 text-xs text-white">✓</span>
                        <div class="text-2xl" x-text="v.emoji"></div>
                        <div class="mt-1 font-semibold" x-text="v.label"></div>
                        <div class="text-[11px] text-stone-400" x-text="v.hint"></div>
                    </button>
                </template>
            </div>
        </section>

        {{-- 9) السعرات --}}
        <section x-show="current === 'calories'" x-transition.opacity>
            <h2 class="text-2xl font-bold">عندك هدف سعرات؟</h2>
            <div class="mt-5 space-y-3">
                <button type="button" @click="hasTarget = false" class="tile flex w-full items-center gap-3 p-4 text-right" :class="!hasTarget && 'tile-on'">
                    <span class="text-2xl">🍽️</span>
                    <div class="flex-1"><div class="font-semibold">لا، خلّها بسيطة</div><div class="text-xs text-stone-400">وجبات متوازنة ومشبعة بدون حساب أرقام.</div></div>
                    <span class="size-5 rounded-full ring-2" :class="!hasTarget ? 'bg-brand-500 ring-brand-500' : 'ring-stone-300'"></span>
                </button>
                <button type="button" @click="hasTarget = true; prefs.calories ||= 2000" class="tile flex w-full items-center gap-3 p-4 text-right" :class="hasTarget && 'tile-on'">
                    <span class="text-2xl">🎯</span>
                    <div class="flex-1"><div class="font-semibold">نعم، عندي هدف</div><div class="text-xs text-stone-400">حدد السعرات والبروتين اليومي للشخص البالغ.</div></div>
                    <span class="size-5 rounded-full ring-2" :class="hasTarget ? 'bg-brand-500 ring-brand-500' : 'ring-stone-300'"></span>
                </button>
                <div x-show="hasTarget" x-transition class="card grid grid-cols-2 gap-3 p-4">
                    <label class="text-sm text-stone-500">السعرات اليومية
                        <input type="number" min="800" max="5000" step="50" x-model.number="prefs.calories" class="input mt-1 text-center text-lg font-bold">
                    </label>
                    <label class="text-sm text-stone-500">البروتين (غ) — اختياري
                        <input type="number" min="0" max="400" x-model.number="prefs.protein" class="input mt-1 text-center text-lg font-bold">
                    </label>
                </div>
            </div>
        </section>

        {{-- 10) الحساسية --}}
        <section x-show="current === 'allergies'" x-transition.opacity>
            <h2 class="text-2xl font-bold">فيه حساسية من أي أكل؟</h2>
            <p class="mt-1 text-sm text-stone-500">نستبعد أي وصفة فيها هذي المكونات نهائيًا.</p>
            <div class="mt-5 grid grid-cols-2 gap-3">
                <button type="button" @click="prefs.allergies = []" class="tile p-4 text-center" :class="prefs.allergies.length === 0 && 'tile-on'">
                    <div class="text-2xl">✅</div><div class="mt-1 font-semibold">لا توجد حساسية</div>
                </button>
                <template x-for="[key, label] in Object.entries(config.allergens)" :key="key">
                    <button type="button" @click="toggle('allergies', key)" class="tile p-4 text-center" :class="has('allergies', key) && 'ring-2 ring-red-400 bg-red-50'">
                        <div class="text-2xl" x-text="has('allergies', key) ? '🚫' : '⚪'"></div>
                        <div class="mt-1 font-semibold" x-text="label"></div>
                        <div class="text-[11px] text-stone-400">اضغط للاستبعاد</div>
                    </button>
                </template>
            </div>
        </section>

        {{-- 11) ما لا تحبه --}}
        <section x-show="current === 'dislikes'" x-transition.opacity>
            <h2 class="text-2xl font-bold">فيه أكل ما تحبونه؟</h2>
            <input type="search" x-model="dislikeSearch" placeholder="ابحث عن أي أكل..." class="input mt-4">
            <div class="mt-4 flex flex-wrap gap-2">
                <template x-for="[key, d] in filteredDislikes()" :key="key">
                    <button type="button" @click="toggle('dislikes', key)" class="chip" :class="has('dislikes', key) && 'chip-on'">
                        <span x-text="d.emoji"></span><span x-text="d.label"></span>
                    </button>
                </template>
            </div>
            <p class="mt-5 text-sm text-stone-400">نبعد هذي المكونات عن كل خططك.</p>
        </section>

        {{-- 12) ما عندك بالبيت --}}
        <section x-show="current === 'pantry'" x-transition.opacity>
            <div class="flex items-end justify-between gap-2">
                <div>
                    <h2 class="text-2xl font-bold">وش موجود عندك؟</h2>
                    <p class="mt-1 text-sm text-stone-500">ما نحسب سعره في السلة ونفضّل وصفات تستخدمه.</p>
                </div>
                <button type="button" @click="addStaples()" class="shrink-0 text-sm font-semibold text-brand-600">+ الأساسيات</button>
            </div>
            <div class="mt-4 flex gap-2 overflow-x-auto pb-1">
                @foreach (['all' => 'الكل', 'fresh' => 'طازج', 'fridge' => 'الثلاجة', 'freezer' => 'الفريزر', 'pantry' => 'المخزن'] as $k => $l)
                    <button type="button" @click="pantryTab = '{{ $k }}'" class="chip shrink-0" :class="pantryTab === '{{ $k }}' && 'chip-on'">{{ $l }}</button>
                @endforeach
            </div>
            <div class="mt-4 grid grid-cols-3 gap-2 sm:grid-cols-4">
                <template x-for="p in pantryProducts()" :key="p.key">
                    <button type="button" @click="toggle('pantry', p.key)" class="tile relative p-3 text-center" :class="has('pantry', p.key) && 'tile-on'">
                        <span x-show="has('pantry', p.key)" class="absolute left-1.5 top-1.5 grid size-5 place-items-center rounded-full bg-brand-500 text-[10px] text-white">✓</span>
                        <div class="text-3xl" x-text="p.emoji"></div>
                        <div class="mt-1 text-[11px] leading-tight" x-text="p.name"></div>
                    </button>
                </template>
            </div>
        </section>

        {{-- 13) الميزانية --}}
        <section x-show="current === 'budget'" x-transition.opacity>
            <h2 class="text-2xl font-bold">ميزانيتك الأسبوعية</h2>
            <p class="mt-1 text-sm text-stone-500"
               x-text="`${prefs.adults} كبار · ${prefs.kids} أطفال · ${mealsPerDay} وجبات/يوم · ${portions} حصص/وجبة · ${selectedStore?.name ?? ''}`"></p>

            <div class="mt-6 text-center">
                <button type="button" @click="editBudget()" class="text-5xl font-bold tracking-tight">
                    <span x-text="Number(prefs.budget || 0).toLocaleString('en-US')"></span>
                    <span class="text-2xl text-stone-400">ر.س</span> <span class="text-base text-stone-300">✎</span>
                </button>
                <p class="mt-1 text-xs text-stone-400">في الأسبوع · اضغط على المبلغ لكتابة أي رقم</p>
            </div>

            <div class="mt-5">
                <input type="range" class="w-full accent-brand-500" :min="limits.min" :max="sliderMax" :step="limits.step"
                       x-model.number="prefs.budget" @input="budgetTouched = true">
                <div class="flex justify-between text-xs text-stone-400"><span x-text="sar(limits.min)"></span><span x-text="sar(sliderMax)"></span></div>
            </div>

            <div x-show="loadingEstimate" class="card mt-5 animate-pulse p-5 text-center text-sm text-stone-400">نحسب تكلفة أسبوعك من أسعار المتجر…</div>

            <template x-if="estimate && !loadingEstimate">
                <div>
                    <div class="mt-5 flex gap-3 rounded-3xl p-4"
                         :class="{ 'bg-brand-50': budgetStatus.tone === 'good', 'bg-amber-50': budgetStatus.tone === 'ok', 'bg-red-50': budgetStatus.tone === 'low' }">
                        <span class="text-2xl" x-text="budgetStatus.icon"></span>
                        <div><div class="font-semibold" x-text="budgetStatus.title"></div><p class="text-sm text-stone-600" x-text="budgetStatus.text"></p></div>
                    </div>
                    <div class="mt-4 grid grid-cols-3 gap-3 text-center">
                        <div class="card p-3"><div class="text-lg font-bold" x-text="sar(estimate.need)"></div><div class="label-xs">احتياج الأسبوع</div></div>
                        <div class="card p-3"><div class="text-lg font-bold" x-text="sar(perServing)"></div><div class="label-xs">تكلفة الحصة</div></div>
                        <div class="card p-3"><div class="text-lg font-bold" x-text="estimate.servings"></div><div class="label-xs">حصة بالأسبوع</div></div>
                    </div>
                    <button type="button" @click="prefs.budget = Math.ceil(estimate.min / 10) * 10; budgetTouched = true" class="mt-3 w-full text-center text-sm text-brand-600 underline">
                        اقترح لي أوفر ميزانية ممكنة (<span x-text="sar(estimate.min)"></span>)
                    </button>
                </div>
            </template>
        </section>
    </main>

    <form x-ref="form" method="POST" action="{{ route('start.store') }}" class="hidden">
        @csrf
        <input type="hidden" name="prefs" x-ref="payload">
    </form>

    <footer class="sticky bottom-0 -mx-4 bg-gradient-to-t from-sand-50 via-sand-50 to-transparent px-4 pb-6 pt-6">
        <button type="button" @click="next()" :disabled="!canNext() || submitting" class="btn-primary w-full py-4 text-lg">
            <span x-show="!submitting" x-text="current === 'budget' ? 'جهّز خطتي ✨' : (current === 'pantry' && prefs.pantry.length === 0 ? 'تخطَّ الآن' : (current === 'allergies' ? 'تأكيد ومتابعة' : 'التالي'))"></span>
            <span x-show="submitting">جاري التجهيز…</span>
        </button>
    </footer>
</div>
@endsection
