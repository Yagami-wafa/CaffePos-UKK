@extends('layouts.guest')

@section('title', 'Masuk')
@section('subtitle', 'Masuk ke akun kamu')
@section('heading', 'Masuk ke CafePOS')
@section('description', 'Gunakan akun pelanggan, admin, atau kasir.')

@section('form')
    <form method="POST" action="{{ route('login.store') }}" class="my-[25px] grid gap-[9px]">
        @csrf
        <label class="mt-1.5 text-xs font-bold" for="email">Email <span class="font-extrabold text-[#b34d43]">*</span></label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus
            class="h-[43px] rounded border border-line bg-white px-3 text-ink [color-scheme:light]">
        <label class="mt-1.5 text-xs font-bold" for="password">Kata sandi <span class="font-extrabold text-[#b34d43]">*</span></label>
        @include('components.password-field')
        <label class="flex items-center gap-[7px] text-xs text-muted"><input type="checkbox" name="remember"
                value="1" class="size-[15px]"> Ingat saya</label>
        <button
            class="mt-2.5 min-h-[38px] cursor-pointer rounded border-0 bg-forest px-3.5 text-xs font-bold text-white hover:bg-forest-deep"
            type="submit">Masuk</button>
    </form>
    <p class="mb-[17px] text-xs text-muted">Belum punya akun pelanggan? <a class="font-bold text-forest"
            href="{{ route('register') }}">Daftar</a></p>
@endsection