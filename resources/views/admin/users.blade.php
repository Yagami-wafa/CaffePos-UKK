@extends('layouts.panel')

@section('title', 'Kelola Akun')

@section('content')
    <div class="section-head">
        <div>
            <p class="mb-1 text-[9px] font-bold text-[#88928a]">HAK PEMILIK</p>
            <h1 class="m-0 font-display text-2xl font-extrabold leading-tight max-[650px]:text-xl">Kelola akun</h1>
            <p class="m-0 mt-1 text-sm text-muted">Buat, ubah, dan hapus akun kasir serta pelanggan.</p>
        </div>
        <div class="flex gap-3 text-xs text-muted">
            <span>Kasir: <strong class="text-ink">{{ $counts['cashier'] }}</strong></span>
            <span>Pelanggan: <strong class="text-ink">{{ $counts['customer'] }}</strong></span>
        </div>
    </div>

    <section class="card mb-6" aria-labelledby="createUserTitle">
        <h2 id="createUserTitle" class="mb-1 font-display text-base font-bold">Buat akun baru</h2>
        <p class="mb-4 text-xs text-muted">Akun pemilik tidak dapat dibuat dari sini agar tidak ada dua pemilik tak terduga.</p>
        <form class="grid grid-cols-2 gap-3 max-[650px]:grid-cols-1" method="POST" action="{{ route('admin.users.store') }}">
            @csrf
            <label class="field-label">Nama <span class="text-[#b34d43]">*</span>
                <input class="field-input" type="text" name="name" value="{{ old('name') }}" maxlength="255" required>
            </label>
            <label class="field-label">Email <span class="text-[#b34d43]">*</span>
                <input class="field-input" type="email" name="email" value="{{ old('email') }}" maxlength="255" required>
            </label>
            <label class="field-label">Role <span class="text-[#b34d43]">*</span>
                <select class="field-input" name="role" required>
                    <option value="cashier" @selected(old('role') === 'cashier')>Kasir</option>
                    <option value="customer" @selected(old('role') === 'customer')>Pelanggan</option>
                </select>
            </label>
            <label class="field-label">Kata sandi <span class="text-[#b34d43]">*</span>
                <input class="field-input" type="password" name="password" autocomplete="new-password" required>
            </label>
            <label class="field-label">Ulangi kata sandi <span class="text-[#b34d43]">*</span>
                <input class="field-input" type="password" name="password_confirmation" autocomplete="new-password" required>
            </label>
            <button class="btn-primary justify-self-start self-end" type="submit">Simpan akun</button>
        </form>
    </section>

    <form class="surface mb-4 grid grid-cols-[1fr_auto_auto] gap-2 p-4 max-[650px]:grid-cols-1" method="GET"
        action="{{ route('admin.users.index') }}">
        <input class="field-input" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama atau email...">
        <select class="field-input" name="role" aria-label="Filter role">
            <option value="">Semua role</option>
            <option value="cashier" @selected($filters['role'] === 'cashier')>Kasir</option>
            <option value="customer" @selected($filters['role'] === 'customer')>Pelanggan</option>
        </select>
        <div class="flex gap-2">
            <button class="btn-primary" type="submit">Cari</button>
            @if ($filters['q'] !== '' || $filters['role'] !== '')
                <a href="{{ route('admin.users.index') }}" class="btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    <div class="grid gap-3">
        @forelse ($users as $user)
            <article class="card max-[650px]:p-4">
                <form class="grid grid-cols-[1.2fr_1.4fr_0.8fr_auto] items-end gap-3 max-[960px]:grid-cols-2 max-[650px]:grid-cols-1"
                    method="POST" action="{{ route('admin.users.update', $user) }}">
                    @csrf
                    @method('PUT')
                    <label class="field-label">Nama
                        <input class="field-input" type="text" name="name" value="{{ $user->name }}" maxlength="255" required>
                    </label>
                    <label class="field-label">Email
                        <input class="field-input" type="email" name="email" value="{{ $user->email }}" maxlength="255" required>
                    </label>
                    <label class="field-label">Role
                        <select class="field-input" name="role">
                            <option value="cashier" @selected($user->role === 'cashier')>Kasir</option>
                            <option value="customer" @selected($user->role === 'customer')>Pelanggan</option>
                        </select>
                    </label>
                    <div class="grid gap-2">
                        <label class="flex items-center gap-2 text-xs font-bold">
                            <input type="hidden" name="is_active" value="0">
                            <input class="size-4" type="checkbox" name="is_active" value="1" @checked($user->is_active)>
                            Aktif
                        </label>
                        <button class="btn-primary btn-sm" type="submit">Simpan</button>
                    </div>
                    <label class="field-label col-span-full max-[650px]:col-auto font-normal text-muted">Kata sandi baru
                        <span class="font-normal">(kosongkan bila tidak diganti)</span>
                        <input class="field-input" type="password" name="password" autocomplete="new-password">
                    </label>
                </form>

                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3">
                    <span class="text-[11px] text-muted">
                        Dibuat {{ $user->created_at->format('d/m/Y') }} ·
                        {{ $user->orders()->count() }} pesanan
                        @unless ($user->is_active)
                            · <span class="font-bold text-[#a54b43]">Nonaktif</span>
                        @endunless
                    </span>
                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                        onsubmit="return confirm('Hapus akun {{ $user->email }}?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn-danger btn-sm" type="submit">Hapus akun</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="card p-8 text-center">
                <h2 class="m-0 font-display text-base font-bold">Tidak ada akun cocok</h2>
                <p class="mb-0 mt-1.5 text-[13px] text-muted">Coba ubah filter atau kata kunci.</p>
            </div>
        @endforelse
    </div>

    @if ($users->hasPages())
        <div class="mt-5">{{ $users->links() }}</div>
    @endif
@endsection