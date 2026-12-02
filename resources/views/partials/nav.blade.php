@php($links = [
    ['plan', 'خطتي', '📅'],
    ['grocery', 'المشتريات', '🛒'],
    ['recipes.index', 'الوصفات', '📖'],
    ['favorites', 'المفضلة', '❤️'],
    ['settings', 'العائلة', '⚙️'],
])
<nav class="fixed inset-x-0 bottom-0 z-40 border-t border-stone-200 bg-white/90 backdrop-blur pb-[env(safe-area-inset-bottom)]">
    <div class="mx-auto grid max-w-3xl grid-cols-5">
        @foreach ($links as [$route, $label, $icon])
            @php($on = request()->routeIs($route) || ($route === 'recipes.index' && request()->routeIs('recipes.*')) || ($route === 'grocery' && request()->routeIs('grocery.*')))
            <a href="{{ route($route) }}" class="flex flex-col items-center gap-0.5 py-2.5 text-[11px] {{ $on ? 'text-brand-600 font-semibold' : 'text-stone-500' }}">
                <span class="text-xl {{ $on ? '' : 'grayscale opacity-70' }}">{{ $icon }}</span>
                {{ $label }}
            </a>
        @endforeach
    </div>
</nav>
