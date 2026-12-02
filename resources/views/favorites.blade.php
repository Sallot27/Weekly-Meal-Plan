@extends('layouts.app')
@section('title', 'المفضلة')

@section('content')
@include('partials.topbar')
<h1 class="text-2xl font-bold">وصفاتكم المفضلة ❤️</h1>
<div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
    @forelse ($recipes as $r)
        @include('partials.recipe-card', ['r' => $r, 'cost' => null, 'fav' => true])
    @empty
        <div class="col-span-full py-16 text-center text-stone-400">
            <div class="text-5xl">🤍</div>
            <p class="mt-2">احفظ الوصفات اللي تحبونها لتظهر هنا.</p>
            <a href="{{ route('recipes.index') }}" class="btn-ghost mt-4">تصفح الوصفات</a>
        </div>
    @endforelse
</div>
@endsection
