@extends('admin.layout')
@section('title', 'الأسعار')
@section('admin')
<form method="GET" class="flex flex-wrap gap-2">
    <select name="store" class="input !w-auto" onchange="this.form.submit()">
        @foreach ($stores as $s)<option value="{{ $s->id }}" @selected($s->id === $store->id)>{{ $s->name_ar }}</option>@endforeach
    </select>
    <input name="q" value="{{ request('q') }}" placeholder="ابحث عن منتج" class="input !w-48">
    <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="offers" value="1" @checked(request('offers')) onchange="this.form.submit()"> العروض فقط</label>
    <button class="btn-ghost !py-2">بحث</button>
</form>

<form method="POST" action="{{ route('admin.prices.save', $store) }}" class="mt-4">
    @csrf
    <div class="card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-xs text-stone-500"><tr>
                <th class="p-3 text-right">المنتج</th><th class="p-3">العبوة</th><th class="p-3">المتوسط</th><th class="p-3">السعر</th><th class="p-3">سعر العرض</th><th class="p-3">ينتهي</th><th class="p-3">متوفر</th>
            </tr></thead>
            <tbody class="divide-y divide-stone-100">
            @foreach ($rows as $r)
                <tr>
                    <td class="p-2">{{ $r->product->emoji }} {{ $r->product->name_ar }}</td>
                    <td class="p-2 text-center text-xs text-stone-500">{{ $r->product->pack_label }}</td>
                    <td class="p-2 text-center text-xs text-stone-400">{{ $r->product->base_price }}</td>
                    <td class="p-2"><input name="rows[{{ $r->id }}][price]" type="number" step="0.05" min="0" value="{{ $r->price }}" class="input !w-24 !py-1.5 text-center"></td>
                    <td class="p-2"><input name="rows[{{ $r->id }}][offer_price]" type="number" step="0.05" min="0" value="{{ $r->offer_price }}" class="input !w-24 !py-1.5 text-center {{ $r->offer_price ? '!bg-amber-50' : '' }}"></td>
                    <td class="p-2"><input name="rows[{{ $r->id }}][offer_ends_at]" type="date" value="{{ $r->offer_ends_at?->toDateString() }}" class="input !w-36 !py-1.5 text-xs"></td>
                    <td class="p-2 text-center"><input type="checkbox" name="rows[{{ $r->id }}][in_stock]" value="1" @checked($r->in_stock)></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <button class="btn-primary sticky bottom-4 mt-4 w-full">حفظ أسعار {{ $store->name_ar }}</button>
</form>
@endsection
