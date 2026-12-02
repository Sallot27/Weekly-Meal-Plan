@extends('layouts.app')
@section('title', 'الوصفات')

@section('content')
@include('partials.topbar', household()?->currentPlan() ? [] : ['back' => route('welcome')])

<h1 class="text-2xl font-bold">الوصفات</h1>
<form method="GET" class="mt-3">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="ابحث: كبسة، شوربة، دجاج…" class="input">
    @foreach (['meal', 'diet', 'vibe'] as $k) @if (request($k)) <input type="hidden" name="{{ $k }}" value="{{ request($k) }}"> @endif @endforeach
</form>

@php($qs = fn ($k, $v) => route('recipes.index', array_filter(array_merge(request()->only(['q', 'meal', 'diet', 'vibe']), [$k => request($k) === $v ? null : $v]))))
<div class="-mx-4 mt-3 flex gap-2 overflow-x-auto px-4 pb-1">
    @foreach (config('maqadi.meals') as $k => $m)
        <a href="{{ $qs('meal', $k) }}" class="chip shrink-0 {{ request('meal') === $k ? 'chip-on' : '' }}">{{ $m['emoji'] }} {{ $m['label'] }}</a>
    @endforeach
    @foreach (collect(config('maqadi.diets'))->except('none') as $k => $d)
        <a href="{{ $qs('diet', $k) }}" class="chip shrink-0 {{ request('diet') === $k ? 'chip-on' : '' }}">{{ $d['emoji'] }} {{ $d['label'] }}</a>
    @endforeach
</div>
<div class="-mx-4 mt-2 flex gap-2 overflow-x-auto px-4 pb-1">
    @foreach (config('maqadi.vibes') as $k => $v)
        <a href="{{ $qs('vibe', $k) }}" class="chip shrink-0 text-xs {{ request('vibe') === $k ? 'chip-on' : '' }}">{{ $v['emoji'] }} {{ $v['label'] }}</a>
    @endforeach
</div>

<p class="mt-4 text-sm text-stone-400">{{ $recipes->count() }} وصفة</p>
<div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-3">
    @forelse ($recipes as $r)
        @include('partials.recipe-card', ['r' => $r, 'cost' => $costs[$r->id] ?? null, 'fav' => in_array($r->id, $favorites)])
    @empty
        <p class="col-span-full py-10 text-center text-stone-400">ما لقينا وصفات بهذي الفلاتر.</p>
    @endforelse
</div>
@endsection
