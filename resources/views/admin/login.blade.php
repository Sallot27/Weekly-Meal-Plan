@extends('layouts.app', ['nav' => false])
@section('title', 'دخول الإدارة')
@section('content')
<div class="mx-auto flex min-h-dvh max-w-sm flex-col justify-center">
    <div class="text-center">@include('partials.logo')</div>
    <form method="POST" action="{{ route('admin.login') }}" class="card mt-6 space-y-4 p-6">
        @csrf
        <h1 class="text-lg font-bold">دخول لوحة التحكم</h1>
        <input type="password" name="password" class="input" placeholder="كلمة المرور" autofocus>
        @error('password')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
        <button class="btn-primary w-full">دخول</button>
        <p class="text-xs text-stone-400">تُضبط كلمة المرور من متغير البيئة ADMIN_PASSWORD.</p>
    </form>
</div>
@endsection
