@extends('layouts.app')
@section('title', 'خطة الأسبوع')

@php
    $budget = $plan->budget;
    $spent = $grocery['total'];
    $pct = $budget ? min(100, round($spent / $budget * 100)) : 100;
    $over = $budget && $spent > $budget;
    $meals = config('maqadi.meals');
    $dayNames = \App\Models\MealPlanItem::DAYS;
@endphp

@section('content')
@include('partials.topbar')

<div x-data="{ day: 'all' }">
    <h1 class="text-2xl font-bold">{{ $plan->status === 'confirmed' ? 'خطة أسبوعك' : 'أسبوعك جاهز!' }} 🎉</h1>
    <p class="text-sm text-stone-500">{{ $plan->store?->name_ar }} · {{ $portions }} حصص لكل وجبة · {{ $plan->items->count() }} وجبة</p>

    <div class="mt-4 grid grid-cols-5 gap-3">
        <div class="card col-span-3 p-4">
            <div class="label-xs">{{ $budget ? 'المصروف من '.sar($budget) : 'تكلفة السلة' }}</div>
            <div class="mt-1 text-3xl font-bold">{{ sar($spent, false) }} <span class="text-base text-stone-400">ر.س</span></div>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-stone-100">
                <div class="h-full rounded-full {{ $over ? 'bg-orange-500' : 'bg-brand-500' }}" style="width: {{ $pct }}%"></div>
            </div>
            <div class="mt-2 flex flex-wrap gap-1.5">
                @if ($budget && ! $over)
                    <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700">🍃 وفّرت {{ sar($budget - $spent) }}</span>
                @elseif ($over)
                    <span class="rounded-full bg-orange-50 px-2.5 py-0.5 text-xs font-semibold text-orange-700">أعلى بـ {{ sar($spent - $budget) }}</span>
                @endif
                @if ($grocery['savings'] > 0)
                    <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">🏷️ عروض {{ sar($grocery['savings']) }}</span>
                @endif
            </div>
        </div>
        <a href="{{ route('grocery') }}" class="card col-span-2 flex flex-col justify-between p-4 transition hover:ring-brand-300">
            <span class="grid size-10 place-items-center rounded-2xl bg-brand-50 text-xl">🛒</span>
            <div>
                <div class="font-semibold">قائمة المشتريات</div>
                <div class="text-xs text-stone-400">{{ $itemCount }} صنف ←</div>
            </div>
        </a>
    </div>

    <div class="mt-3 grid grid-cols-3 gap-3 text-center">
        <div class="rounded-2xl bg-white/70 p-2.5 ring-1 ring-stone-200/60"><div class="font-bold">{{ sar($perServing) }}</div><div class="label-xs">للحصة</div></div>
        <div class="rounded-2xl bg-white/70 p-2.5 ring-1 ring-stone-200/60"><div class="font-bold">{{ number_format($kcalPerDay) }}</div><div class="label-xs">سعرة/يوم للفرد</div></div>
        <div class="rounded-2xl bg-white/70 p-2.5 ring-1 ring-stone-200/60"><div class="font-bold">{{ $cooked }}/{{ $plan->items->count() }}</div><div class="label-xs">وجبة مطبوخة</div></div>
    </div>

    @if ($missingMeals)
        <div class="mt-4 flex gap-3 rounded-3xl bg-amber-50 p-4 text-sm">
            <span class="text-xl">💡</span>
            <p>ما لقينا وصفات <strong>{{ collect($missingMeals)->map(fn ($m) => $meals[$m]['label'])->implode(' و') }}</strong> تناسب كل شروطكم (النظام الغذائي، الحساسية، الأجهزة، وما لا تحبونه).
                <a href="{{ route('start') }}" class="font-semibold text-brand-700 underline">خفّف بعض الشروط</a></p>
        </div>
    @endif

    {{-- فلتر الأيام --}}
    <div class="-mx-4 mt-5 flex gap-2 overflow-x-auto px-4 pb-1">
        <button type="button" @click="day = 'all'" class="chip shrink-0" :class="day === 'all' && 'chip-on'">كل الأسبوع</button>
        @foreach ($days as $d => $_)
            <button type="button" @click="day = {{ $d }}" class="chip shrink-0" :class="day === {{ $d }} && 'chip-on'">{{ $dayNames[$d] }}</button>
        @endforeach
    </div>

    <div class="mt-4 space-y-5">
        @foreach ($days as $d => $dayItems)
            <section x-show="day === 'all' || day === {{ $d }}">
                <h2 class="mb-2 text-sm font-bold text-stone-500">{{ $dayNames[$d] }}</h2>
                <div class="card divide-y divide-stone-100">
                    @foreach ($dayItems as $item)
                        @php($r = $item->recipe)
                        <div id="item-{{ $item->id }}" class="flex items-center gap-3 p-3 {{ $item->cooked_at ? 'opacity-60' : '' }}">
                            <a href="{{ route('recipes.show', [$r, 'item' => $item->id]) }}" class="grid size-14 shrink-0 place-items-center rounded-2xl text-3xl" style="background: {{ $r->color }}">{{ $r->emoji }}</a>
                            <a href="{{ route('recipes.show', [$r, 'item' => $item->id]) }}" class="min-w-0 flex-1">
                                <div class="label-xs">{{ $dayNames[$d] }} · {{ $meals[$item->meal_type]['label'] }}
                                    @if ($item->is_leftover) · <span class="text-amber-600">🍱 من طبخة أمس</span> @endif
                                    @if ($item->cooked_at) · <span class="text-brand-600">✓ مطبوخة</span> @endif
                                </div>
                                <div class="truncate font-semibold">{{ $r->name_ar }}</div>
                                <div class="text-xs text-stone-400">{{ $r->totalMinutes() }} دقيقة · {{ $r->calories }} سعرة @if (! $item->is_leftover && $item->servings > $portions) · ×2 للتحضير المسبق @endif</div>
                            </a>
                            <form method="POST" action="{{ route('plan.swap', $item) }}" x-data="{ busy: false }" @submit="busy = true">
                                @csrf
                                <button class="flex flex-col items-center rounded-xl px-2 py-1 text-stone-500 hover:bg-stone-50" :class="busy && 'animate-pulse'" title="استبدال">
                                    <span class="text-lg">⇄</span><span class="text-[10px]">استبدال</span>
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    <div class="mt-6 space-y-3">
        @if ($plan->status !== 'confirmed')
            <form method="POST" action="{{ route('plan.confirm') }}">@csrf<button class="btn-primary w-full py-4 text-lg">يبدو رائعًا 👌</button></form>
        @endif
        <form method="POST" action="{{ route('plan.regenerate') }}" onsubmit="return confirm('نجهّز لك خطة جديدة بالكامل؟')">
            @csrf<button class="btn-ghost w-full">🔄 خطة جديدة بالكامل</button>
        </form>
    </div>
</div>
@endsection
