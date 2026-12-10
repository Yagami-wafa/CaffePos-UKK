@extends('layouts.panel')

@section('title', 'Shift Kasir')

@section('content')
    <div class="section-head">
        <div>
            <p class="mb-1 text-[9px] font-bold text-[#88928a]">HAK PEMILIK</p>
            <h1 class="m-0 font-display text-2xl font-extrabold leading-tight max-[650px]:text-xl">Shift kasir</h1>
            <p class="m-0 mt-1 text-sm text-muted">Lihat rekap modal awal, modal akhir, penjualan, dan selisih kas.</p>
        </div>
    </div>

    <div class="mb-4 grid grid-cols-3 gap-3 max-[650px]:grid-cols-1">
        <div class="surface p-4">
            <span class="text-[10px] font-bold text-muted">Shift berjalan</span>
            <strong class="mt-1 block font-display text-2xl font-extrabold text-forest-deep">{{ $totals['open'] }}</strong>
        </div>
        <div class="surface p-4">
            <span class="text-[10px] font-bold text-muted">Shift ditutup</span>
            <strong class="mt-1 block font-display text-2xl font-extrabold">{{ $totals['closed'] }}</strong>
        </div>
        <div class="surface p-4">
            <span class="text-[10px] font-bold text-muted">Penjualan lunas (shift ditutup)</span>
            <strong class="mt-1 block font-display text-2xl font-extrabold">Rp
                {{ number_format($totals['revenue'], 0, ',', '.') }}</strong>
        </div>
    </div>

    @if ($cashiersWithoutShift->isNotEmpty())
        <section class="card mb-4" aria-labelledby="ownerOpenShiftTitle">
            <h2 id="ownerOpenShiftTitle" class="mb-1 font-display text-base font-bold">Buka shift untuk kasir</h2>
            <p class="mb-4 text-xs text-muted">Pakai bila kasir lupa memulai shift. Catatan akan ditandai "dibuka oleh
                pemilik".</p>
            <form class="grid grid-cols-[1fr_1fr_1fr_auto] items-end gap-3 max-[960px]:grid-cols-2 max-[650px]:grid-cols-1"
                method="POST" action="{{ route('admin.shifts.store') }}">
                @csrf
                <label class="field-label">Kasir <span class="text-[#b34d43]">*</span>
                    <select class="field-input" name="user_id" required>
                        @foreach ($cashiersWithoutShift as $cashier)
                            <option value="{{ $cashier->id }}" @selected((int) old('user_id') === $cashier->id)>{{ $cashier->name }}
                                — {{ $cashier->email }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field-label">Modal awal <span class="text-[#b34d43]">*</span>
                    <input class="field-input" type="text" inputmode="numeric" pattern="[0-9]+" name="opening_cash"
                        value="{{ old('opening_cash', 0) }}" required>
                </label>
                <label class="field-label">Catatan <span class="font-normal text-muted">(opsional)</span>
                    <input class="field-input" type="text" name="opening_note" maxlength="500" value="{{ old('opening_note') }}">
                </label>
                <button class="btn-primary" type="submit">Buka shift</button>
            </form>
        </section>
    @endif

    <form class="surface mb-4 grid grid-cols-[1fr_auto_auto] gap-2 p-4 max-[650px]:grid-cols-1" method="GET"
        action="{{ route('admin.shifts.index') }}">
        <input class="field-input" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama atau email kasir...">
        <select class="field-input" name="status" aria-label="Filter status shift">
            <option value="">Semua status</option>
            <option value="open" @selected($filters['status'] === 'open')>Berjalan</option>
            <option value="closed" @selected($filters['status'] === 'closed')>Ditutup</option>
        </select>
        <div class="flex gap-2">
            <button class="btn-primary" type="submit">Terapkan</button>
            @if ($filters['q'] !== '' || $filters['status'] !== '')
                <a href="{{ route('admin.shifts.index') }}" class="btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    <div class="grid gap-3">
        @forelse ($shifts as $shift)
            <article class="card max-[650px]:p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <span class="text-[9px] font-bold text-[#88928a]">{{ $shift->opened_at->format('d/m/Y H:i') }}
                            @if ($shift->closed_at)
                                → {{ $shift->closed_at->format('d/m/Y H:i') }}
                            @endif
                        </span>
                        <h2 class="m-0 font-display text-base font-bold">{{ $shift->cashier?->name ?? 'Kasir dihapus' }}</h2>
                        <small class="text-[11px] text-muted">{{ $shift->cashier?->email }}</small>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        @if ($shift->isOpen())
                            <span class="badge-success">Berjalan · {{ $shift->durationLabel() }}</span>
                        @else
                            <span class="badge-neutral">Ditutup · {{ $shift->durationLabel() }}</span>
                        @endif
                    </div>
                </div>

                <dl class="mt-3 grid grid-cols-3 gap-x-4 gap-y-2 border-t border-line pt-3 text-[12px] max-[700px]:grid-cols-2 max-[400px]:grid-cols-1">
                    <div class="flex justify-between gap-2"><dt class="text-muted">Modal awal</dt>
                        <dd class="m-0 font-bold">Rp {{ number_format($shift->opening_cash, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-2"><dt class="text-muted">Penjualan lunas</dt>
                        <dd class="m-0 font-bold text-forest-deep">Rp {{ number_format($shift->revenue(), 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-2"><dt class="text-muted">Uang laci bertambah</dt>
                        <dd class="m-0 font-bold">Rp {{ number_format($shift->cashGain(), 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-2"><dt class="text-muted">Kas seharusnya</dt>
                        <dd class="m-0 font-bold">Rp {{ number_format($shift->expectedCash(), 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-2"><dt class="text-muted">Pesanan</dt>
                        <dd class="m-0 font-bold">{{ $shift->orders_count }} ({{ $shift->paidOrderCount() }} lunas)</dd>
                    </div>
                    @unless ($shift->isOpen())
                        <div class="flex justify-between gap-2"><dt class="text-muted">Modal akhir</dt>
                            <dd class="m-0 font-bold">Rp {{ number_format((int) $shift->closing_cash, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between gap-2"><dt class="text-muted">Selisih kas</dt>
                            @php $difference = (int) $shift->cashDifference(); @endphp
                            <dd class="m-0 font-bold {{ $difference === 0 ? 'text-forest-deep' : 'text-[#a54b43]' }}">
                                {{ $difference === 0 ? 'Pas' : ($difference > 0 ? '+' : '−').'Rp '.number_format(abs($difference), 0, ',', '.') }}
                            </dd>
                        </div>
                    @endunless
                </dl>

                @if ($shift->opening_note || $shift->closing_note)
                    <p class="mb-0 mt-2 text-[11px] text-muted">
                        @if ($shift->opening_note)
                            <span class="block">Buka: {{ $shift->opening_note }}</span>
                        @endif
                        @if ($shift->closing_note)
                            <span class="block">Tutup: {{ $shift->closing_note }}</span>
                        @endif
                    </p>
                @endif
            </article>
        @empty
            <div class="card p-8 text-center">
                <h2 class="m-0 font-display text-base font-bold">Belum ada shift</h2>
                <p class="mb-0 mt-1.5 text-[13px] text-muted">Shift kasir akan muncul di sini setelah dimulai.</p>
            </div>
        @endforelse
    </div>

    @if ($shifts->hasPages())
        <div class="mt-5">{{ $shifts->links() }}</div>
    @endif
@endsection