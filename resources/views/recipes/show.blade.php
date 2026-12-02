@extends('layouts.app')
@section('title', $recipe->name_ar)

@php
    $ings = $recipe->ingredients->map(fn ($i) => [
        'key' => $i->product->key, 'name' => $i->product->name_ar, 'emoji' => $i->product->emoji, 'qty' => $i->quantity,
        'unit' => $i->product->unit, 'word' => count_word($i->product->key), 'unitPrice' => $unitPrices[$i->product->id] ?? null,
        'pantry' => in_array($i->product->key, household()?->pref('pantry', []) ?? []),
    ]);
    $total = $recipe->protein * 4 + $recipe->carbs * 4 + $recipe->fat * 9;
    $meals = config('maqadi.meals');
    $days = \App\Models\MealPlanItem::DAYS;
    $shareText = "🍽️ {$recipe->name_ar}\n".route('recipes.show', $recipe);
@endphp

@section('content')
<div x-data="{ servings: {{ (int) round($servings) }}, base: {{ $recipe->base_servings }}, tab: 'ingredients', ings: @js($ings),
              cooked: {{ $item?->cooked_at ? 'true' : 'false' }}, rating: {{ $item?->rating ?? 0 }}, addOpen: false,
              async mark(c, r = null) { this.cooked = c; if (r) this.rating = r; await postJson('{{ $item ? route('plan.cooked', $item) : '' }}', { cooked: this.cooked, rating: this.rating }) } }">

    {{-- الصورة --}}
    <div class="relative -mx-4 grid h-64 place-items-center text-[7rem] sm:mx-0 sm:mt-4 sm:rounded-3xl" style="background: radial-gradient(circle at 30% 30%, #fff8, transparent 60%), {{ $recipe->color }}">
        <span class="floaty">{{ $recipe->emoji }}</span>
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('recipes.index') }}" class="absolute right-4 top-4 grid size-10 place-items-center rounded-full bg-white/90 text-lg shadow">→</a>
        @if (household()?->currentPlan())
            <form method="POST" action="{{ route('recipes.favorite', $recipe) }}" class="absolute left-4 top-4">@csrf
                <button class="grid size-10 place-items-center rounded-full bg-white/90 text-lg shadow">{{ $isFavorite ? '❤️' : '🤍' }}</button>
            </form>
        @endif
    </div>

    <div class="card relative -mt-8 p-5">
        <div class="label-xs">{{ $recipe->cuisine }} · {{ collect($recipe->meal_types)->map(fn ($m) => $meals[$m]['label'])->implode(' / ') }}</div>
        <h1 class="mt-1 text-2xl font-bold">{{ $recipe->name_ar }}</h1>
        <p class="mt-1 text-sm text-stone-500">{{ $recipe->description }}</p>

        {{-- أزرار --}}
        <div class="mt-4 grid grid-cols-4 gap-2 text-center text-xs text-stone-600">
            @if (household()?->currentPlan())
                <form method="POST" action="{{ route('recipes.favorite', $recipe) }}">@csrf
                    <button class="flex w-full flex-col items-center gap-1 rounded-2xl py-2 hover:bg-stone-50"><span class="text-xl">{{ $isFavorite ? '🔖' : '📑' }}</span>{{ $isFavorite ? 'محفوظة' : 'حفظ' }}</button>
                </form>
                <button type="button" @click="addOpen = !addOpen" class="flex flex-col items-center gap-1 rounded-2xl py-2 hover:bg-stone-50"><span class="text-xl">📅</span>للخطة</button>
                <a href="{{ route('grocery') }}" class="flex flex-col items-center gap-1 rounded-2xl py-2 hover:bg-stone-50"><span class="text-xl">🛒</span>المشتريات</a>
            @else
                <a href="{{ route('start') }}" class="col-span-3 flex flex-col items-center gap-1 rounded-2xl py-2 hover:bg-stone-50"><span class="text-xl">✨</span>ابدأ خطتك الأسبوعية</a>
            @endif
            <a href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener" class="flex flex-col items-center gap-1 rounded-2xl py-2 hover:bg-stone-50"><span class="text-xl">📤</span>مشاركة</a>
        </div>

        @if ($plan)
            <form x-show="addOpen" x-cloak x-transition method="POST" action="{{ route('plan.replace', $recipe) }}" class="mt-3 flex gap-2 rounded-2xl bg-stone-50 p-3">
                @csrf
                <select name="item_id" class="input flex-1 !py-2 text-sm">
                    @foreach ($plan->items->where('is_leftover', false) as $pi)
                        @if (in_array($pi->meal_type, $recipe->meal_types))
                            <option value="{{ $pi->id }}" @selected($item?->id === $pi->id)>{{ $days[$pi->day] }} · {{ $meals[$pi->meal_type]['label'] }} — بدل {{ $pi->recipe->name_ar }}</option>
                        @endif
                    @endforeach
                </select>
                <button class="btn-primary !py-2 text-sm">أضف</button>
            </form>
        @endif
    </div>

    {{-- القيم الغذائية --}}
    <div class="card mt-3 p-5">
        <div class="flex items-center justify-between">
            <span class="label-xs">القيم الغذائية · للحصة</span>
            <span class="font-bold">{{ $recipe->calories }} <span class="text-xs font-normal text-stone-400">سعرة</span></span>
        </div>
        <div class="mt-3 flex h-2 gap-1 overflow-hidden rounded-full">
            <div class="rounded-full bg-rose-400" style="width: {{ round($recipe->protein * 4 / $total * 100) }}%"></div>
            <div class="rounded-full bg-teal-400" style="width: {{ round($recipe->carbs * 4 / $total * 100) }}%"></div>
            <div class="rounded-full bg-amber-400" style="width: {{ round($recipe->fat * 9 / $total * 100) }}%"></div>
        </div>
        <div class="mt-2 flex justify-between text-xs text-stone-500">
            <span><span class="text-rose-500">●</span> {{ $recipe->protein }}غ بروتين</span>
            <span><span class="text-teal-500">●</span> {{ $recipe->carbs }}غ كربوهيدرات</span>
            <span><span class="text-amber-500">●</span> {{ $recipe->fat }}غ دهون</span>
        </div>
        <div class="mt-4 border-t border-stone-100 pt-3 text-sm text-stone-600">
            <span class="label-xs">ملاحظات الوصفة</span>
            <div class="mt-1">التحضير: {{ $recipe->prep_min }} دقيقة &nbsp;|&nbsp; الطبخ: {{ $recipe->cook_min }} دقيقة</div>
            <div class="mt-2 flex flex-wrap gap-1">
                @foreach ($recipe->appliances ?? [] as $a)<span class="rounded-full bg-stone-100 px-2 py-0.5 text-[11px]">{{ config("maqadi.appliances.$a.emoji") }} {{ config("maqadi.appliances.$a.label") }}</span>@endforeach
                @foreach (collect($recipe->diet_flags)->except(0)->reject(fn ($d) => $d === 'none') as $d)<span class="rounded-full bg-brand-50 px-2 py-0.5 text-[11px] text-brand-700">{{ config("maqadi.diets.$d.label") }}</span>@endforeach
                @foreach ($recipe->allergens ?? [] as $a)<span class="rounded-full bg-red-50 px-2 py-0.5 text-[11px] text-red-600">يحتوي {{ config("maqadi.allergens.$a") }}</span>@endforeach
            </div>
        </div>
        @if ($item)
            <div class="mt-4 flex items-center justify-between border-t border-stone-100 pt-3">
                <button type="button" @click="mark(!cooked)" class="flex items-center gap-2 text-sm">
                    <span class="check" :class="cooked && 'check-on'">✓</span> <span x-text="cooked ? 'تم الطبخ' : 'علّمها كمطبوخة'"></span>
                </button>
                <div class="flex gap-0.5 text-lg" dir="ltr">
                    <template x-for="n in 5"><button type="button" @click="mark(true, n)" :class="n <= rating ? '' : 'grayscale opacity-30'">⭐</button></template>
                </div>
            </div>
        @endif
    </div>

    {{-- المكونات / الطريقة --}}
    <div class="mt-3 grid grid-cols-2 border-b border-stone-200 text-center font-semibold">
        <button type="button" @click="tab = 'ingredients'" class="pb-3" :class="tab === 'ingredients' ? 'border-b-2 border-brand-500 text-stone-800' : 'text-stone-400'">المكونات</button>
        <button type="button" @click="tab = 'steps'" class="pb-3" :class="tab === 'steps' ? 'border-b-2 border-brand-500 text-stone-800' : 'text-stone-400'">طريقة التحضير</button>
    </div>

    <section x-show="tab === 'ingredients'" class="mt-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2 rounded-full bg-white p-1 ring-1 ring-stone-200">
                <button type="button" @click="servings = Math.max(1, servings - 1)" class="grid size-8 place-items-center rounded-full bg-stone-100">−</button>
                <span class="min-w-16 text-center text-sm"><strong x-text="servings"></strong> حصص</span>
                <button type="button" @click="servings++" class="grid size-8 place-items-center rounded-full bg-brand-500 text-white">+</button>
            </div>
            @if ($unitPrices)
                <div class="text-sm text-stone-500">التكلفة ≈ <strong class="text-stone-800" x-text="sar(ings.reduce((s, i) => s + (i.pantry ? 0 : i.unitPrice * i.qty * servings / base), 0).toFixed(2))"></strong></div>
            @endif
        </div>
        <ul class="card mt-3 divide-y divide-stone-100">
            <template x-for="i in ings" :key="i.key">
                <li class="flex items-center gap-3 p-3">
                    <span class="text-2xl" x-text="i.emoji"></span>
                    <div class="flex-1">
                        <span class="font-semibold" x-text="fmtQty(i.qty * servings / base, i.unit, i.word)"></span>
                        <span x-text="i.name"></span>
                        <span x-show="i.pantry" class="mr-1 rounded-full bg-stone-100 px-1.5 text-[10px] text-stone-500">عندك</span>
                    </div>
                    <span x-show="i.unitPrice && !i.pantry" class="text-xs text-stone-400" x-text="sar((i.unitPrice * i.qty * servings / base).toFixed(2))"></span>
                </li>
            </template>
        </ul>
    </section>

    <section x-show="tab === 'steps'" x-cloak class="mt-4 space-y-5">
        @foreach ($sections as $section => $steps)
            <div>
                <div class="mb-2 flex items-center justify-between">
                    <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-bold text-brand-700">{{ \App\Models\RecipeStep::SECTIONS[$section] ?? $section }}</span>
                    <span class="text-xs text-stone-400">{{ $steps->count() }} خطوات</span>
                </div>
                <ol class="space-y-4">
                    @foreach ($steps as $s)
                        <li class="flex gap-3">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full ring-1 ring-stone-300 text-xs font-bold">{{ $s->position }}</span>
                            <div class="flex-1">
                                <p class="leading-relaxed">{{ $s->body }}</p>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    @foreach ($s->product_keys ?? [] as $k)
                                        @if (isset($products[$k]))<span class="rounded-full bg-stone-100 px-2 py-0.5 text-[11px]">{{ $products[$k]->emoji }} {{ $products[$k]->name_ar }}</span>@endif
                                    @endforeach
                                    @if ($s->timer_min)
                                        <button type="button" x-data="timer({{ $s->timer_min }})" @click="toggle()"
                                                class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold transition"
                                                :class="running ? 'bg-brand-500 text-white animate-pulse' : (left <= 0 ? 'bg-brand-100 text-brand-700' : 'bg-amber-100 text-amber-800')">
                                            ⏱ <span x-text="running || left < {{ $s->timer_min * 60 }} ? (left <= 0 ? 'انتهى ✓' : label) : '{{ $s->timer_min }} د'"></span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        @endforeach
    </section>
</div>
@endsection
