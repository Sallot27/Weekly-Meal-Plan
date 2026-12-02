@extends('layouts.app')
@section('title', 'مقارنة المتاجر')

@section('content')
@include('partials.topbar', ['back' => route('grocery')])

<h1 class="text-2xl font-bold">نفس السلة… كم سعرها؟</h1>
<p class="text-sm text-stone-500">قارنا قائمة مشترياتك هذا الأسبوع في كل متاجر {{ $city }}.</p>

@php($cheapest = $rows[0]['total'] ?? 0)
@php($current = collect($rows)->firstWhere('store.id', $plan->store_id)['total'] ?? null)

<div class="mt-5 space-y-3">
    @foreach ($rows as $i => $row)
        @php($s = $row['store'])
        @php($isCurrent = $s->id === $plan->store_id)
        <div class="card flex items-center gap-3 p-4 {{ $isCurrent ? 'ring-2 ring-brand-500' : '' }}">
            <span class="w-5 text-center text-sm font-bold text-stone-400">{{ $i + 1 }}</span>
            <span class="grid size-12 shrink-0 place-items-center rounded-2xl text-lg font-bold text-white" style="background: {{ $s->color }}">{{ $s->initials }}</span>
            <div class="min-w-0 flex-1">
                <div class="font-semibold">{{ $s->name_ar }} @if ($i === 0)<span class="rounded-full bg-brand-100 px-2 text-[11px] text-brand-700">الأرخص</span>@endif</div>
                <div class="text-xs text-stone-400">
                    {{ $s->typeLabel() }}
                    @if ($row['savings'] > 0) · 🏷️ عروض {{ sar($row['savings']) }} @endif
                    @if ($row['missing']) · <span class="text-red-500">{{ $row['missing'] }} أصناف غير متوفرة</span> @endif
                </div>
            </div>
            <div class="text-left">
                <div class="font-bold">{{ sar($row['total']) }}</div>
                @if ($current !== null && ! $isCurrent)
                    @php($diff = $row['total'] - $current)
                    <div class="text-[11px] {{ $diff < 0 ? 'text-brand-600' : 'text-stone-400' }}">{{ $diff < 0 ? 'توفّر '.sar(-$diff) : '+'.sar($diff) }}</div>
                @endif
                @if ($isCurrent)
                    <div class="text-[11px] text-brand-600">متجرك الحالي</div>
                @else
                    <form method="POST" action="{{ route('plan.store') }}">@csrf<input type="hidden" name="store_id" value="{{ $s->id }}">
                        <button class="mt-1 text-[11px] font-semibold text-brand-600 underline">انقل سلتي هنا</button></form>
                @endif
            </div>
        </div>
    @endforeach
</div>
<p class="mt-4 text-center text-[11px] text-stone-400">الأسعار تقديرية وتشمل عروض هذا الأسبوع.</p>
@endsection
