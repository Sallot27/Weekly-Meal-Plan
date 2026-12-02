@extends('layouts.app', ['nav' => false])
@section('title', 'نجهّز خطتك')

@section('content')
<div class="flex min-h-dvh flex-col items-center justify-center py-10"
     x-data="{ done: 0, steps: ['نتصفح عروض هذا الأسبوع…', 'نختار وصفاتكم…', 'نحسب تكلفة السلة…', 'نتأكد من الميزانية…', 'نضع اللمسات الأخيرة…'] }"
     x-init="let t = setInterval(() => { done++; if (done >= steps.length) { clearInterval(t); setTimeout(() => window.location = '{{ route('plan') }}', 500) } }, 750)">
    <div class="relative size-64">
        <div class="orbit absolute inset-0">
            @foreach (['🥑', '🌽', '🫑', '🥕', '🌶️', '🍅', '🥦', '🍋'] as $i => $e)
                @php($a = $i * 45)
                <span class="absolute text-2xl" style="top: calc(50% - .8rem + {{ round(sin(deg2rad($a)) * 100) }}px); left: calc(50% - .8rem + {{ round(cos(deg2rad($a)) * 100) }}px)">{{ $e }}</span>
            @endforeach
        </div>
        <div class="absolute inset-0 grid place-items-center">
            <div class="text-center"><div class="floaty text-6xl">🧺</div><div class="mt-1 text-lg font-bold">مقا<span class="text-brand-500">ضي</span></div></div>
        </div>
    </div>
    <p class="mt-4 font-semibold" x-text="steps[Math.min(done, steps.length - 1)]"></p>
    <ul class="mt-6 w-full max-w-sm space-y-3">
        <template x-for="(s, i) in steps" :key="i">
            <li class="flex items-center gap-3 border-b border-stone-100 pb-3 text-sm transition" :class="i > done ? 'text-stone-300' : 'text-stone-600'">
                <span class="grid size-5 place-items-center rounded-full text-[10px]"
                      :class="i < done ? 'bg-brand-500 text-white' : (i === done ? 'border-2 border-brand-500 border-t-transparent animate-spin' : 'ring-1 ring-stone-300')"
                      x-text="i < done ? '✓' : ''"></span>
                <span x-text="s"></span>
            </li>
        </template>
    </ul>
</div>
@endsection
