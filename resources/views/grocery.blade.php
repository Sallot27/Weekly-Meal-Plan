@extends('layouts.app')
@section('title', 'قائمة المشتريات')

@section('content')
@include('partials.topbar', ['back' => route('plan')])

<div x-data="grocery(@js($checked), '{{ route('grocery.toggle') }}')">
    <div class="flex items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold">قائمة المشتريات</h1>
            <p class="text-sm text-stone-500">{{ $buyCount }} صنف · {{ $plan->store?->name_ar }} · {{ sar($grocery['total']) }}</p>
        </div>
        <button onclick="window.print()" class="no-print rounded-xl bg-white px-3 py-2 text-sm ring-1 ring-stone-200">🖨️ طباعة</button>
    </div>

    <div class="no-print mt-4 grid grid-cols-2 gap-3">
        <a href="https://wa.me/?text={{ rawurlencode($share) }}" target="_blank" rel="noopener" class="btn-dark text-sm">💬 أرسلها واتساب</a>
        <a href="{{ route('grocery.compare') }}" class="btn-ghost text-sm">⚖️ قارن المتاجر</a>
    </div>

    {{-- ملخص التقدم --}}
    <div class="card no-print mt-4 p-4">
        <div class="flex items-center justify-between text-sm">
            <span>اشتريت <strong x-text="checked.filter(id => {{ json_encode(collect($grocery['items'])->reject(fn ($i) => $i['in_pantry'])->keys()->values()) }}.includes(id)).length"></strong> من {{ $buyCount }}</span>
            @if ($grocery['savings'] > 0)<span class="text-amber-700">🏷️ وفّرت {{ sar($grocery['savings']) }} من العروض</span>@endif
        </div>
        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-stone-100">
            <div class="h-full rounded-full bg-brand-500 transition-all" :style="`width: ${Math.min(100, checked.length / {{ max(1, $buyCount) }} * 100)}%`"></div>
        </div>
        <div class="mt-3 flex gap-2 text-xs">
            <button type="button" @click="filter = 'all'" class="chip !py-1 text-xs" :class="filter === 'all' && 'chip-on'">الكل</button>
            <button type="button" @click="filter = 'todo'" class="chip !py-1 text-xs" :class="filter === 'todo' && 'chip-on'">المتبقي</button>
            <button type="button" @click="filter = 'offers'" class="chip !py-1 text-xs" :class="filter === 'offers' && 'chip-on'">العروض فقط</button>
        </div>
    </div>

    <div class="mt-5 space-y-5">
        @foreach ($groups as $catId => $items)
            @php($cat = $categories[$catId])
            <section>
                <div class="mb-2 flex items-center justify-between">
                    <h2 class="text-xs font-bold tracking-wide text-brand-700">{{ $cat->emoji }} {{ $cat->name_ar }}</h2>
                    <span class="text-xs text-stone-400">{{ count($items) }} أصناف</span>
                </div>
                <div class="card divide-y divide-stone-100">
                    @foreach ($items as $i)
                        @php($p = $i['product'])
                        <div class="flex items-center gap-3 p-3"
                             x-show="filter === 'all' || (filter === 'todo' && !has({{ $p->id }}) && {{ $i['in_pantry'] ? 'false' : 'true' }}) || (filter === 'offers' && {{ $i['on_offer'] ? 'true' : 'false' }})">
                            @if ($i['in_pantry'])
                                <span class="check check-on !bg-stone-300 !ring-stone-300">🏠</span>
                            @else
                                <button type="button" @click="toggle({{ $p->id }})" class="check" :class="has({{ $p->id }}) && 'check-on'">✓</button>
                            @endif
                            <span class="text-3xl">{{ $p->emoji }}</span>
                            <div class="min-w-0 flex-1" :class="has({{ $p->id }}) && 'line-through opacity-50'">
                                <div class="font-semibold">{{ $p->name_ar }}</div>
                                <div class="text-xs text-stone-400">
                                    {{ $i['packs'] }} × {{ $p->pack_label }}
                                    <span class="text-stone-300">·</span> تحتاج {{ fmt_qty($i['qty'], $p->unit, $p->key) }}
                                </div>
                                <div class="truncate text-[11px] text-stone-400">لـ: {{ implode('، ', array_slice($i['used_in'], 0, 3)) }}{{ count($i['used_in']) > 3 ? '…' : '' }}</div>
                            </div>
                            <div class="text-left">
                                @if ($i['in_pantry'])
                                    <span class="rounded-full bg-stone-100 px-2 py-0.5 text-[11px] text-stone-500">موجود عندك</span>
                                @else
                                    <div class="font-bold">{{ sar($i['line'], false) }}</div>
                                    @if ($i['on_offer'])
                                        <div class="text-[11px] text-stone-400 line-through">{{ sar($i['packs'] * $i['regular_price'], false) }}</div>
                                        <span class="rounded-full bg-amber-100 px-1.5 text-[10px] font-semibold text-amber-800">عرض</span>
                                    @endif
                                    @unless ($i['in_stock'])<div class="text-[10px] text-red-500">غير متوفر هنا</div>@endunless
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    <div class="card mt-6 p-4">
        <div class="flex justify-between text-sm text-stone-500"><span>قبل الخصومات</span><span>{{ sar($grocery['regular']) }}</span></div>
        <div class="mt-1 flex justify-between text-sm text-amber-700"><span>عروض الأسبوع</span><span>− {{ sar($grocery['savings']) }}</span></div>
        <div class="mt-2 flex justify-between border-t border-stone-100 pt-2 text-lg font-bold"><span>الإجمالي التقديري</span><span>{{ sar($grocery['total']) }}</span></div>
        <p class="mt-2 text-[11px] text-stone-400">الأسعار تقديرية حسب متوسط أسعار {{ $plan->store?->name_ar }} ومحسوبة بعدد العبوات الكاملة. قد تختلف قليلًا بالفرع.</p>
    </div>
</div>
@endsection
