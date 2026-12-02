@extends('layouts.app')
@section('title', 'العائلة والإعدادات')

@section('content')
@include('partials.topbar')
@php($c = config('maqadi'))

<h1 class="text-2xl font-bold">عائلة {{ $h->name ?: '' }} 🏠</h1>

<div class="card mt-4 p-5 text-center">
    <div class="label-xs">رمز العائلة — شاركه مع زوجتك/زوجك ليشوفوا نفس الخطة والقائمة</div>
    <div class="mt-2 font-mono text-4xl font-bold tracking-[.3em] text-brand-600" dir="ltr">{{ $h->code }}</div>
    <a href="https://wa.me/?text={{ rawurlencode("انضم لخطة وجبات عائلتنا في مقاضي 🧺\nافتح ".route('welcome')." واضغط «انضم لعائلتك» واكتب الرمز: {$h->code}") }}" target="_blank" rel="noopener" class="btn-dark mt-4 text-sm">💬 أرسل الرمز واتساب</a>
</div>

<form method="POST" action="{{ route('settings.update') }}" class="card mt-4 space-y-4 p-5">
    @csrf
    <label class="block text-sm text-stone-500">اسم العائلة
        <input name="name" value="{{ $h->name }}" placeholder="مثال: آل محمد" class="input mt-1">
    </label>
    <label class="block text-sm text-stone-500">الميزانية الأسبوعية (ر.س)
        <input name="weekly_budget" type="number" min="0" step="10" value="{{ $h->weekly_budget ? (int) $h->weekly_budget : '' }}" class="input mt-1">
    </label>
    <button class="btn-primary w-full">حفظ</button>
</form>

<div class="card mt-4 divide-y divide-stone-100">
    @php($rows = [
        'المدينة' => $c['cities'][$h->pref('city')] ?? '-',
        'المتجر' => $h->store?->name_ar,
        'أفراد العائلة' => $h->pref('adults').' كبار · '.$h->pref('kids').' أطفال ('.$h->portions().' حصص/وجبة)',
        'الوجبات' => collect($h->pref('meals', []))->map(fn ($m) => $c['meals'][$m]['label'])->implode('، '),
        'الأيام' => count($h->pref('days', [])).' أيام'.($h->pref('meal_prep') ? ' · تحضير مسبق' : ''),
        'النظام الغذائي' => $c['diets'][$h->pref('diet', 'none')]['label'],
        'الحساسية' => collect($h->pref('allergies', []))->map(fn ($a) => $c['allergens'][$a])->implode('، ') ?: 'لا يوجد',
        'لا نحب' => collect($h->pref('dislikes', []))->map(fn ($d) => $c['dislikes'][$d]['label'])->implode('، ') ?: '-',
        'موجود بالبيت' => count($h->pref('pantry', [])).' صنف',
    ])
    @foreach ($rows as $k => $v)
        <div class="flex justify-between gap-4 p-4 text-sm"><span class="text-stone-500">{{ $k }}</span><span class="text-left font-medium">{{ $v }}</span></div>
    @endforeach
</div>
<a href="{{ route('start') }}" class="btn-ghost mt-3 w-full">✏️ تعديل التفضيلات وإعادة التخطيط</a>

<form method="POST" action="{{ route('leave') }}" class="mt-8 text-center" onsubmit="return confirm('تسجيل الخروج من هذه العائلة على هذا الجهاز؟ احفظ الرمز للرجوع.')">
    @csrf<button class="text-sm text-red-500 underline">الخروج من العائلة على هذا الجهاز</button>
</form>
@endsection
