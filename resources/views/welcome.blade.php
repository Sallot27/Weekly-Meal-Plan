@extends('layouts.app', ['nav' => false])
@section('title', 'خطط وجبات عائلتك بميزانيتك')

@section('content')
<div class="flex min-h-dvh flex-col">
    <header class="flex items-center justify-between py-5">
        @include('partials.logo')
        <a href="{{ route('recipes.index') }}" class="text-sm text-stone-500 hover:text-brand-600">تصفح الوصفات</a>
    </header>

    <section class="relative mt-4 grid place-items-center">
        <div class="relative size-72 sm:size-80">
            <div class="orbit absolute inset-0">
                @foreach (['🍅', '🥕', '🫑', '🍋', '🥦', '🌶️', '🥑', '🍆', '🧅', '🌽'] as $i => $e)
                    @php($a = $i * 36)
                    <span class="absolute text-3xl" style="top: calc(50% - 1rem + {{ round(sin(deg2rad($a)) * 125) }}px); left: calc(50% - 1rem + {{ round(cos(deg2rad($a)) * 125) }}px)">{{ $e }}</span>
                @endforeach
            </div>
            <div class="absolute inset-0 grid place-items-center">
                <div class="floaty grid size-40 place-items-center rounded-[2.5rem] bg-white shadow-xl ring-1 ring-stone-100">
                    <div class="text-center">
                        <div class="text-6xl">🧺</div>
                        <div class="mt-1 text-lg font-bold">مقا<span class="text-brand-500">ضي</span></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="mt-6 text-center">
        <h1 class="text-3xl font-bold leading-snug sm:text-4xl">كُل زين،<br><span class="text-brand-500">واصرف أقل</span></h1>
        <p class="mx-auto mt-3 max-w-md text-stone-500">
            قل لنا كم شخص في بيتك وكم ميزانيتك، ونجهّز لك خطة وجبات الأسبوع كاملة مع قائمة مقاضي مسعّرة من
            <strong class="text-stone-700">بنده، العثيم، كارفور، لولو، التميمي، الدانوب</strong> وحتى بقالة الحي.
        </p>
    </section>

    <section class="mx-auto mt-8 grid w-full max-w-md grid-cols-3 gap-3 text-center text-sm">
        <div class="card p-3"><div class="text-2xl">🏪</div><div class="mt-1 font-semibold">14 متجر</div><div class="text-xs text-stone-400">في 15 مدينة</div></div>
        <div class="card p-3"><div class="text-2xl">🍛</div><div class="mt-1 font-semibold">{{ \App\Models\Recipe::count() }} وصفة</div><div class="text-xs text-stone-400">سعودية وعالمية</div></div>
        <div class="card p-3"><div class="text-2xl">🏷️</div><div class="mt-1 font-semibold">عروض أسبوعية</div><div class="text-xs text-stone-400">توفير تلقائي</div></div>
    </section>

    <div class="mx-auto mt-auto w-full max-w-md pt-10" x-data="{ join: {{ $errors->has('code') ? 'true' : 'false' }} }">
        <a href="{{ route('start') }}" class="btn-primary w-full py-4 text-lg">ابدأ الآن — مجانًا</a>
        @if (household()?->onboarded)
            <a href="{{ route('plan') }}" class="mt-3 block text-center text-sm text-stone-500">عندك خطة؟ <span class="font-semibold text-brand-600 underline">افتح خطتي</span></a>
        @endif
        <button type="button" @click="join = !join" class="mt-3 block w-full text-center text-sm text-stone-500">
            عندك رمز عائلة؟ <span class="font-semibold text-brand-600 underline">انضم لعائلتك</span>
        </button>
        <form x-show="join" x-cloak method="POST" action="{{ route('join') }}" class="mt-3 flex gap-2">
            @csrf
            <input name="code" value="{{ old('code') }}" maxlength="8" placeholder="مثال: K7Q2MX" class="input text-center font-mono uppercase tracking-widest" dir="ltr">
            <button class="btn-dark">انضم</button>
        </form>
        @error('code') <p class="mt-2 text-center text-sm text-red-600">{{ $message }}</p> @enderror
        <p class="mt-6 text-center text-xs text-stone-400">الأسعار تقديرية وتُحدَّث أسبوعيًا، وقد تختلف قليلًا حسب الفرع.</p>
    </div>
</div>
@endsection
