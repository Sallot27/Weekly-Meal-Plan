{{-- شريط علوي: زر رجوع + الشعار --}}
<header class="sticky top-0 z-30 -mx-4 mb-4 flex items-center justify-between bg-sand-50/90 px-4 py-3 backdrop-blur no-print">
    <div class="w-10">
        @isset($back)
            <a href="{{ $back }}" class="grid size-10 place-items-center rounded-full bg-white ring-1 ring-stone-200 text-lg">→</a>
        @endisset
    </div>
    @include('partials.logo')
    <div class="w-10 text-left">{{ $slot ?? '' }}</div>
</header>
