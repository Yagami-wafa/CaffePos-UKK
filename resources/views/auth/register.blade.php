@extends('layouts.guest')

@section('title', 'Daftar')
@section('subtitle', 'Akun pelanggan')
@section('heading', 'Buat akun pelanggan')
@section('description', 'Daftar untuk masuk dan memesan di CafePOS.')

@section('form')
    <form method="POST" action="{{ route('register.store') }}" class="my-[25px] grid gap-[9px]">
        @csrf
        <label class="mt-1.5 text-xs font-bold" for="name">Nama <span class="font-extrabold text-[#b34d43]">*</span></label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="255" required
            autofocus class="h-[43px] rounded border border-line bg-white px-3 text-ink [color-scheme:light]">
        <label class="mt-1.5 text-xs font-bold" for="email">Email <span class="font-extrabold text-[#b34d43]">*</span></label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required
            class="h-[43px] rounded border border-line bg-white px-3 text-ink [color-scheme:light]">
        <label class="mt-1.5 text-xs font-bold" for="password">Kata sandi <span class="font-extrabold text-[#b34d43]">*</span></label>
        @include('components.password-field', ['autocomplete' => 'new-password'])
        <label class="mt-1.5 text-xs font-bold" for="password_confirmation">Ulangi kata sandi <span
                class="font-extrabold text-[#b34d43]">*</span></label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required
            class="h-[43px] rounded border border-line bg-white px-3 text-ink [color-scheme:light]">
        <button
            class="mt-2.5 min-h-[38px] cursor-pointer rounded border-0 bg-forest px-3.5 text-xs font-bold text-white hover:bg-forest-deep"
            type="submit">Daftar</button>
    </form>
    <p class="mb-[17px] text-xs text-muted">Sudah punya akun? <a class="font-bold text-forest"
            href="{{ route('login') }}">Masuk</a></p>
@endsection