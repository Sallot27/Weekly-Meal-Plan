<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#529e2a">
    <meta name="description" content="مقاضي — خطط وجبات عائلتك الأسبوعية بميزانيتك، مع قائمة مشتريات مسعّرة من متاجر السعودية.">
    <title>@yield('title', 'مقاضي') · مقاضي</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🧺</text></svg>">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh">
    @php($showNav = ($nav ?? true) && household()?->onboarded && household()?->currentPlan())

    <div class="mx-auto w-full max-w-3xl px-4 {{ $showNav ? 'pb-28' : 'pb-10' }}">
        @yield('content')
    </div>

    @if (session('toast'))
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 3500)" x-show="show" x-transition
             class="fixed inset-x-0 top-4 z-50 mx-auto w-fit max-w-[90%] rounded-2xl bg-brand-900 px-5 py-3 text-sm font-medium text-white shadow-xl">
            {{ session('toast') }}
        </div>
    @endif

    @if ($showNav)
        @include('partials.nav')
    @endif
</body>
</html>
