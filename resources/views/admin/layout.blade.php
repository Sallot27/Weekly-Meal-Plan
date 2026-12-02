@extends('layouts.app', ['nav' => false])
@section('content')
<header class="flex items-center justify-between py-4">
    <div class="flex items-center gap-3">@include('partials.logo') <span class="rounded-full bg-brand-900 px-2 py-0.5 text-xs text-white">لوحة التحكم</span></div>
    <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="text-sm text-stone-500">خروج</button></form>
</header>
<nav class="mb-5 flex gap-2">
    <a href="{{ route('admin.dashboard') }}" class="chip {{ request()->routeIs('admin.dashboard') ? 'chip-on' : '' }}">الرئيسية والمتاجر</a>
    <a href="{{ route('admin.prices') }}" class="chip {{ request()->routeIs('admin.prices') ? 'chip-on' : '' }}">الأسعار والعروض</a>
</nav>
@yield('admin')
@endsection
