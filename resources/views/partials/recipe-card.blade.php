<a href="{{ route('recipes.show', $r) }}" class="card overflow-hidden transition hover:ring-brand-300">
    <div class="relative grid h-28 place-items-center text-5xl" style="background: {{ $r->color }}">
        {{ $r->emoji }}
        @if ($fav ?? false)<span class="absolute left-2 top-2 text-sm">❤️</span>@endif
        @if ($cost)<span class="absolute bottom-2 right-2 rounded-full bg-white/90 px-2 py-0.5 text-[11px] font-semibold">{{ sar($cost) }}/حصة</span>@endif
    </div>
    <div class="p-3">
        <div class="line-clamp-2 text-sm font-semibold leading-snug">{{ $r->name_ar }}</div>
        <div class="mt-1 text-[11px] text-stone-400">{{ $r->totalMinutes() }} د · {{ $r->calories }} سعرة · {{ $r->cuisine }}</div>
    </div>
</a>
