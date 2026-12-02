@extends('admin.layout')
@section('title', 'لوحة التحكم')
@section('admin')
<div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
    @foreach ($stats as $label => $v)
        <div class="card p-4"><div class="text-2xl font-bold">{{ number_format($v) }}</div><div class="text-sm text-stone-500">{{ $label }}</div></div>
    @endforeach
</div>
@if ($avgBudget)<p class="mt-3 text-sm text-stone-500">متوسط ميزانية العائلات: <strong>{{ sar($avgBudget) }}</strong> أسبوعيًا</p>@endif

<div class="mt-6 flex flex-wrap items-center justify-between gap-3">
    <h2 class="text-lg font-bold">المتاجر</h2>
    <div class="flex gap-2">
        <form method="POST" action="{{ route('admin.offers.rotate') }}">@csrf<button class="btn-ghost !py-2 text-sm">🏷️ توليد عروض الأسبوع</button></form>
        <a href="{{ route('admin.export') }}" class="btn-ghost !py-2 text-sm">⬇️ تصدير CSV</a>
    </div>
</div>
<form method="POST" action="{{ route('admin.import') }}" enctype="multipart/form-data" class="card mt-3 flex flex-wrap items-center gap-3 p-4 text-sm">
    @csrf
    <span class="text-stone-500">استيراد أسعار حقيقية (CSV بنفس أعمدة التصدير):</span>
    <input type="file" name="file" accept=".csv,text/csv" class="text-sm">
    <button class="btn-dark !py-2 text-sm">استيراد</button>
</form>

<div class="card mt-3 divide-y divide-stone-100">
    @foreach ($stores as $s)
        <form method="POST" action="{{ route('admin.stores.update', $s) }}" class="flex flex-wrap items-center gap-3 p-3">
            @csrf
            <span class="grid size-10 place-items-center rounded-xl text-sm font-bold text-white" style="background: {{ $s->color }}">{{ $s->initials }}</span>
            <div class="min-w-40 flex-1"><div class="font-semibold">{{ $s->name_ar }}</div><div class="text-xs text-stone-400">{{ $s->typeLabel() }} · {{ count($s->cities) }} مدن · {{ $s->offers_count }} عرض</div></div>
            <label class="text-xs text-stone-500">معامل السعر <input name="price_factor" type="number" step="0.01" min="0.5" max="2" value="{{ $s->price_factor }}" class="input !w-24 !py-1.5 text-center"></label>
            <label class="flex items-center gap-1 text-xs"><input type="checkbox" name="is_active" value="1" @checked($s->is_active)> نشط</label>
            <button class="btn-primary !px-3 !py-1.5 text-xs">حفظ</button>
            <button formaction="{{ route('admin.stores.regenerate', $s) }}" class="btn-ghost !px-3 !py-1.5 text-xs" onclick="return confirm('سيتم استبدال كل أسعار هذا المتجر بالأسعار المحسوبة من المعامل. متابعة؟')">إعادة حساب الأسعار</button>
            <a href="{{ route('admin.prices', ['store' => $s->id]) }}" class="text-xs text-brand-600 underline">الأسعار</a>
        </form>
    @endforeach
</div>
@endsection
