@extends('layouts.panel')

@section('title', 'Shift Kasir')

@section('content')
    <div class="section-head">
        <div>
            <p class="mb-1 text-[9px] font-bold text-[#88928a]">KASIR</p>
            <h1 class="m-0 font-display text-2xl font-extrabold leading-tight max-[650px]:text-xl">Shift kasir</h1>
            <p class="m-0 mt-1 text-sm text-muted">Isi modal awal saat mulai, dan modal akhir saat menutup shift. Modal
                shift berikutnya bersambung dari modal akhir shift sebelumnya.</p>
        </div>
        @if ($current)
            <span class="badge-success">● Shift berjalan · {{ $current->durationLabel() }}</span>
        @else
            <span class="badge-neutral">Belum ada shift</span>
        @endif
    </div>

    @if ($current)
        @php
            $expected = $current->expectedCash();
        @endphp
        <section class="mb-5" aria-labelledby="currentShiftTitle">
            <h2 id="currentShiftTitle" class="mb-3 font-display text-base font-bold">Rekap berjalan</h2>
            <div class="mb-3 grid grid-cols-4 gap-3 max-[960px]:grid-cols-2 max-[400px]:grid-cols-1">
                <div class="surface p-4">
                    <span class="text-[10px] font-bold text-muted">Modal awal</span>
                    <strong class="mt-1 block font-display text-xl font-extrabold">Rp
                        {{ number_format($current->opening_cash, 0, ',', '.') }}</strong>
                    <small class="text-[10px] text-muted">dibuka {{ $current->opened_at->format('d/m H:i') }}</small>
                </div>
                <div class="surface p-4">
                    <span class="text-[10px] font-bold text-muted">Penjualan lunas</span>
                    <strong class="mt-1 block font-display text-xl font-extrabold text-forest-deep">Rp
                        {{ number_format($current->revenue(), 0, ',', '.') }}</strong>
                    <small class="text-[10px] text-muted">{{ $current->paidOrderCount() }} pesanan lunas</small>
                </div>
                <div class="surface p-4">
                    <span class="text-[10px] font-bold text-muted">Kas seharusnya di laci</span>
                    <strong class="mt-1 block font-display text-xl font-extrabold">Rp
                        {{ number_format($expected, 0, ',', '.') }}</strong>
                    <small class="text-[10px] text-muted">modal + transaksi tunai</small>
                </div>
                <div class="surface p-4">
                    <span class="text-[10px] font-bold text-muted">Uang laci bertambah</span>
                    <strong
                        class="mt-1 block font-display text-xl font-extrabold {{ $current->cashGain() >= 0 ? 'text-forest-deep' : 'text-[#a54b43]' }}">Rp
                        {{ number_format($current->cashGain(), 0, ',', '.') }}</strong>
                    <small class="text-[10px] text-muted">hanya transaksi tunai</small>
                </div>
            </div>

            <div class="grid grid-cols-[1fr_360px] items-start gap-4 max-[960px]:grid-cols-1">
                <div class="card grid gap-2 text-xs text-muted">
                    <p class="m-0"><strong class="text-ink">Kas seharusnya di laci:</strong> modal awal + seluruh transaksi
                        <em>tunai</em> yang sudah lunas. QRIS dan kartu masuk ke rekening, bukan ke laci, jadi tidak
                        dihitung di sini — tapi tetap masuk ke penjualan.</p>
                    <p class="m-0"><strong class="text-ink">Selisih kas</strong> (setelah tutup shift) = modal akhir yang
                        kamu hitung − kas seharusnya. Selisih 0 berarti pas; minus berarti uang laci kurang.</p>
                    <p class="m-0"><strong class="text-ink">Catatan:</strong> modal awal bukan pendapatan dan bukan biaya —
                        itu uang kembalian milik kafe, jadi tidak dikurangkan dari penjualan.</p>
                    <p class="m-0">{{ $current->orderCount() }} pesanan tercatat di shift ini, {{ $current->paidOrderCount() }}
                        di antaranya lunas.</p>
                </div>

                <form class="card grid gap-3" method="POST" action="{{ route('cashier.shift.close', $current) }}">
                    @csrf
                    <h2 class="m-0 font-display text-base font-bold">Tutup shift</h2>
                    <p class="m-0 text-[11px] text-muted">Hitung uang fisik di laci, lalu masukkan jumlahnya. Kas
                        seharusnya Rp {{ number_format($expected, 0, ',', '.') }}.</p>
                    <label class="field-label">Modal akhir / uang fisik <span class="text-[#b34d43]">*</span>
                        <input class="field-input" type="text" inputmode="numeric" pattern="[0-9]+" name="closing_cash"
                            value="{{ old('closing_cash', $expected) }}" required>
                    </label>
                    <label class="field-label">Catatan <span class="font-normal text-muted">(opsional)</span>
                        <input class="field-input" type="text" name="closing_note" maxlength="500" value="{{ old('closing_note') }}"
                            placeholder="Contoh: ada kembalian kurang 2.000">
                    </label>
                    <button class="btn-warn" type="submit"
                        onclick="return confirm('Tutup shift sekarang? Setelah ditutup kamu harus memulai shift baru untuk melayani pesanan.')">Tutup
                        shift</button>
                </form>
            </div>
        </section>
    @else
        <section class="card mb-5" aria-labelledby="openShiftTitle">
            <h2 id="openShiftTitle" class="mb-1 font-display text-base font-bold">
                {{ $carriedOver ? 'Mulai shift berikutnya' : 'Mulai shift' }}</h2>
            <p class="mb-4 text-xs text-muted">Masukkan modal awal (uang kembalian di laci) sebelum melayani pesanan.</p>

            @if ($carriedOver)
                <p class="mb-4 flex flex-wrap items-center gap-2 rounded border border-[#dfece2] bg-[#eff6f0] px-3 py-2.5 text-[11px] text-[#5c6f63]">
                    <span class="badge-success">Modal bersambung</span>
                    <span>Shift terakhir ({{ $carriedOver->cashier?->name ?? 'kasir' }},
                        {{ $carriedOver->closed_at?->format('d/m H:i') }}) ditutup dengan uang laci
                        <strong>Rp {{ number_format((int) $carriedOver->closing_cash, 0, ',', '.') }}</strong>.</span>
                </p>
            @endif

            <form class="grid grid-cols-[1fr_1fr_auto] items-end gap-3 max-[650px]:grid-cols-1" method="POST"
                action="{{ route('cashier.shift.store') }}">
                @csrf
                <label class="field-label">Modal awal <span class="text-[#b34d43]">*</span>
                    <input class="field-input" type="text" inputmode="numeric" pattern="[0-9]+" name="opening_cash"
                        value="{{ old('opening_cash', $suggestedOpeningCash) }}" required>
                    @if ($carriedOver)
                        <small class="text-[10px] font-normal text-muted">Terisi otomatis dari modal akhir shift
                            sebelumnya. Ubah bila pemilik mengambil sebagian uang.</small>
                    @endif
                </label>
                <label class="field-label">Catatan <span class="font-normal text-muted">(opsional)</span>
                    <input class="field-input" type="text" name="opening_note" maxlength="500" value="{{ old('opening_note') }}"
                        placeholder="Contoh: modal dari pemilik">
                </label>
                <button class="btn-primary" type="submit">Mulai shift</button>
            </form>
        </section>
    @endif

    @if ($current)
        <section class="card mb-5" aria-labelledby="dailyTitle">
            <h2 id="dailyTitle" class="mb-1 font-display text-base font-bold">Pendapatan hari ini</h2>
            <p class="mb-3 text-xs text-muted">Seluruh shift pada {{ now()->format('d/m/Y') }}. Jumlah final muncul
                otomatis saat shift terakhir hari ini ditutup.</p>
            <div class="grid grid-cols-4 gap-3 max-[960px]:grid-cols-2 max-[400px]:grid-cols-1">
                <div class="surface p-3">
                    <span class="text-[10px] font-bold text-muted">Total lunas</span>
                    <strong class="mt-1 block font-display text-lg font-extrabold text-forest-deep">Rp
                        {{ number_format($daily['revenue'], 0, ',', '.') }}</strong>
                    <small class="text-[10px] text-muted">{{ $daily['orders'] }} pesanan</small>
                </div>
                <div class="surface p-3">
                    <span class="text-[10px] font-bold text-muted">Tunai</span>
                    <strong class="mt-1 block font-display text-lg font-extrabold">Rp
                        {{ number_format($daily['cash'], 0, ',', '.') }}</strong>
                    <small class="text-[10px] text-muted">masuk ke laci</small>
                </div>
                <div class="surface p-3">
                    <span class="text-[10px] font-bold text-muted">QRIS &amp; kartu</span>
                    <strong class="mt-1 block font-display text-lg font-extrabold">Rp
                        {{ number_format($daily['cashless'], 0, ',', '.') }}</strong>
                    <small class="text-[10px] text-muted">masuk ke rekening</small>
                </div>
                <div class="surface p-3">
                    <span class="text-[10px] font-bold text-muted">Shift ditutup hari ini</span>
                    <strong class="mt-1 block font-display text-lg font-extrabold">{{ $dailyClosedCount }}</strong>
                    <small class="text-[10px] text-muted">termasuk shift sebelumnya</small>
                </div>
            </div>
        </section>
    @endif

    <section aria-labelledby="shiftHistoryTitle">
        <div class="section-head">
            <h2 id="shiftHistoryTitle" class="m-0 font-display text-base font-bold">Riwayat shift kamu</h2>
            <span class="text-xs text-muted">{{ $history->count() }} shift terakhir</span>
        </div>
        <div class="grid gap-3">
            @forelse ($history as $shift)
                <article class="card max-[650px]:p-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <span class="text-[9px] font-bold text-[#88928a]">
                                {{ $shift->opened_at->format('d/m/Y H:i') }}
                                @if ($shift->closed_at)
                                    → {{ $shift->closed_at->format('d/m/Y H:i') }}
                                @endif
                            </span>
                            <h3 class="m-0 font-display text-base font-bold">{{ $shift->durationLabel() }}</h3>
                        </div>
                        @if ($shift->isOpen())
                            <span class="badge-success">Berjalan</span>
                        @else
                            <span class="badge-neutral">Ditutup</span>
                        @endif
                    </div>

                    <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 border-t border-line pt-3 text-[12px] max-[400px]:grid-cols-1">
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
                    <h3 class="m-0 font-display text-base font-bold">Belum ada riwayat shift</h3>
                    <p class="mb-0 mt-1.5 text-[13px] text-muted">Mulai shift pertamamu di atas.</p>
                </div>
            @endforelse
        </div>
    </section>
@endsection