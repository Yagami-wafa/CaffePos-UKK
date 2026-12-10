@extends('layouts.panel')

@section('title', 'Riwayat Pesanan')

@section('content')
    <div class="section-head">
        <div>
            <p class="mb-1 text-[9px] font-bold text-[#88928a]">AUDIT PENJUALAN</p>
            <h1 class="m-0 font-display text-2xl font-extrabold leading-tight max-[650px]:text-xl">Riwayat pesanan</h1>
            <p class="m-0 mt-1 text-sm text-muted">Semua pesanan, termasuk tamu tanpa akun.</p>
        </div>
    </div>

    <div class="mb-4 grid grid-cols-4 gap-3 max-[960px]:grid-cols-2 max-[400px]:grid-cols-1">
        @foreach ([
            ['label' => 'Total pesanan', 'value' => $summary['all'], 'hint' => 'sepanjang waktu'],
            ['label' => 'Belum bayar', 'value' => $summary['unpaid'], 'hint' => 'menunggu verifikasi'],
            ['label' => 'Diproses', 'value' => $summary['preparing'], 'hint' => 'lunas, belum selesai'],
            ['label' => 'Selesai', 'value' => $summary['completed'], 'hint' => 'sudah diserahkan'],
        ] as $tile)
            <div class="surface p-4">
                <span class="text-[10px] font-bold text-muted">{{ $tile['label'] }}</span>
                <strong class="mt-1 block font-display text-2xl font-extrabold">{{ $tile['value'] }}</strong>
                <small class="text-[10px] text-muted">{{ $tile['hint'] }}</small>
            </div>
        @endforeach
    </div>

    <div class="surface mb-4 flex flex-wrap items-center gap-3 p-4">
        <span class="text-xs text-muted">Pendapatan terverifikasi</span>
        <strong class="font-display text-lg font-extrabold text-forest-deep">Rp
            {{ number_format($summary['revenue'], 0, ',', '.') }}</strong>
        <span class="ml-auto flex gap-3 text-xs text-muted max-[650px]:ml-0">
            <span>Tamu: <strong class="text-ink">{{ $summary['guest'] }}</strong></span>
            <span>Akun: <strong class="text-ink">{{ $summary['account'] }}</strong></span>
        </span>
    </div>

    <form class="surface mb-4 grid grid-cols-[1fr_auto_auto_auto] gap-2 p-4 max-[650px]:grid-cols-1" method="GET"
        action="{{ route('admin.orders.index') }}">
        <input class="field-input" type="search" name="q" value="{{ $filters['q'] }}"
            placeholder="Cari nomor pesanan atau nama pemanggilan...">
        <select class="field-input" name="stage" aria-label="Status pesanan">
            <option value="">Semua status</option>
            <option value="unpaid" @selected($filters['stage'] === 'unpaid')>Belum bayar</option>
            <option value="preparing" @selected($filters['stage'] === 'preparing')>Diproses</option>
            <option value="completed" @selected($filters['stage'] === 'completed')>Selesai</option>
        </select>
        <select class="field-input" name="audience" aria-label="Jenis pemesan">
            <option value="">Tamu &amp; akun</option>
            <option value="guest" @selected($filters['audience'] === 'guest')>Tamu (tanpa akun)</option>
            <option value="account" @selected($filters['audience'] === 'account')>Punya akun</option>
        </select>
        <div class="flex gap-2">
            <button class="btn-primary" type="submit">Terapkan</button>
            @if ($filters['q'] !== '' || $filters['stage'] !== '' || $filters['audience'] !== '')
                <a href="{{ route('admin.orders.index') }}" class="btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    <div class="grid gap-3">
        @forelse ($orders as $order)
            <article class="card max-[650px]:p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <span class="text-[9px] font-bold text-[#88928a]">{{ $order->order_number }}</span>
                        <h2 class="m-0 font-display text-base font-bold">{{ $order->customer_name }}</h2>
                        <small class="text-[11px] text-muted">
                            {{ $order->isGuestOrder() ? 'Tamu tanpa akun' : 'Akun: '.($order->customer?->email ?? 'dihapus') }}
                        </small>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <x-stage-badge :order="$order" />
                        @if ($order->isPaid())
                            <span class="badge-success">Lunas</span>
                        @else
                            <span class="badge-danger">Belum bayar</span>
                        @endif
                    </div>
                </div>

                <ul class="my-3 grid list-none gap-1.5 p-0">
                    @foreach ($order->items as $item)
                        <li class="flex justify-between gap-3 text-[13px] text-[#68736b]">
                            <span>{{ $item->product_name }} × {{ $item->quantity }}</span>
                            <strong class="text-ink">Rp
                                {{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }}</strong>
                        </li>
                    @endforeach
                </ul>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3 text-[11px] text-muted">
                    <span>{{ $order->payment }} · {{ $order->source === 'cashier' ? 'Pesanan kasir' : 'Pesanan online' }} ·
                        {{ $order->created_at->format('d/m/Y H:i') }}</span>
                    <strong class="text-ink">Total Rp {{ number_format($order->total, 0, ',', '.') }}</strong>
                </div>

                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-muted">
                    @if ($order->paid_at)
                        <span>Lunas {{ $order->paid_at->format('d/m/Y H:i') }} oleh {{ $order->payer?->name ?? 'kasir' }}</span>
                    @endif
                    @if ($order->completed_at)
                        <span>Selesai {{ $order->completed_at->format('d/m/Y H:i') }} oleh
                            {{ $order->completer?->name ?? 'kasir' }}</span>
                    @endif
                </div>
            </article>
        @empty
            <div class="card p-8 text-center">
                <h2 class="m-0 font-display text-base font-bold">Tidak ada pesanan cocok</h2>
                <p class="mb-0 mt-1.5 text-[13px] text-muted">Coba ubah filter atau kata kunci pencarian.</p>
            </div>
        @endforelse
    </div>

    @if ($orders->hasPages())
        <div class="mt-5">{{ $orders->links() }}</div>
    @endif
@endsection